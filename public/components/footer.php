<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$appConfig = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$appName = $appConfig['app']['name'] ?? '';
$shortName = $appConfig['app']['short_name'] ?? '';
$clinic = $appConfig['clinic'] ?? [];
$phone = $clinic['phone'] ?? '';
$mobile = $clinic['mobile'] ?? '';
$email = $clinic['email'] ?? '';
$address = $clinic['address'] ?? '';
?>

<footer class="main-footer">
    <div class="footer-container">
        <div class="footer-grid">
            <div class="footer-col brand-col">
                <div class="footer-brand">
                    <span class="brand-icon">
                        <i class="bi bi-hospital"></i>
                    </span>
                    <span class="brand-title"><?= htmlspecialchars($shortName) ?></span>
                </div>
                <p class="footer-desc">
                    Comprehensive pediatric electronic health record and outpatient appointment scheduling system.
                </p>
                <div class="footer-contact-list">
                    <div class="contact-item">
                        <i class="bi bi-geo-alt-fill"></i>
                        <span><?= htmlspecialchars($address) ?></span>
                    </div>
                    <div class="contact-item">
                        <i class="bi bi-telephone-fill"></i>
                        <span><?= htmlspecialchars($phone) ?> &bull; <?= htmlspecialchars($mobile) ?></span>
                    </div>
                    <div class="contact-item">
                        <i class="bi bi-envelope-fill"></i>
                        <span><?= htmlspecialchars($email) ?></span>
                    </div>
                </div>
            </div>

<?php
$isWelcome = \PediaCare\Core\Navigation::isWelcomePage();
$welcomeUrl = \PediaCare\Core\Router::url('/welcome');
$signinUrl = \PediaCare\Core\Router::url('/signin');

$servicesHref = $isWelcome ? '#services' : $welcomeUrl . '#services';
$aboutHref = $isWelcome ? '#about' : $welcomeUrl . '#about';
$scheduleHref = $isWelcome ? '#schedule' : $welcomeUrl . '#schedule';
$contactHref = $isWelcome ? '#contact' : $welcomeUrl . '#contact';
?>
            <div class="footer-col">
                <h4 class="footer-heading">Services</h4>
                <ul class="footer-nav">
                    <li><a href="<?= htmlspecialchars($servicesHref) ?>">General Pediatric Exam</a></li>
                    <li><a href="<?= htmlspecialchars($servicesHref) ?>">Childhood Immunizations</a></li>
                    <li><a href="<?= htmlspecialchars($servicesHref) ?>">Milestone Monitoring</a></li>
                    <li><a href="<?= htmlspecialchars($servicesHref) ?>">Acute Illness Care</a></li>
                    <li><a href="<?= htmlspecialchars($scheduleHref) ?>">Digital Queue Board</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4 class="footer-heading">Portals</h4>
                <ul class="footer-nav">
                    <li><a href="<?= htmlspecialchars($signinUrl) ?>">Patient / Parent Sign In</a></li>
                    <li><a href="<?= htmlspecialchars($signinUrl) ?>">Receptionist Desk</a></li>
                    <li><a href="<?= htmlspecialchars($signinUrl) ?>">Doctor Portal</a></li>
                    <li><a href="<?= htmlspecialchars($signinUrl) ?>">Administrative Control</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4 class="footer-heading">Clinic Hours</h4>
                <div class="hours-card">
                    <?php foreach (($appConfig['clinic']['operating_hours_parsed'] ?? []) as $hoursRow): ?>
                    <?php $isClosed = stripos($hoursRow['time'], 'closed') !== false; ?>
                    <div class="hours-row<?= $isClosed ? ' closed' : '' ?>">
                        <span class="days"><?= htmlspecialchars($hoursRow['days']) ?>:</span>
                        <span class="time"><?= htmlspecialchars($hoursRow['time']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div>
                &copy; <?= date('Y') ?> <?= htmlspecialchars($shortName) ?>. All rights reserved.
            </div>
            <div class="footer-bottom-links">
                <a href="<?= htmlspecialchars($servicesHref) ?>">Services</a>
                <a href="<?= htmlspecialchars($aboutHref) ?>">About</a>
                <a href="<?= htmlspecialchars($scheduleHref) ?>">Schedule</a>
                <a href="<?= htmlspecialchars($contactHref) ?>">Contact</a>
            </div>
        </div>
    </div>
</footer>
