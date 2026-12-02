<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Services\SlotsService;
use PediaCare\Controllers\CalendarController;
use PediaCare\Core\Csrf;
use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

Session::start();

try {
    RoleMiddleware::check(['Pediatrician', 'Staff', 'Receptionist', 'Administrator']);

    $slotsService = new SlotsService();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        $rawInput = file_get_contents('php://input');

        if (str_contains($contentType, 'application/json') && is_string($rawInput) && trim($rawInput) !== '') {
            $decodedInput = json_decode($rawInput, true);
            $input = is_array($decodedInput) ? $decodedInput : [];
        } else {
            $input = $_POST;
        }

        $token = $input['csrf_token'] ?? '';
        if (!Csrf::isValid($token)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'CSRF token validation failed. Please refresh and try again.',
                'code' => 403
            ]);
            exit;
        }

        $action = trim((string) ($input['action'] ?? 'add_slot'));

        switch ($action) {
            case 'add_slot':
                $formatTime12Hour = function(string $time24): string {
                    $time = substr($time24, 0, 5);
                    $parts = explode(':', $time);
                    if (count($parts) !== 2) return $time;
                    $hour = (int) $parts[0];
                    $minute = $parts[1];
                    $period = $hour >= 12 ? 'PM' : 'AM';
                    $hour12 = $hour % 12;
                    if ($hour12 === 0) $hour12 = 12;
                    return $hour12 . ':' . $minute . ' ' . $period;
                };

                $calendarDate = trim((string) ($input['calendar_date'] ?? ''));
                $startTime = trim((string) ($input['start_time'] ?? ''));
                $endTime = trim((string) ($input['end_time'] ?? ''));
                $pediatricianId = (int) ($input['pediatrician_id'] ?? 0);
                $status = trim((string) ($input['status'] ?? 'Available'));
                
                if (empty($calendarDate)) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Calendar date is required.', 'code' => 400];
                    break;
                }
                
                if (empty($startTime) || empty($endTime)) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Start time and end time are required.', 'code' => 400];
                    break;
                }
                
                if ($pediatricianId <= 0) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Invalid pediatrician ID.', 'code' => 400];
                    break;
                }
                
                if (strlen($startTime) === 5) {
                    $startTime .= ':00';
                }
                if (strlen($endTime) === 5) {
                    $endTime .= ':00';
                }
                
                if (strtotime($endTime) <= strtotime($startTime)) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'End time must be after start time.', 'code' => 400];
                    break;
                }
                
                $durationSeconds = strtotime($endTime) - strtotime($startTime);
                $durationMinutes = $durationSeconds / 60;
                
                if ($durationMinutes < 15) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Slot duration must be at least 15 minutes.', 'code' => 400];
                    break;
                }
                
                $calendarController = new \PediaCare\Controllers\CalendarController();
                $calendarDay = $calendarController->byDate($calendarDate);
                
                if (!$calendarDay) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Calendar entry not found for this date. Please ask admin to create it first.', 'code' => 400];
                    break;
                }
                
                if ((int) ($calendarDay['is_open'] ?? 0) !== 1) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Cannot add slots to a closed clinic day.', 'code' => 400];
                    break;
                }
                
                $configuredDuration = (int) ($calendarDay['slot_duration_mins'] ?? 30);
                $maxDuration = min($configuredDuration * 4, 120);                
                if ($durationMinutes > $maxDuration) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => "Slot duration cannot exceed {$maxDuration} minutes (configured: {$configuredDuration} min).", 'code' => 400];
                    break;
                }
                
                $openingTime = substr((string) ($calendarDay['opening_time'] ?? '00:00:00'), 0, 8);
                $closingTime = substr((string) ($calendarDay['closing_time'] ?? '23:59:59'), 0, 8);

                if (!empty($openingTime) && $startTime < $openingTime) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Slot start time is before clinic opening time (' . $formatTime12Hour($openingTime) . ').', 'code' => 400];
                    break;
                }

                if (!empty($closingTime) && $endTime > $closingTime) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Slot end time is after clinic closing time (' . $formatTime12Hour($closingTime) . ').', 'code' => 400];
                    break;
                }

                $breakStartTime = !empty($calendarDay['break_start_time']) ? substr((string) $calendarDay['break_start_time'], 0, 8) : null;
                $breakEndTime = !empty($calendarDay['break_end_time']) ? substr((string) $calendarDay['break_end_time'], 0, 8) : null;

                if ($breakStartTime && $breakEndTime) {
                    $slotOverlapsBreak = ($startTime < $breakEndTime && $endTime > $breakStartTime);

                    if ($slotOverlapsBreak) {
                        http_response_code(400);
                        $response = ['success' => false, 'error' => 'Slot overlaps with break time (' . $formatTime12Hour($breakStartTime) . ' - ' . $formatTime12Hour($breakEndTime) . '). Please choose a different time.', 'code' => 400];
                        break;
                    }
                }
                
                $pdo = \PediaCare\Database\DatabaseConnection::getConnection();
                $overlapCheck = $pdo->prepare("
                    SELECT s.slot_id, s.start_time, s.end_time
                    FROM slots s
                    INNER JOIN calendar c ON c.calendar_id = s.calendar_id
                    WHERE c.calendar_date = ?
                    AND s.pediatrician_id = ?
                    AND s.start_time < ?
                    AND s.end_time > ?
                ");
                $overlapCheck->execute([$calendarDate, $pediatricianId, $endTime, $startTime]);
                $overlappingSlot = $overlapCheck->fetch(\PDO::FETCH_ASSOC);
                
                if ($overlappingSlot) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'This time slot overlaps with an existing slot (' . $formatTime12Hour((string) $overlappingSlot['start_time']) . ' - ' . $formatTime12Hour((string) $overlappingSlot['end_time']) . '). Please choose a different time.', 'code' => 400];
                    break;
                }
                
                $result = $slotsService->createSlot(
                    0,
                    $startTime,
                    $endTime,
                    $pediatricianId,
                    $calendarDate,
                    $status
                );

                if ($result['success'] ?? false) {
                    $response = [
                        'success' => true,
                        'message' => 'Time slot added successfully for ' . date('F j, Y', strtotime($calendarDate)) . '.',
                        'slot_id' => $result['slot_id'] ?? null
                    ];
                } else {
                    http_response_code(400);
                    $response = [
                        'success' => false,
                        'error' => $result['error'] ?? 'Failed to create slot.',
                        'code' => 400
                    ];
                }
                break;

            case 'delete_slot':
                $slotId = (int) ($input['slot_id'] ?? 0);

                if ($slotId <= 0) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Invalid slot ID.', 'code' => 400];
                    break;
                }

                $pdo = \PediaCare\Database\DatabaseConnection::getConnection();
                $appointmentCheck = $pdo->prepare("
                    SELECT appointment_id, status
                    FROM appointments
                    WHERE slot_id = ?
                ");
                $appointmentCheck->execute([$slotId]);
                $appointment = $appointmentCheck->fetch(\PDO::FETCH_ASSOC);

                if ($appointment) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Cannot delete a slot that has an appointment.', 'code' => 400];
                    break;
                }

                $result = $slotsService->deleteSlot($slotId);

                if ($result['success'] ?? false) {
                    $response = [
                        'success' => true,
                        'message' => 'Time slot deleted successfully.'
                    ];
                } else {
                    http_response_code(400);
                    $response = [
                        'success' => false,
                        'error' => $result['error'] ?? 'Failed to delete slot.',
                        'code' => 400
                    ];
                }
                break;

            default:
                http_response_code(400);
                $response = ['success' => false, 'error' => 'Invalid action specified.', 'code' => 400];
        }
    } else {
        http_response_code(405);
        $response = ['success' => false, 'error' => 'Method not allowed.', 'code' => 405];
    }

    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => 500
    ], JSON_INVALID_UTF8_SUBSTITUTE);
}
