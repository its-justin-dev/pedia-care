<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\StaffDashboardModel;
use PediaCare\Models\PatientInvoicesModel;

class StaffDashboardService
{
    private StaffDashboardModel $dashboardModel;
    private PatientInvoicesModel $invoiceModel;

    public function __construct(?StaffDashboardModel $dashboardModel = null, ?PatientInvoicesModel $invoiceModel = null)
    {
        $this->dashboardModel = $dashboardModel ?? new StaffDashboardModel();
        $this->invoiceModel = $invoiceModel ?? new PatientInvoicesModel();
    }

    public function getDashboardData(int $chartMonths = 6): array
    {
        $registry = $this->dashboardModel->getPatientRegistryAnalytics();

        $summary = $this->getSummary() + [
            'chartCoverage' => (int) ($registry['chartCoverage'] ?? 0),
            'recordedGuardians' => (int) ($registry['recordedGuardians'] ?? 0),
        ];

        return [
            'summary' => $summary,
            'monthlyActivity' => $this->dashboardModel->getMonthlyActivity($chartMonths),
            'queueStatus' => $this->dashboardModel->getQueueStatusBreakdown(),
            'appointmentStatus' => $this->dashboardModel->getAppointmentStatusBreakdown(),
            'paymentMethods' => $this->dashboardModel->getPaymentMethodBreakdown($chartMonths),
            'services' => $this->dashboardModel->getServiceMix($chartMonths),
            'registry' => $registry,
            'recentReceipts' => $this->dashboardModel->getRecentReceipts(),
            'outstandingInvoices' => $this->dashboardModel->getOutstandingInvoices(),
            'upcomingAppointments' => $this->dashboardModel->getUpcomingAppointments(),
            'recentEncounters' => $this->dashboardModel->getPendingEncounters(),
            'abnormalVitals' => $this->dashboardModel->getAbnormalVitalsAlerts(),
            'screeningFollowUps' => $this->dashboardModel->getScreeningFollowUps(),
            'immunizations' => $this->dashboardModel->getImmunizationRecords(),
            'prescriptions' => $this->dashboardModel->getActivePrescriptions(),
            'hourlyBookings' => $this->dashboardModel->getHourlyBookings(),
            'attendance' => $this->dashboardModel->getAttendanceBreakdown(),
            'doctorThroughput' => $this->dashboardModel->getDoctorThroughput(),
            'milestoneCoverage' => $this->dashboardModel->getMilestoneCoverage(),
            'upcomingBirthdays' => $this->dashboardModel->getUpcomingBirthdays(),
            'nextVisitReminders' => $this->dashboardModel->getNextVisitReminders(),
            'recordGaps' => $this->dashboardModel->getRegistryUpkeepLists(),
            'clinicWeek' => $this->dashboardModel->getClinicWeek(),
            'providerAlerts' => $this->dashboardModel->getProviderAlerts(),
            'clinicRoster' => $this->dashboardModel->getClinicRoster(),
            'serviceCatalog' => $this->dashboardModel->getServiceCatalog(),
        ];
    }

    public function getSummary(): array
    {
        return $this->dashboardModel->getSummary()
            + $this->invoiceModel->getBillingKpiSummary()
            + $this->dashboardModel->getClinicalSafetyKpi()
            + $this->dashboardModel->getFlowKpi()
            + $this->dashboardModel->getRegistryUpkeepKpi()
            + $this->dashboardModel->getOperationsKpi();
    }
}
