<?php
declare(strict_types=1);

namespace PediaCare\Services;

use PediaCare\Models\PediatricianDashboardModel;

class PediatricianDashboardService
{
    private PediatricianDashboardModel $dashboardModel;

    public function __construct(?PediatricianDashboardModel $dashboardModel = null)
    {
        $this->dashboardModel = $dashboardModel ?? new PediatricianDashboardModel();
    }

    public function getDashboardData(?int $doctorId, ?int $pediatricianUserId): array
    {
        return [
            'summary' => $this->dashboardModel->getSummary($doctorId),
            'clinicalStats' => $this->dashboardModel->getClinicalStats($doctorId),
            'incomeSummary' => $this->dashboardModel->getIncomeSummary($doctorId),
            'recentInvoices' => $this->dashboardModel->getRecentInvoices($doctorId),
            'todayAppointments' => $this->dashboardModel->getTodayAppointments($doctorId),
            'todayQueue' => $this->dashboardModel->getTodayQueue($doctorId),
            'recentCheckups' => $this->dashboardModel->getRecentCheckups($doctorId),
            'monthlyActivity' => $this->dashboardModel->getMonthlyActivity($doctorId),
            'monthlyIncome' => $this->dashboardModel->getMonthlyIncome($doctorId),
            'services' => $this->dashboardModel->getServiceDistribution($doctorId),
            'statusBreakdown' => $this->dashboardModel->getAppointmentStatusBreakdown($doctorId),
            'ageGroups' => $this->dashboardModel->getAgeGroupDistribution($doctorId),
            'sexCounts' => $this->dashboardModel->getSexDistribution($doctorId),
            'milestones' => $this->dashboardModel->getMilestoneDistribution($doctorId),
            'followUps' => $this->dashboardModel->getFollowUpReminders($doctorId),
            'birthdays' => $this->dashboardModel->getTodayBirthdays($doctorId),
        ];
    }
}
