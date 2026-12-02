<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Controllers\CalendarController;
use PediaCare\Services\SlotsService;
use PediaCare\Core\Csrf;
use PediaCare\Core\Session;
use PediaCare\Middleware\RoleMiddleware;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

Session::start();

try {
    RoleMiddleware::check(['Staff', 'Receptionist', 'Administrator']);

    $controller = new CalendarController();
    $slotsService = new SlotsService();

    $normaliseTime = static function (mixed $value): string {
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return '';
        }
        return strlen($value) === 5 ? $value . ':00' : substr($value, 0, 8);
    };

    $generateSlotsForDay = static function (string $calendarDate, string $openingTime, string $closingTime, int $slotDuration) use ($slotsService): int {
        $pdo = \PediaCare\Database\DatabaseConnection::getConnection();
        $stmt = $pdo->prepare("SELECT pediatrician_id FROM pediatricians WHERE status = 'Active'");
        $stmt->execute();
        $pediatricians = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        $generated = 0;
        foreach ($pediatricians as $doctorId) {
            $slotResult = $slotsService->generateDaySlots(
                $calendarDate,
                $openingTime,
                $closingTime,
                $slotDuration,
                (int) $doctorId
            );
            if ($slotResult['success'] ?? false) {
                $generated += (int) ($slotResult['generated_slots'] ?? 0);
            }
        }

        return $generated;
    };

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

        $action = trim((string) ($input['action'] ?? 'save'));

        switch ($action) {
            case 'save':
                $calendarDate = trim((string) ($input['calendar_date'] ?? ''));
                
                if (empty($calendarDate)) {
                    http_response_code(400);
                    $response = ['success' => false, 'error' => 'Calendar date is required.', 'code' => 400];
                    break;
                }

                $existing = $controller->byDate($calendarDate);
                
                $calendarData = [
                    'calendar_date' => $calendarDate,
                    'day_of_week' => date('l', strtotime($calendarDate)),
                    'is_open' => (int) ($input['is_open'] ?? 1),
                    'availability_status' => trim((string) ($input['availability_status'] ?? 'Full Day')),
                    'opening_time' => !empty($input['opening_time']) ? trim((string) $input['opening_time']) : null,
                    'closing_time' => !empty($input['closing_time']) ? trim((string) $input['closing_time']) : null,
                    'break_start_time' => !empty($input['break_start_time']) ? trim((string) $input['break_start_time']) : null,
                    'break_end_time' => !empty($input['break_end_time']) ? trim((string) $input['break_end_time']) : null,
                    'total_hours' => !empty($input['total_hours']) ? (float) $input['total_hours'] : 8.0,
                    'max_appointments' => !empty($input['max_appointments']) ? (int) $input['max_appointments'] : 20,
                    'slot_duration_mins' => !empty($input['slot_duration_mins']) ? (int) $input['slot_duration_mins'] : 30,
                    'holiday_title' => !empty($input['holiday_title']) ? trim((string) $input['holiday_title']) : null,
                    'notes' => !empty($input['notes']) ? trim((string) $input['notes']) : null,
                ];

                if ($existing && isset($existing['calendar_id'])) {
                    $calendarId = (int) $existing['calendar_id'];

                    $openingChanged = $normaliseTime($existing['opening_time'] ?? '') !== $normaliseTime($calendarData['opening_time'] ?? '');
                    $closingChanged = $normaliseTime($existing['closing_time'] ?? '') !== $normaliseTime($calendarData['closing_time'] ?? '');
                    $breakStartChanged = $normaliseTime($existing['break_start_time'] ?? '') !== $normaliseTime($calendarData['break_start_time'] ?? '');
                    $breakEndChanged = $normaliseTime($existing['break_end_time'] ?? '') !== $normaliseTime($calendarData['break_end_time'] ?? '');
                    $slotDurationChanged = (int) ($existing['slot_duration_mins'] ?? 30) !== (int) ($calendarData['slot_duration_mins'] ?? 30);

                    $response = $controller->update($calendarId, $calendarData);

                    if ($response['success'] ?? false) {
                        $deletedSlots = 0;
                        $blockedSlots = 0;
                        $generatedSlots = 0;

                        if ($openingChanged || $closingChanged || $breakStartChanged || $breakEndChanged || $slotDurationChanged) {
                            $pdo = \PediaCare\Database\DatabaseConnection::getConnection();

                            $newOpeningTime = $normaliseTime($calendarData['opening_time'] ?? '') ?: '00:00:00';
                            $newClosingTime = $normaliseTime($calendarData['closing_time'] ?? '') ?: '23:59:59';
                            $newBreakStart = $normaliseTime($calendarData['break_start_time'] ?? '');
                            $newBreakEnd = $normaliseTime($calendarData['break_end_time'] ?? '');

                            $invalidCondition = "(start_time < ? OR end_time > ?";
                            $params = [$newOpeningTime, $newClosingTime];

                            if ($newBreakStart !== '' && $newBreakEnd !== '') {
                                $invalidCondition .= " OR (start_time < ? AND end_time > ?)";
                                $params[] = $newBreakEnd;
                                $params[] = $newBreakStart;
                            }
                            $invalidCondition .= ")";

                            // slots has no appointment column; appointments.slot_id is the link and its FK is ON DELETE RESTRICT
                            $hasAppointment = "EXISTS (SELECT 1 FROM appointments ap WHERE ap.slot_id = slots.slot_id)";

                            $updateSql = "UPDATE slots SET status = 'Unavailable' WHERE calendar_id = ? AND {$invalidCondition} AND {$hasAppointment}";
                            $updateParams = array_merge([$calendarId], $params);
                            $updateStmt = $pdo->prepare($updateSql);
                            $updateStmt->execute($updateParams);
                            $blockedSlots = $updateStmt->rowCount();

                            $deleteSql = "DELETE FROM slots WHERE calendar_id = ? AND {$invalidCondition} AND NOT {$hasAppointment}";
                            $deleteParams = array_merge([$calendarId], $params);
                            $deleteStmt = $pdo->prepare($deleteSql);
                            $deleteStmt->execute($deleteParams);
                            $deletedSlots = $deleteStmt->rowCount();
                        }

                        if ((int) $calendarData['is_open'] === 1) {
                            $generatedSlots = $generateSlotsForDay(
                                $calendarDate,
                                $normaliseTime($calendarData['opening_time'] ?? '') ?: '08:00:00',
                                $normaliseTime($calendarData['closing_time'] ?? '') ?: '17:00:00',
                                (int) ($calendarData['slot_duration_mins'] ?? 30)
                            );
                        }

                        $response['message'] = 'Schedule updated successfully for ' . date('F j, Y', strtotime($calendarDate)) . '.';

                        $messageParts = [];
                        if ($deletedSlots > 0) {
                            $messageParts[] = "Removed {$deletedSlots} available slot(s)";
                        }
                        if ($blockedSlots > 0) {
                            $messageParts[] = "Marked {$blockedSlots} slot(s) with appointments as unavailable";
                        }
                        if ($generatedSlots > 0) {
                            $messageParts[] = "Added {$generatedSlots} new slot(s)";
                        }
                        if ($messageParts !== []) {
                            $response['message'] .= ' ' . implode(', ', $messageParts) . '.';
                        }

                        $response['mode'] = 'update';
                        $response['deleted_slots'] = $deletedSlots;
                        $response['blocked_slots'] = $blockedSlots;
                        $response['generated_slots'] = $generatedSlots;
                    }
                } else {
                    $response = $controller->store($calendarData);
                    
                    if ($response['success'] ?? false) {
                        $calendarId = (int) ($response['calendar_id'] ?? 0);
                        $response['message'] = 'Schedule created successfully for ' . date('F j, Y', strtotime($calendarDate)) . '.';
                        $response['mode'] = 'create';
                        
                        if ((int) $calendarData['is_open'] === 1 && $calendarId > 0) {
                            $totalGenerated = $generateSlotsForDay(
                                $calendarDate,
                                $normaliseTime($calendarData['opening_time'] ?? '') ?: '08:00:00',
                                $normaliseTime($calendarData['closing_time'] ?? '') ?: '17:00:00',
                                (int) ($calendarData['slot_duration_mins'] ?? 30)
                            );

                            if ($totalGenerated > 0) {
                                $response['message'] .= " Generated {$totalGenerated} slots.";
                            }
                        }
                    }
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
    error_log('Calendar API request failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An internal server error occurred.',
        'code' => 500
    ], JSON_INVALID_UTF8_SUBSTITUTE);
}
