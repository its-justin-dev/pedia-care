<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;
use PediaCare\Core\Router;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient'):
?>
<div class="sq-middle-row" style="margin-bottom:20px;">

    <div class="sq-card sq-chart-card sq-chart-primary">
        <div class="sq-card-header">
            <div>
                <h3>Pediatric Care &amp; Visit Trajectory</h3>
                <p class="sq-card-subtitle">Encounter fees, consultation track &amp; clinic checkup cadence</p>
            </div>
            <span class="sq-chart-tag" style="background:#e0f2fe; color:#0284c7; padding:4px 10px; border-radius:8px; font-size: var(--fs-badge); font-weight: var(--fw-badge);">
                <i class="bi bi-activity"></i> Clinical Timeline
            </span>
        </div>
        <div class="sq-card-body" style="padding:16px;">
            <?php if (!empty($hasCheckupTimeline)): ?>
                <div id="patientCareTimelineChart" style="min-height: 290px;"></div>
            <?php else: ?>
                <p role="status">No clinical encounter history is available yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Consultation Categories</h3>
                <p class="sq-card-subtitle">Distribution of appointments by consultation category</p>
            </div>
            <a href="<?= Router::url('/patient/appointment') ?>" class="sq-see-all">Visits</a>
        </div>
        <div class="sq-card-body" style="padding:16px;">
            <?php if (!empty($hasVisitTypeData)): ?>
                <div id="patientVisitTypeChart" style="min-height: 290px;"></div>
            <?php else: ?>
                <p role="status">No appointment history is available yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
elseif ($role === 'pediatrician'):
    $monthlyActivity = $monthlyActivity ?? ['labels' => [], 'appointments' => [], 'encounters' => []];
    $services = $services ?? ['labels' => [], 'series' => []];
    $hasActivityData = array_sum($monthlyActivity['appointments'] ?? []) + array_sum($monthlyActivity['encounters'] ?? []) > 0;
    $hasServiceData = array_sum($services['series'] ?? []) > 0;
?>
<section class="pediatrician-dashboard-analytics" aria-label="Clinical analytics">
    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Clinic Activity</h3>
                <p class="sq-card-subtitle">Appointments and completed encounters over the past six months</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-activity" aria-hidden="true"></i> Six-month trend</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasActivityData): ?>
                <div id="pediatricianActivityChart" aria-label="Monthly appointments and clinical encounters chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                    <span>No appointment or encounter activity is available for this period.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Services</h3>
                <p class="sq-card-subtitle">Appointment service mix across the past twelve months</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-pie-chart" aria-hidden="true"></i> Visit mix</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasServiceData): ?>
                <div id="pediatricianServicesChart" aria-label="Services distribution chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-pie-chart" aria-hidden="true"></i>
                    <span>No service data is available for this period.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>
</section>

<?php
elseif ($role === 'staff'):
    $clinicChartPrefix = 'staff';
    $clinicChartData = $staffChartData ?? [];
    $clinicChartsUnavailable = $dashboardUnavailable ?? false;
    require __DIR__ . '/metrics/clinicCharts.php';
    ?>

<?php
elseif ($role === 'administrator'):
    $monthlyIncome = $monthlyIncome ?? ['labels' => [], 'series' => []];
    $appointmentStatusCounts = $appointmentStatusCounts ?? [];
    $ageBrackets = $ageBrackets ?? [];
    $services = $services ?? ['labels' => [], 'series' => []];
    $sexCounts = $sexCounts ?? ['male' => 0, 'female' => 0];
    $analyticsUnavailable = $analyticsUnavailable ?? false;
    $monthlyActivity = $monthlyActivity ?? ['labels' => [], 'appointments' => [], 'encounters' => []];
    $bookingTypes = $bookingTypes ?? [];
    $scheduleUtilization = $scheduleUtilization ?? ['labels' => [], 'booked' => [], 'capacity' => []];
    $doctorLoad = $doctorLoad ?? [];
    $hasIncomeData = array_sum($monthlyIncome['series'] ?? []) > 0;
    $hasStatusData = array_sum($appointmentStatusCounts) > 0;
    $hasAgeData = array_sum($ageBrackets) > 0;
    $hasServiceData = array_sum($services['series'] ?? []) > 0;
    $hasActivityData = array_sum($monthlyActivity['appointments'] ?? []) + array_sum($monthlyActivity['encounters'] ?? []) > 0;
    $hasBookingData = array_sum($bookingTypes) > 0;
    $hasScheduleData = array_sum($scheduleUtilization['booked'] ?? []) + array_sum($scheduleUtilization['capacity'] ?? []) > 0;
    $hasDoctorLoadData = $doctorLoad !== [];
?>
<section class="admin-dashboard-analytics" aria-label="Clinic analytics">
    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Clinic Income</h3>
                <p class="sq-card-subtitle">Collected payments over the past six months</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-cash-stack" aria-hidden="true"></i> Six-month trend</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasIncomeData): ?>
                <div id="adminIncomeChart" aria-label="Monthly collected income chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-cash-stack" aria-hidden="true"></i>
                    <span><?= $analyticsUnavailable ? 'Income analytics are temporarily unavailable.' : 'No collected payments are available for this period.' ?></span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Appointment Status Breakdown</h3>
                <p class="sq-card-subtitle">All bookings by outcome across the clinic</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-pie-chart" aria-hidden="true"></i> All time</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasStatusData): ?>
                <div id="adminStatusChart" aria-label="Appointment status distribution chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-calendar2-x" aria-hidden="true"></i>
                    <span>No appointment history is available yet.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Patient Demographics</h3>
                <p class="sq-card-subtitle">Registry distribution by age group and sex</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-bar-chart" aria-hidden="true"></i> Registry</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasAgeData): ?>
                <div id="adminAgeChart" aria-label="Patient age distribution chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-bar-chart" aria-hidden="true"></i>
                    <span>No patient registry data is available yet.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Service Mix</h3>
                <p class="sq-card-subtitle">Appointment distribution by clinic service, past twelve months</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-pie-chart" aria-hidden="true"></i> Visit mix</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasServiceData): ?>
                <div id="adminServicesChart" aria-label="Services distribution chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-pie-chart" aria-hidden="true"></i>
                    <span>No service data is available for this period.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>
</section>

<section class="admin-dashboard-analytics" aria-label="Operations analytics">
    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Clinic Activity</h3>
                <p class="sq-card-subtitle">Appointments and completed encounters over the past six months</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-activity" aria-hidden="true"></i> Six-month trend</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasActivityData): ?>
                <div id="adminActivityChart" aria-label="Monthly clinic activity chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                    <span>No appointment or encounter activity is available for this period.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Booking Channel</h3>
                <p class="sq-card-subtitle">Online bookings versus walk-in visits, all time</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-diagram-3" aria-hidden="true"></i> Channels</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasBookingData): ?>
                <div id="adminBookingChannelChart" aria-label="Booking channel distribution chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-diagram-3" aria-hidden="true"></i>
                    <span>No booking data is available yet.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Schedule Utilization</h3>
                <p class="sq-card-subtitle">Booked slots against open capacity for the next seven days</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-calendar-week" aria-hidden="true"></i> Next 7 days</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasScheduleData): ?>
                <div id="adminScheduleChart" aria-label="Schedule utilization chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-calendar-week" aria-hidden="true"></i>
                    <span>No open schedule slots in the coming days.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="sq-card sq-chart-card">
        <div class="sq-card-header">
            <div>
                <h3>Pediatrician Workload</h3>
                <p class="sq-card-subtitle">Appointments assigned to each doctor today</p>
            </div>
            <span class="sq-chart-tag"><i class="bi bi-person-badge" aria-hidden="true"></i> Today</span>
        </div>
        <div class="sq-card-body pediatrician-dashboard-chart-body">
            <?php if ($hasDoctorLoadData): ?>
                <div id="adminWorkloadChart" aria-label="Pediatrician workload chart"></div>
            <?php else: ?>
                <div class="pediatrician-dashboard-empty-chart">
                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                    <span>No pediatrician roster is available.</span>
                </div>
            <?php endif; ?>
        </div>
    </article>
</section>

<?php
    $clinicChartPrefix = 'admin';
    $clinicChartData = $adminChartData ?? [];
    $clinicChartsUnavailable = $clinicDashboardUnavailable ?? true;
    $clinicChartSkip = ['income', 'activity', 'services', 'ages'];
    require __DIR__ . '/metrics/clinicCharts.php';
?>
<?php endif; ?>
