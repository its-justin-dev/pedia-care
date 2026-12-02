<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$patient = $patient ?? null;
$pediatricianCard = $pediatricianCard ?? null;
$queuePanel = $queuePanel ?? ['state' => 'standby', 'ticket' => null, 'ahead' => 0, 'waiting' => 0, 'nowServing' => null, 'called' => null];
$nextAppointment = $nextAppointment ?? null;
$patientCode = $patientCode ?? 'PAT-000000';
$patientFullName = $patientFullName ?? 'Patient';
$ageYears = $ageYears ?? 0;
$ageMonths = $ageMonths ?? 0;
$totalAppointments = $totalAppointments ?? 0;
$todayDate = $todayDate ?? date('l, F j, Y');

$esc = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$queueState = (string) ($queuePanel['state'] ?? 'standby');
$queueTicket = is_array($queuePanel['ticket'] ?? null) ? $queuePanel['ticket'] : null;

$doctorName = trim((string) ($pediatricianCard['first_name'] ?? '') . ' ' . (string) ($pediatricianCard['last_name'] ?? ''));
$doctorFullName = trim(implode(' ', array_filter([
    $pediatricianCard['first_name'] ?? '',
    $pediatricianCard['middle_name'] ?? '',
    $pediatricianCard['last_name'] ?? '',
    $pediatricianCard['suffix'] ?? '',
], static fn ($part): bool => trim((string) $part) !== '')));
$doctorPhoto = trim((string) ($pediatricianCard['photo'] ?? ''));
$doctorPhotoPath = $doctorPhoto !== '' ? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $doctorPhoto) : '';
$doctorVerified = in_array((string) ($pediatricianCard['status'] ?? ''), ['Active'], true);

$ageLabel = $ageYears > 0
    ? $ageYears . ' yr' . ($ageMonths > 0 ? ' ' . $ageMonths . ' mo' : '')
    : $ageMonths . ' mo';

$nextVisitDate = $nextAppointment !== null ? strtotime((string) ($nextAppointment['appointment_date'] ?? '')) : false;
$nextVisitTime = $nextAppointment !== null ? strtotime((string) ($nextAppointment['appointment_time'] ?? '')) : false;
$guardianName = trim(implode(' ', array_filter([
    $patient['guardian_first_name'] ?? '',
    $patient['guardian_middle_name'] ?? '',
    $patient['guardian_last_name'] ?? '',
], static fn ($part): bool => trim((string) $part) !== '')));
$patientPhoto = trim((string) ($patient['photo'] ?? ''));
$patientPhotoPath = $patientPhoto !== '' ? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $patientPhoto) : '';
?>
<section class="pat-care-grid" aria-label="Care team and visit status">

    <article class="sq-card pat-care-card pat-care-queue">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-broadcast" aria-hidden="true"></i> Live Queue Status</h3>
                <p class="sq-card-subtitle"><?= $esc($todayDate) ?></p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/patient/queue'), ENT_QUOTES, 'UTF-8') ?>">Full queue board</a>
        </div>
        <div class="sq-card-body">
            <?php if ($queueTicket !== null): ?>
                <?php
                $stateCopy = match ($queueState) {
                    'with-doctor' => ['Now Serving You', 'The pediatrician has called your ticket.', '#0284c7', '#e0f2fe'],
                    'done' => ['Consultation Completed', 'Your visit is done for today. Thank you!', '#15803d', '#dcfce7'],
                    'skipped' => ['Ticket Skipped', 'Please see the front desk to be re-queued.', '#b91c1c', '#fee2e2'],
                    default => ['Waiting In Line', 'Stay nearby, your ticket will be called.', '#d97706', '#fef3c7'],
                };
                ?>
                <div class="pat-queue-hero">
                    <div class="pat-queue-ticket" style="color:<?= $esc($stateCopy[2]) ?>; background:<?= $esc($stateCopy[3]) ?>;">
                        <span class="pat-queue-ticket-label">Ticket</span>
                        <strong>#<?= sprintf('%02d', (int) ($queueTicket['queue_number'] ?? 0)) ?></strong>
                    </div>
                    <div class="pat-queue-hero-copy">
                        <strong><?= $esc($stateCopy[0]) ?></strong>
                        <span><?= $esc($stateCopy[1]) ?></span>
                    </div>
                </div>

                <div class="pat-queue-stats">
                    <div>
                        <span>Patients ahead</span>
                        <strong><?= (int) ($queuePanel['ahead'] ?? 0) ?></strong>
                    </div>
                    <div>
                        <span>Still waiting</span>
                        <strong><?= (int) ($queuePanel['waiting'] ?? 0) ?></strong>
                    </div>
                    <div>
                        <span>Now serving</span>
                        <strong><?= $queuePanel['nowServing'] !== null ? '#' . sprintf('%02d', (int) $queuePanel['nowServing']) : '—' ?></strong>
                    </div>
                    <div>
                        <span>Called at</span>
                        <strong><?= !empty($queuePanel['called']) ? $esc(date('g:i A', strtotime((string) $queuePanel['called']))) : 'Not yet' ?></strong>
                    </div>
                </div>

                <ul class="pat-queue-meta">
                    <li><i class="bi bi-person-badge" aria-hidden="true"></i> Dr. <?= $esc(trim((string) ($queueTicket['doctor_name'] ?? '')) !== '' ? (string) $queueTicket['doctor_name'] : 'Your pediatrician') ?></li>
                    <li><i class="bi bi-cash-stack" aria-hidden="true"></i> <?= $esc($queueTicket['service_name'] ?? 'Well-child visit') ?></li>
                    <li><i class="bi bi-clock" aria-hidden="true"></i> Slot <?= !empty($queueTicket['slot_start_time']) ? $esc(date('g:i A', strtotime((string) $queueTicket['slot_start_time']))) : '—' ?>
                       <?= !empty($queueTicket['slot_end_time']) ? ' – ' . $esc(date('g:i A', strtotime((string) $queueTicket['slot_end_time']))) : '' ?></li>
                    <li><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= $esc($queueTicket['queue_type'] ?? 'Online') ?> check-in</li>
                </ul>
            <?php elseif ($nextAppointment !== null): ?>
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
                    <strong>No active ticket today</strong>
                    <span>You are not in the clinic queue yet. Your ticket number is issued at check-in on <?= $nextVisitDate !== false ? $esc(date('D, M j, Y', $nextVisitDate)) : 'your visit day' ?>.</span>
                    <a class="usr-btn-primary pat-queue-empty-btn" href="<?= htmlspecialchars(Router::url('/patient/queue'), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-list-ol" aria-hidden="true"></i><span>Watch Queue Board</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-calendar-plus" aria-hidden="true"></i></span>
                    <strong>You are not queued yet</strong>
                    <span>No ticket and no scheduled visit. Book a consultation to reserve your place in the daily queue.</span>
                    <a class="usr-btn-primary pat-queue-empty-btn" href="<?= htmlspecialchars(Router::url('/patient/appointment#book'), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-calendar-plus-fill" aria-hidden="true"></i><span>Book Appointment</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card pat-care-card pat-care-doctor">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-heart-pulse" aria-hidden="true"></i> Your Pediatrician</h3>
                <p class="sq-card-subtitle">Attending doctor for this child’s record</p>
            </div>
            <?php if ($doctorVerified): ?>
                <span class="pat-care-verified"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified</span>
            <?php endif; ?>
        </div>
        <div class="sq-card-body">
            <?php if ($pediatricianCard !== null): ?>
                <div class="pat-doctor-id">
                    <?php if ($doctorPhotoPath !== '' && is_file($doctorPhotoPath)): ?>
                        <img src="<?= htmlspecialchars(Router::url('/' . ltrim($doctorPhoto, '/\\')), ENT_QUOTES, 'UTF-8') ?>" alt="" class="pat-doctor-photo">
                    <?php else: ?>
                        <span class="pat-doctor-initial" aria-hidden="true"><?= $esc(mb_strtoupper(mb_substr($doctorName !== '' ? $doctorName : 'D', 0, 1))) ?></span>
                    <?php endif; ?>
                    <div class="pat-doctor-name-col">
                        <strong>Dr. <?= $esc($doctorFullName !== '' ? $doctorFullName : 'Pediatrician') ?></strong>
                        <span><?= $esc($pediatricianCard['specialty'] ?? 'General Pediatrics') ?>
                            <?= !empty($pediatricianCard['subspecialty']) ? ' · ' . $esc($pediatricianCard['subspecialty']) : '' ?></span>
                        <small><?= $esc($pediatricianCard['doctor_code'] ?? '') ?>
                            <?= !empty($pediatricianCard['years_experience']) ? ' · ' . (int) $pediatricianCard['years_experience'] . ' yrs experience' : '' ?></small>
                    </div>
                </div>

                <dl class="pat-care-facts">
                    <div><dt>PRC License</dt><dd><?= $esc($pediatricianCard['prc_license_number'] ?? '—') ?></dd></div>
                    <div><dt>Consultation Fee</dt><dd><?= htmlspecialchars(\PediaCare\Configs\EnvHelper::currency()) ?><?= number_format((float) ($pediatricianCard['consultation_fee'] ?? 0), 2) ?></dd></div>
                    <div><dt>Hospital Affiliation</dt><dd><?= $esc($pediatricianCard['hospital_affiliation'] ?? '—') ?></dd></div>
                    <div><dt>Contact</dt><dd><?= $esc($pediatricianCard['contact_number'] ?? '—') ?></dd></div>
                    <div><dt>Email</dt><dd><?= $esc($pediatricianCard['email'] ?? '—') ?></dd></div>
                    <div><dt>Clinic Address</dt><dd><?= $esc($pediatricianCard['clinic_address'] ?? '—') ?></dd></div>
                </dl>
            <?php else: ?>
                <div class="pat-queue-empty">
                    <span class="pat-queue-empty-icon"><i class="bi bi-person-x" aria-hidden="true"></i></span>
                    <strong>No pediatrician on file yet</strong>
                    <span>Your attending doctor appears here after your first booked or completed visit.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card pat-care-card pat-care-child">
        <div class="sq-card-header">
            <div>
                <h3><i class="bi bi-person-vcard" aria-hidden="true"></i> Child &amp; Guardian Record</h3>
                <p class="sq-card-subtitle">Registry details on file with the clinic</p>
            </div>
            <a class="sq-see-all" href="<?= htmlspecialchars(Router::url('/patient/profile'), ENT_QUOTES, 'UTF-8') ?>">Edit profile</a>
        </div>
        <div class="sq-card-body">
            <div class="pat-doctor-id">
                <?php if ($patientPhotoPath !== '' && is_file($patientPhotoPath)): ?>
                    <img src="<?= htmlspecialchars(Router::url('/' . ltrim($patientPhoto, '/\\')), ENT_QUOTES, 'UTF-8') ?>" alt="" class="pat-doctor-photo">
                <?php else: ?>
                    <span class="pat-doctor-initial" aria-hidden="true"><?= $esc(mb_strtoupper(mb_substr($patientFullName, 0, 1))) ?></span>
                <?php endif; ?>
                <div class="pat-doctor-name-col">
                    <strong><?= $esc($patientFullName) ?></strong>
                    <span><?= $esc($patientCode) ?> · <?= $esc($ageLabel) ?> · <?= $esc($patient['sex'] ?? '—') ?></span>
                    <small>Born <?= !empty($patient['birth_date']) ? $esc(date('F j, Y', strtotime((string) $patient['birth_date']))) : '—' ?>
                        <?= !empty($patient['birth_time']) ? ' at ' . $esc(date('g:i A', strtotime((string) $patient['birth_time']))) : '' ?></small>
                </div>
            </div>

            <div class="pat-care-tags">
                <span class="pat-tag pat-tag-sky"><i class="bi bi-droplet" aria-hidden="true"></i> <?= $esc($patient['blood_type'] ?? 'Unknown') ?> blood</span>
                <?php if (!empty($patient['philhealth_no'])): ?>
                    <span class="pat-tag pat-tag-emerald"><i class="bi bi-card-list" aria-hidden="true"></i> PhilHealth <?= $esc($patient['philhealth_no']) ?></span>
                <?php else: ?>
                    <span class="pat-tag pat-tag-neutral"><i class="bi bi-card-list" aria-hidden="true"></i> No PhilHealth no. on file</span>
                <?php endif; ?>
                <span class="pat-tag pat-tag-neutral"><i class="bi bi-calendar3" aria-hidden="true"></i> Registered <?= !empty($patient['created_at']) ? $esc(date('M j, Y', strtotime((string) $patient['created_at']))) : '—' ?></span>
            </div>

            <dl class="pat-care-facts">
                <div><dt>Guardian</dt><dd><?= $esc($guardianName !== '' ? $guardianName : '—') ?>
                    <?= !empty($patient['guardian_relationship']) ? '(' . $esc($patient['guardian_relationship']) . ')' : '' ?></dd></div>
                <div><dt>Guardian Contact</dt><dd><?= $esc($patient['guardian_contact'] ?? '—') ?></dd></div>
                <div><dt>Guardian Email</dt><dd><?= $esc($patient['guardian_email'] ?? '—') ?></dd></div>
                <div><dt>Address</dt><dd><?= $esc($patient['address'] ?? ($patient['guardian_address'] ?? '—')) ?></dd></div>
            </dl>
        </div>
    </article>
</section>
