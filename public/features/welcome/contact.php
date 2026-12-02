<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$clinic = $appConfig['clinic'] ?? [];
$phone = $clinic['phone'] ?? '';
$mobile = $clinic['mobile'] ?? '';
$email = $clinic['email'] ?? '';
$address = $clinic['address'] ?? '';
?>
<section id="contact" class="contact-section">
    <div class="container">
        <h2 class="section-title">Clinic Desk &amp; Contact Details</h2>
        <p class="section-subtitle">
            Direct communication lines for appointment booking, immunization schedules, and clinic desk inquiries.
        </p>

        <div class="contact-grid">
            <div class="sq-contact-card">
                <div class="sq-contact-icon">
                    <i class="bi bi-telephone-fill"></i>
                </div>
                <h3>Telephone &amp; Hotlines</h3>
                <p><strong>Landline:</strong> <?= htmlspecialchars($phone) ?></p>
                <p><strong>Mobile/SMS:</strong> <?= htmlspecialchars($mobile) ?></p>
                <div class="sq-contact-sub"><?= htmlspecialchars((string) ($clinic['operating_hours']['weekdays'] ?? '')) ?></div>
            </div>

            <div class="sq-contact-card">
                <div class="sq-contact-icon">
                    <i class="bi bi-geo-alt-fill"></i>
                </div>
                <h3>Clinic Location</h3>
                <p><?= htmlspecialchars($address) ?></p>
                <div class="sq-contact-sub">Accessible via public transit &amp; private parking</div>
            </div>

            <div class="sq-contact-card">
                <div class="sq-contact-icon">
                    <i class="bi bi-envelope-fill"></i>
                </div>
                <h3>Email &amp; Direct Support</h3>
                <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
                <p>Direct electronic messaging for records and medical documentation inquiries.</p>
                <div class="sq-contact-sub">Inquiries replied within 24 business hours</div>
            </div>
        </div>
    </div>
</section>
