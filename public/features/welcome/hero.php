<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$appConfig = require dirname(__DIR__, 3) . '/configs/appConfig.php';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<section class="hero-section">
    <div class="container hero-container">
        <div class="hero-content">
            <h1 class="hero-title">
                Comprehensive <span>Pediatric Care</span> &amp; Appointment Management
            </h1>
            <p class="hero-desc">
                Specialized outpatient pediatric care with scheduled visits, automated queue tracking, well-baby milestones, and clinical records.
            </p>

            <div class="hero-ribbon">
                <div class="ribbon-cell">
                    <i class="bi bi-people-fill"></i>
                    <span>Consultations: <strong>Direct Specialist</strong></span>
                </div>
                <div class="ribbon-cell">
                    <i class="bi bi-clock-history"></i>
                    <span>Wait Times: <strong>Queue Controlled</strong></span>
                </div>
                <div class="ribbon-cell">
                    <i class="bi bi-shield-check"></i>
                    <span>Records: <strong>Official &amp; Verified</strong></span>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-card-widget">
                <div class="widget-top-banner">
                    <div class="widget-title-row">
                        <div class="widget-avatar">
                            <i class="bi bi-hospital"></i>
                        </div>
                        <div class="widget-clinic-info">
                            <h4><?= htmlspecialchars($shortName) ?></h4>
                            <span>Enterprise Clinical Desk</span>
                        </div>
                    </div>
                    <div class="widget-badge">
                        <i class="bi bi-clock"></i>
                        <span>Mon-Sat</span>
                    </div>
                </div>

                <div class="widget-body">
                    <div class="widget-stat-mini">
                        <div class="stat-left">
                            <div class="stat-circle-icon">
                                <i class="bi bi-person-walking"></i>
                            </div>
                            <span class="stat-title">Daily Walk-in Capacity</span>
                        </div>
                        <span class="stat-val">30+</span>
                    </div>

                    <div class="widget-stat-mini">
                        <div class="stat-left">
                            <div class="stat-circle-icon">
                                <i class="bi bi-heart-pulse"></i>
                            </div>
                            <span class="stat-title">DOH Compliant Protocols</span>
                        </div>
                        <span class="stat-val">100%</span>
                    </div>

                    <div class="widget-checklist">
                        <div class="widget-check-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Pediatrician-led physical examinations</span>
                        </div>
                        <div class="widget-check-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Standard childhood immunization schedules</span>
                        </div>
                        <div class="widget-check-item">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Itemized billing with digital payment tracking</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
