<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);
?>
<section id="services" class="services-section">
    <div class="container">
        <h2 class="section-title">Specialized Clinical Services</h2>
        <p class="section-subtitle">
            Evidence-based pediatric care, preventative screening, and complete clinical record-keeping.
        </p>

        <div class="services-grid">
            <div class="sq-service-card">
                <div class="sq-service-top">
                    <span class="sq-service-title">General Pediatric Exam</span>
                    <div class="sq-service-icon">
                        <i class="bi bi-clipboard-pulse"></i>
                    </div>
                </div>
                <p class="sq-service-desc">
                    Comprehensive physical check-ups to monitor growth milestones, vital signs, nutrition, and routine wellness.
                </p>
                <div class="sq-service-footer">
                    <a href="#schedule" class="sq-service-link">
                        Book Consultation <i class="bi bi-arrow-right-short"></i>
                    </a>
                    <span class="sq-service-tag">Physical Exam</span>
                </div>
            </div>

            <div class="sq-service-card">
                <div class="sq-service-top">
                    <span class="sq-service-title">Routine Immunizations</span>
                    <div class="sq-service-icon">
                        <i class="bi bi-shield-plus"></i>
                    </div>
                </div>
                <p class="sq-service-desc">
                    Age-appropriate vaccine series administered per Philippine Department of Health and pediatric academy standards.
                </p>
                <div class="sq-service-footer">
                    <a href="#schedule" class="sq-service-link">
                        Schedule Vaccine <i class="bi bi-arrow-right-short"></i>
                    </a>
                    <span class="sq-service-tag">Preventative</span>
                </div>
            </div>

            <div class="sq-service-card">
                <div class="sq-service-top">
                    <span class="sq-service-title">Milestone &amp; Nutrition</span>
                    <div class="sq-service-icon">
                        <i class="bi bi-heart-pulse"></i>
                    </div>
                </div>
                <p class="sq-service-desc">
                    Detailed developmental evaluations, motor milestone monitoring, and dietary guidance for infants and toddlers.
                </p>
                <div class="sq-service-footer">
                    <a href="#schedule" class="sq-service-link">
                        Book Assessment <i class="bi bi-arrow-right-short"></i>
                    </a>
                    <span class="sq-service-tag">Development</span>
                </div>
            </div>

            <div class="sq-service-card">
                <div class="sq-service-top">
                    <span class="sq-service-title">Acute Childhood Illness</span>
                    <div class="sq-service-icon">
                        <i class="bi bi-thermometer-high"></i>
                    </div>
                </div>
                <p class="sq-service-desc">
                    Prompt evaluation and therapeutic treatment for fever, pediatric respiratory ailments, and common pediatric conditions.
                </p>
                <div class="sq-service-footer">
                    <a href="#schedule" class="sq-service-link">
                        Visit Today <i class="bi bi-arrow-right-short"></i>
                    </a>
                    <span class="sq-service-tag">Clinical Care</span>
                </div>
            </div>

            <div class="sq-service-card">
                <div class="sq-service-top">
                    <span class="sq-service-title">Automated Queueing</span>
                    <div class="sq-service-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
                <p class="sq-service-desc">
                    Streamlined digital queuing that keeps wait times orderly, predictable, and stress-free for families and children.
                </p>
                <div class="sq-service-footer">
                    <a href="#schedule" class="sq-service-link">
                        View Schedule <i class="bi bi-arrow-right-short"></i>
                    </a>
                    <span class="sq-service-tag">Front Desk</span>
                </div>
            </div>

            <div class="sq-service-card">
                <div class="sq-service-top">
                    <span class="sq-service-title">Electronic Health History</span>
                    <div class="sq-service-icon">
                        <i class="bi bi-folder-check"></i>
                    </div>
                </div>
                <p class="sq-service-desc">
                    Secure clinical history, diagnosis records, and official itemized receipts stored for accurate long-term continuity of care.
                </p>
                <div class="sq-service-footer">
                    <a href="<?= \PediaCare\Core\Router::url('/signin') ?>" class="sq-service-link">
                        Access Portal <i class="bi bi-arrow-right-short"></i>
                    </a>
                    <span class="sq-service-tag">Medical EHR</span>
                </div>
            </div>
        </div>
    </div>
</section>
