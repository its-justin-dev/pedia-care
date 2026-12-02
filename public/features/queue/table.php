<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

if (!defined('PEDIA_QUEUE_FRAGMENT_RENDER')) {
    ComponentAccessMiddleware::handle(__DIR__);
}

$queueDoctors = $queueDoctors ?? [];
$servicesByDoctor = $servicesByDoctor ?? [];
$queuesByDoctor = $queuesByDoctor ?? [];
$queueBoardError = $queueBoardError ?? '';
$patientQueueTicket = $patientQueueTicket ?? null;
$patientQueuePatient = $patientQueuePatient ?? null;
$patientQueueError = (string) ($patientQueueError ?? '');
$nextQueueDate = (string) ($patientQueueTicket['appointment_date'] ?? '');
$nextQueueTimestamp = $nextQueueDate !== '' ? strtotime($nextQueueDate) : false;
$patientHasActiveQueue = is_array($patientQueueTicket)
    && ((int) ($patientQueueTicket['queue_number'] ?? 0) > 0)
    && (string) ($patientQueueTicket['appointment_date'] ?? '') === date('Y-m-d')
    && in_array((string) ($patientQueueTicket['queue_status'] ?? ''), ['In Progress', 'Waiting', 'Done', 'Skipped'], true);

$showNextQueueNotice = is_array($patientQueueTicket)
    && ($patientQueueTicket['ticket_context'] ?? '') === 'Next Appointment Queue'
    && !$patientHasActiveQueue;
$nextQueueTime = (string) ($patientQueueTicket['appointment_time'] ?? '');
$nextQueueTimeTimestamp = $nextQueueTime !== '' && $nextQueueDate !== ''
    ? strtotime($nextQueueDate . ' ' . $nextQueueTime)
    : false;
$queueStatuses = [
    'In Progress' => ['label' => 'In Progress', 'icon' => 'bi-play-circle'],
    'Waiting' => ['label' => 'Waiting', 'icon' => 'bi-hourglass-split'],
    'Done' => ['label' => 'Done', 'icon' => 'bi-check-circle'],
    'Skipped' => ['label' => 'Skipped', 'icon' => 'bi-skip-forward-circle'],
];
?>

<section class="pat-queue-board" aria-labelledby="patQueueBoardTitle">
    <div class="pat-queue-board-heading">
        <div>
            <h2 id="patQueueBoardTitle">Queue Table</h2>
            <p><?= htmlspecialchars(date('l, F j, Y'), ENT_QUOTES) ?></p>
        </div>
    </div>

    <?php if ($queueBoardError !== ''): ?>
        <?php
        $backendToastErrors = [$queueBoardError];
        require dirname(__DIR__, 2) . '/components/backend_feedback.php';
        ?>
    <?php elseif ($queueDoctors === []): ?>
        <div class="pat-queue-board-empty">
            <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
            <p>No doctors are available to display.</p>
        </div>
    <?php else: ?>
        <?php if (false): // Queue table temporarily disabled per request ?>
        <div class="pat-queue-table-scroll table-ui" role="region" aria-label="Today's queue by doctor" tabindex="0">
            <table class="pat-queue-table">
                <thead>
                    <tr>
                        <th scope="col" class="pat-queue-status-heading">Queue status</th>
                        <?php foreach ($queueDoctors as $doctor): ?>
                            <?php
                            $doctorId = (int) ($doctor['doctor_id'] ?? 0);
                            $doctorName = trim(implode(' ', array_filter([
                                $doctor['first_name'] ?? '',
                                $doctor['middle_name'] ?? '',
                                $doctor['last_name'] ?? '',
                                $doctor['suffix'] ?? '',
                            ], static fn ($part): bool => trim((string) $part) !== '')));
                            $doctorTypes = $servicesByDoctor[$doctorId] ?? [];
                            ?>
                            <th scope="col">
                                <span class="pat-queue-doctor-name">
                                    <?= htmlspecialchars($doctorName !== '' ? 'Dr. ' . trim($doctorName) : 'Doctor #' . $doctorId, ENT_QUOTES) ?>
                                </span>
                                <span class="pat-queue-doctor-types">
                                    <?= $doctorTypes !== []
                                        ? htmlspecialchars(implode(', ', $doctorTypes), ENT_QUOTES)
                                        : 'No service assigned' ?>
                                </span>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($queueStatuses as $status => $statusDetails): ?>
                        <tr>
                            <th scope="row" class="pat-queue-status-cell">
                                <span class="pat-queue-status-label pat-queue-status-<?= strtolower(str_replace(' ', '-', $status)) ?>">
                                    <i class="bi <?= htmlspecialchars($statusDetails['icon'], ENT_QUOTES) ?>" aria-hidden="true"></i>
                                    <?= htmlspecialchars($statusDetails['label'], ENT_QUOTES) ?>
                                </span>
                            </th>
                            <?php foreach ($queueDoctors as $doctor): ?>
                                <?php
                                $doctorId = (int) ($doctor['doctor_id'] ?? 0);
                                $entries = $queuesByDoctor[$doctorId][$status] ?? [];
                                ?>
                                <td>
                                    <?php if ($entries === []): ?>
                                        <span class="pat-queue-no-patients">No patients</span>
                                    <?php else: ?>
                                        <ul class="pat-queue-entry-list">
                                            <?php foreach ($entries as $entry): ?>
                                                <?php
                                                $entryNumber = (int) ($entry['queue_number'] ?? 0);
                                                $myQueueNumber = (int) ($patientQueueTicket['queue_number'] ?? 0);
                                                $isMyTicket = $patientHasActiveQueue && $entryNumber > 0 && $entryNumber === $myQueueNumber;
                                                ?>
                                                <li class="pat-queue-entry<?= $isMyTicket ? ' is-my-ticket' : '' ?>">
                                                    <span class="pat-queue-entry-number">No. <?= $entryNumber ?></span>
                                                    <span class="pat-queue-entry-details">
                                                        <span><?= htmlspecialchars((string) ($entry['service_name'] ?? 'Appointment'), ENT_QUOTES) ?></span>
                                                        <?php if ($isMyTicket): ?>
                                                            <span class="pat-queue-my-ticket-badge" style="font-size: 0.72rem; font-weight: 700; color: #0284c7; background: #e0f2fe; padding: 2px 6px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px; width: fit-content;">
                                                                <i class="bi bi-person-fill"></i> You
                                                            </span>
                                                        <?php endif; ?>
                                                    </span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!$patientHasActiveQueue): ?>
        <div class="pat-queue-future-fallback" id="patCurrentQueueCard" role="status">
            <?php if ($patientQueueError !== ''): ?>
                <?php
                $backendToastErrors = [$patientQueueError];
                require dirname(__DIR__, 2) . '/components/backend_feedback.php';
                ?>
            <?php else: ?>
            <span class="bk-empty-icon"><i class="bi <?= $showNextQueueNotice ? 'bi-calendar2-check' : 'bi-ticket-perforated' ?>" aria-hidden="true"></i></span>
            <?php if ($showNextQueueNotice): ?>
                <p class="bk-empty-text">
                    Your next appointment is
                    <strong><?= $nextQueueTimestamp !== false ? htmlspecialchars(date('D, M j, Y', $nextQueueTimestamp), ENT_QUOTES) : 'scheduled' ?></strong>
                    <?php if ($nextQueueTimeTimestamp !== false): ?>
                        at <strong><?= htmlspecialchars(date('g:i A', $nextQueueTimeTimestamp), ENT_QUOTES) ?></strong>
                    <?php endif; ?>
                    with <strong><?= htmlspecialchars(trim((string) ($patientQueueTicket['doctor_name'] ?? '')) !== '' ? 'Dr. ' . trim((string) $patientQueueTicket['doctor_name']) : 'your pediatrician', ENT_QUOTES) ?></strong>.
                    It is not in today's live queue. Your queue number will appear after arrival and check-in.
                    <a href="<?= \PediaCare\Core\Router::url('/patient/appointments') ?>">View appointments</a>
                </p>
            <?php else: ?>
                <p class="bk-empty-text">
                    You don't have a current queue ticket or upcoming appointment. Book an appointment to follow your place in the live queue.
                    <a href="<?= \PediaCare\Core\Router::url('/patient/appointments') ?>">Book or view appointments</a>
                </p>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($patientHasActiveQueue): ?>
        <?php
        $appointmentDate = (string) ($patientQueueTicket['appointment_date'] ?? '');
        $queueStatus = (string) ($patientQueueTicket['queue_status'] ?? 'Waiting');
        $statusClass = strtolower(str_replace(' ', '-', $queueStatus));
        $queueStages = ['Waiting', 'In Progress', 'Done', 'Skipped'];
        $activeQueueStage = array_search($queueStatus, $queueStages, true);
        $activeQueueStage = $activeQueueStage === false ? 0 : $activeQueueStage;
        $isQueueSkipped = $queueStatus === 'Skipped';
        $isQueueDone = $queueStatus === 'Done';
        ?>
        <div class="pat-current-queue-heading pat-current-queue-heading-inline" id="patCurrentQueueCard">
            <div>
                <h2 id="patCurrentQueueTitle">My Current Queue</h2>
            </div>
        </div>
        <div class="pat-queue-progress <?= $isQueueSkipped ? 'is-skipped' : '' ?> <?= $isQueueDone ? 'is-done' : '' ?>" role="group" aria-label="Queue status progress" style="margin-top: 16px;">
            <?php foreach ($queueStages as $stageIndex => $stage): ?>
                <?php
                $isSkippedStage = $isQueueSkipped && $stageIndex < count($queueStages) - 1;
                $stageClass = $isSkippedStage
                    ? 'is-skipped'
                    : ($stageIndex < $activeQueueStage
                    ? 'completed'
                    : ($stageIndex === $activeQueueStage ? 'active' : ''));
                $stageIcon = match ($stage) {
                    'Waiting' => 'bi-hourglass-split',
                    'In Progress' => 'bi-play-fill',
                    'Done' => 'bi-check-lg',
                    'Skipped' => 'bi-skip-forward-fill',
                };
                ?>
                <?php if ($stageIndex > 0): ?>
                    <span class="pat-queue-progress-line <?= $isQueueSkipped || $stageIndex <= $activeQueueStage ? 'completed' : '' ?>" aria-hidden="true"></span>
                <?php endif; ?>
                <div class="pat-queue-progress-stage <?= $stageClass ?>" <?= $stageIndex === $activeQueueStage ? 'aria-current="step"' : '' ?>>
                    <span class="pat-queue-progress-marker">
                        <?php if ($isSkippedStage): ?>
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        <?php elseif ($stageIndex < $activeQueueStage): ?>
                            <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <?php else: ?>
                            <i class="bi <?= htmlspecialchars($stageIcon, ENT_QUOTES) ?>" aria-hidden="true"></i>
                        <?php endif; ?>
                    </span>
                    <span class="pat-queue-progress-label"><?= htmlspecialchars($stage, ENT_QUOTES) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="pat-current-queue-details" style="margin-top: 20px;">
            <div>
                <span class="pat-current-queue-label">Appointment</span>
                <strong><?= htmlspecialchars((string) ($patientQueueTicket['service_name'] ?? 'Clinic service'), ENT_QUOTES) ?></strong>
            </div>
            <div>
                <span class="pat-current-queue-label">Doctor</span>
                <strong>
                    <?= htmlspecialchars(
                        trim((string) ($patientQueueTicket['doctor_name'] ?? '')) !== ''
                            ? 'Dr. ' . trim((string) $patientQueueTicket['doctor_name'])
                            : 'Doctor not assigned',
                        ENT_QUOTES
                    ) ?>
                </strong>
            </div>
            <div>
                <span class="pat-current-queue-label">Date &amp; time</span>
                <strong>
                    <?= $appointmentDate !== '' ? htmlspecialchars(date('D, M j, Y', strtotime($appointmentDate)), ENT_QUOTES) : 'Date unavailable' ?>
                    <?php if (!empty($patientQueueTicket['appointment_time'])): ?>
                        &middot; <?= htmlspecialchars(date('g:i A', strtotime((string) $patientQueueTicket['appointment_time'])), ENT_QUOTES) ?>
                    <?php endif; ?>
                </strong>
            </div>
            <div>
                <span class="pat-current-queue-label">Queue Number</span>
                <span class="pat-current-queue-number" aria-label="Queue number <?= (int) ($patientQueueTicket['queue_number'] ?? 0) ?>">
                    No. <?= (int) ($patientQueueTicket['queue_number'] ?? 0) ?>
                </span>
            </div>
        </div>
        <?php if (is_array($patientQueuePatient)): ?>
            <?php
            $patientName = trim(implode(' ', array_filter([
                $patientQueuePatient['first_name'] ?? '',
                $patientQueuePatient['middle_name'] ?? '',
                $patientQueuePatient['last_name'] ?? '',
                $patientQueuePatient['suffix'] ?? '',
            ], static fn ($part): bool => trim((string) $part) !== '')));
            $patientBirthDate = (string) ($patientQueuePatient['birth_date'] ?? '');
            $formattedBirthDate = '';
            if ($patientBirthDate !== '') {
                try {
                    $formattedBirthDate = (new \DateTimeImmutable($patientBirthDate))->format('F d, Y');
                } catch (\Throwable $e) {
                    $formattedBirthDate = $patientBirthDate;
                }
            }
            $patientSex = htmlspecialchars((string) ($patientQueuePatient['sex'] ?? ''));
            $bloodType = htmlspecialchars((string) ($patientQueuePatient['blood_type'] ?? 'Unknown'));
            $address = htmlspecialchars((string) ($patientQueuePatient['address'] ?? ''));
            $patientIdNumber = str_pad((string) ($patientQueuePatient['patient_id'] ?? '0'), 8, '0', STR_PAD_LEFT);
            $philhealthNo = htmlspecialchars((string) ($patientQueuePatient['philhealth_no'] ?? 'N/A'));
            $guardianFirstName = htmlspecialchars((string) ($patientQueuePatient['guardian_first_name'] ?? ''));
            $guardianMiddleName = htmlspecialchars((string) ($patientQueuePatient['guardian_middle_name'] ?? ''));
            $guardianLastName = htmlspecialchars((string) ($patientQueuePatient['guardian_last_name'] ?? ''));
            $guardianFullName = trim($guardianFirstName . ' ' . $guardianMiddleName . ' ' . $guardianLastName);
            $guardianRelationship = htmlspecialchars((string) ($patientQueuePatient['guardian_relationship'] ?? ''));
            $patientPhoto = (string) ($patientQueuePatient['photo'] ?? '');
            $patientPhotoPath = dirname(__DIR__, 3) . '/' . ltrim($patientPhoto, '/\\');
            $patientPhotoUrl = \PediaCare\Core\Router::url('/' . ltrim($patientPhoto, '/\\'));
            $patientHasPhoto = $patientPhoto !== '' && file_exists($patientPhotoPath);
            ?>
            <div class="ph-national-id" style="margin-top: 24px;">
                <div class="ph-id-header">
                    <div class="ph-id-logo">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>
                    <div class="ph-id-header-text">
                        <div class="ph-id-title"><?= htmlspecialchars(strtoupper((string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME'))) ?></div>
                        <div class="ph-id-subtitle">Pediatric Patient ID</div>
                    </div>
                    <div class="ph-id-flag">
                        <div class="ph-flag-stripe ph-flag-blue"></div>
                        <div class="ph-flag-stripe ph-flag-red"></div>
                    </div>
                </div>

                <div class="ph-id-body">
                    <div class="ph-id-photo-section">
                        <?php if ($patientHasPhoto): ?>
                            <img src="<?= $patientPhotoUrl ?>" alt="Patient Photo" class="ph-id-photo">
                        <?php else: ?>
                            <div class="ph-id-photo-placeholder">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ph-id-info-section">
                        <div class="ph-id-field">
                            <div class="ph-id-label">PATIENT ID NO.</div>
                            <div class="ph-id-value ph-id-value-primary"><?= $patientIdNumber ?></div>
                        </div>

                        <div class="ph-id-field">
                            <div class="ph-id-label">FULL NAME</div>
                            <div class="ph-id-value ph-id-value-name"><?= htmlspecialchars($patientName !== '' ? $patientName : 'Patient Name') ?></div>
                        </div>

                        <div class="ph-id-field-row">
                            <div class="ph-id-field">
                                <div class="ph-id-label">DATE OF BIRTH</div>
                                <div class="ph-id-value"><?= htmlspecialchars($formattedBirthDate !== '' ? $formattedBirthDate : '—') ?></div>
                            </div>
                            <div class="ph-id-field">
                                <div class="ph-id-label">SEX</div>
                                <div class="ph-id-value"><?= $patientSex !== '' ? $patientSex : '—' ?></div>
                            </div>
                        </div>

                        <div class="ph-id-field-row">
                            <div class="ph-id-label">BLOOD TYPE</div>
                            <div class="ph-id-value"><?= $bloodType ?></div>
                        </div>
                        <div class="ph-id-field">
                            <div class="ph-id-label">PHILHEALTH NO.</div>
                            <div class="ph-id-value"><?= $philhealthNo ?></div>
                        </div>

                        <?php if ($address): ?>
                            <div class="ph-id-field">
                                <div class="ph-id-label">ADDRESS</div>
                                <div class="ph-id-value ph-id-value-address"><?= $address ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if ($guardianFullName): ?>
                            <div class="ph-id-field">
                                <div class="ph-id-label">PARENT / GUARDIAN<?= $guardianRelationship ? ' (' . strtoupper($guardianRelationship) . ')' : '' ?></div>
                                <div class="ph-id-value ph-id-value-guardian"><?= $guardianFullName ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="ph-id-footer">
                    <i class="bi bi-shield-fill-check"></i>
                    <span>Official Patient Record</span>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
