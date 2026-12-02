<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$clinic = $appConfig['clinic'] ?? [];
?>
<section id="about" class="about-section">
    <div class="container about-container">
        <div class="about-card">
            <div class="about-card-tag">Clinical Dedication</div>
            <h3 class="about-card-title">Pediatric Excellence Focused On Child Well-being</h3>
            <p class="about-card-text">
                From routine preventative assessments and growth milestone tracking to immediate triage of childhood illness, our clinic provides structured pediatric medicine in an approachable and supportive setting.
            </p>

            <div class="about-checklist">
                <div class="about-check-row">
                    <div class="about-check-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div class="about-check-text">
                        <strong>Qualified Pediatric Practitioners</strong>
                        <p>Specialized licensed pediatrician and dedicated front desk clinical staff.</p>
                    </div>
                </div>

                <div class="about-check-row">
                    <div class="about-check-icon">
                        <i class="bi bi-heart-pulse"></i>
                    </div>
                    <div class="about-check-text">
                        <strong>Sanitized &amp; Child-Friendly Setting</strong>
                        <p>Comfortable examination spaces configured to keep children calm and confident.</p>
                    </div>
                </div>

                <div class="about-check-row">
                    <div class="about-check-icon">
                        <i class="bi bi-heart-pulse"></i>
                    </div>
                    <div class="about-check-text">
                        <strong>Transparent Billing &amp; Official Receipts</strong>
                        <p>Itemized consultation, laboratory fees, and dispensary records with digital verification.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="about-details-content">
            <span class="badge">
                <i class="bi bi-geo-alt-fill"></i> Community Healthcare
            </span>
            <h2 class="about-details-heading">Serving Families In &amp; Around <?= htmlspecialchars((string) ($clinic['address'] ?? '')) ?></h2>
            <p class="about-details-desc">
                Our clinic was established with a singular mission: to make high-quality, comprehensive pediatric care accessible, compassionate, and organized for every family.
            </p>
            <p class="about-details-desc">
                By integrating a real-time queueing engine with scheduled appointments, we respect your family's time while guaranteeing unhurried consultations with our doctor.
            </p>

            <div class="about-kpi-grid">
                <div class="about-kpi-box">
                    <span class="about-kpi-number">100%</span>
                    <span class="about-kpi-label">DOH Vaccine Compliance</span>
                </div>
                <div class="about-kpi-box">
                    <span class="about-kpi-number">0-18</span>
                    <span class="about-kpi-label">Years Age Range Served</span>
                </div>
                <div class="about-kpi-box">
                    <span class="about-kpi-number">6 Days</span>
                    <span class="about-kpi-label">Weekly Outpatient Care</span>
                </div>
                <div class="about-kpi-box">
                    <span class="about-kpi-number">&lt; 15m</span>
                    <span class="about-kpi-label">Average Outpatient Wait</span>
                </div>
            </div>
        </div>
    </div>
</section>
