<?php
declare(strict_types=1);

namespace PediaCare\Core;

final class Navigation
{
    public const LANDING_PAGE = [
        'brand' => [
            // Defaults only — overridden by APP_SHORT_NAME / APP_SUBTITLE from .env in landingPage().
            'title' => 'PEDIA-Care',
            'subtitle' => 'Clinic System',
            'path' => '/welcome',
            'icon' => 'bi-hospital',
        ],
        'links' => [
            ['label' => 'Services', 'path' => '/welcome#services', 'target' => '#services'],
            ['label' => 'About Us', 'path' => '/welcome#about', 'target' => '#about'],
            ['label' => 'Clinic Hours', 'path' => '/welcome#schedule', 'target' => '#schedule'],
            ['label' => 'Contact', 'path' => '/welcome#contact', 'target' => '#contact'],
        ],
        'actions' => [
            'signin' => [
                'label' => 'Sign In',
                'path' => '/signin',
                'icon' => 'bi-box-arrow-in-right',
                'class' => 'btn-outline',
            ],
            'booking' => [
                'label' => 'Book Consultation',
                'path' => '/welcome#schedule',
                'icon' => 'bi-calendar-plus',
                'class' => 'btn-primary',
            ],
        ],
    ];

    public const MENUS = [
        'Administrator' => [
            ['label' => 'Clinic Dashboard', 'page' => 'index.php', 'path' => '/admin/dashboard', 'icon' => 'bi-speedometer2', 'group' => null],
            ['label' => 'Appointment Management', 'page' => 'index.php', 'path' => '/admin/appointment', 'icon' => 'bi-calendar-check', 'group' => 'Clinical Operations'],
            ['label' => 'Patient Registry', 'page' => 'index.php', 'path' => '/admin/patients', 'icon' => 'bi-people', 'group' => 'Clinical Operations'],
            ['label' => 'Clinical Records', 'page' => 'index.php', 'path' => '/admin/medical_record', 'icon' => 'bi-file-earmark-medical', 'group' => 'Clinical Operations'],
            ['label' => 'Billing & Payments', 'page' => 'index.php', 'path' => '/admin/billing', 'icon' => 'bi-receipt', 'group' => 'Financial Management'],
            ['label' => 'Schedule Management', 'page' => 'schedule.php', 'path' => '/admin/schedule', 'icon' => 'bi-calendar3', 'group' => 'Operational Management'],
            ['label' => 'System Users', 'page' => 'index.php', 'path' => '/admin/users', 'icon' => 'bi-person-gear', 'group' => 'System Administration'],
            ['label' => 'Account Settings', 'page' => 'index.php', 'path' => '/admin/profile', 'icon' => 'bi-person-badge', 'group' => 'Account Settings'],
        ],
        'Staff' => [
            ['label' => 'Operations Dashboard', 'page' => 'index.php', 'path' => '/staff/dashboard', 'icon' => 'bi-speedometer2', 'group' => null],
            ['label' => 'Appointment Booking', 'page' => 'index.php', 'path' => '/staff/appointment', 'icon' => 'bi-calendar-check', 'group' => 'Front Desk Operations'],
            ['label' => 'Patient Registry', 'page' => 'index.php', 'path' => '/staff/patients', 'icon' => 'bi-people', 'group' => 'Front Desk Operations'],
            ['label' => 'Clinical Records', 'page' => 'index.php', 'path' => '/staff/medical_record', 'icon' => 'bi-file-earmark-medical', 'group' => 'Clinical Operations'],
            ['label' => 'Billing & Payments', 'page' => 'index.php', 'path' => '/staff/billing', 'icon' => 'bi-receipt', 'group' => 'Financial Management'],
            ['label' => 'Schedule Management', 'page' => 'schedule.php', 'path' => '/staff/schedule', 'icon' => 'bi-calendar3', 'group' => 'Operational Management'],
            ['label' => 'Account Settings', 'page' => 'index.php', 'path' => '/staff/profile', 'icon' => 'bi-person-badge', 'group' => 'Account Settings'],
        ],
        'Receptionist' => [
            ['label' => 'Front Desk Dashboard', 'page' => 'index.php', 'path' => '/staff/dashboard', 'icon' => 'bi-speedometer2', 'group' => null],
            ['label' => 'Appointment Booking', 'page' => 'index.php', 'path' => '/staff/appointment', 'icon' => 'bi-calendar-check', 'group' => 'Front Desk Operations'],
            ['label' => 'Patient Registry', 'page' => 'index.php', 'path' => '/staff/patients', 'icon' => 'bi-people', 'group' => 'Front Desk Operations'],
            ['label' => 'Billing & Payments', 'page' => 'index.php', 'path' => '/staff/billing', 'icon' => 'bi-receipt', 'group' => 'Financial Management'],
            ['label' => 'Schedule Management', 'page' => 'schedule.php', 'path' => '/staff/schedule', 'icon' => 'bi-calendar3', 'group' => 'Operational Management'],
            ['label' => 'Account Settings', 'page' => 'index.php', 'path' => '/staff/profile', 'icon' => 'bi-person-badge', 'group' => 'Account Settings'],
        ],
        'Pediatrician' => [
            ['label' => 'Practice Dashboard', 'page' => 'index.php', 'path' => '/pediatrician/dashboard', 'icon' => 'bi-speedometer2', 'group' => null],
            ['label' => 'Patient Consultations', 'page' => 'index.php', 'path' => '/pediatrician/appointment', 'icon' => 'bi-calendar-check', 'group' => 'Clinical Practice'],
            ['label' => 'Clinical Records', 'page' => 'index.php', 'path' => '/pediatrician/medical_record', 'icon' => 'bi-file-earmark-medical', 'group' => 'Clinical Practice'],
            ['label' => 'My Schedule', 'page' => 'schedule.php', 'path' => '/pediatrician/schedule', 'icon' => 'bi-calendar3', 'group' => 'Practice Management'],
            // Billing & Payments intentionally removed — billing is handled by Staff/Administrators (restore: re-add ['label' => 'Billing & Payments', 'page' => 'index.php', 'path' => '/pediatrician/billing', 'icon' => 'bi-receipt', 'group' => 'Financial Management'],)
            ['label' => 'Account Settings', 'page' => 'index.php', 'path' => '/pediatrician/profile', 'icon' => 'bi-person-badge', 'group' => 'Account Settings'],
        ],
        'Patient' => [
            ['label' => 'My Health Dashboard', 'page' => 'index.php', 'path' => '/patient/dashboard', 'icon' => 'bi-speedometer2', 'group' => null],
            ['label' => 'My Appointments', 'page' => 'index.php', 'path' => '/patient/appointments', 'icon' => 'bi-calendar-check', 'group' => 'Appointments'],
            ['label' => 'Queue Status', 'page' => 'index.php', 'path' => '/patient/queue', 'icon' => 'bi-clock-history', 'group' => 'Appointments'],
            ['label' => 'Health Records', 'page' => 'index.php', 'path' => '/patient/medical_record', 'icon' => 'bi-file-earmark-medical', 'group' => 'Health Information'],
            ['label' => 'Billing & Payments', 'page' => 'index.php', 'path' => '/patient/billing', 'icon' => 'bi-receipt', 'group' => 'Financial'],
            ['label' => 'Account Settings', 'page' => 'index.php', 'path' => '/patient/profile', 'icon' => 'bi-person-badge', 'group' => 'Account Settings'],
        ],
    ];

    public static function isWelcomePage(): bool
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $path = parse_url($requestUri, PHP_URL_PATH) ?? '';
        $base = Router::getBasePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $clean = rtrim($path, '/');
        return $clean === '' || $clean === '/welcome';
    }

    public static function menu(?string $role = null): array
    {
        $roleKey = $role ?? (string) Session::get('user_role', 'Administrator');
        if ($roleKey === 'Staff' && !isset(self::MENUS['Staff'])) {
            $roleKey = 'Receptionist';
        }
        $raw = self::MENUS[$roleKey] ?? [];
        return array_map(function ($item) {
            // Paths are stored relative to the app root; prefix them with APP_BASE_URL from .env.
            if (isset($item['path']) && str_starts_with($item['path'], '/')) {
                $item['path'] = Router::url($item['path']);
            }
            return $item;
        }, $raw);
    }

    public static function landingPage(): array
    {
        $welcomeUrl = Router::url('/welcome');
        $isWelcome = self::isWelcomePage();

        $servicesTarget = $isWelcome ? '#services' : $welcomeUrl . '#services';
        $aboutTarget    = $isWelcome ? '#about'    : $welcomeUrl . '#about';
        $scheduleTarget = $isWelcome ? '#schedule' : $welcomeUrl . '#schedule';
        $contactTarget  = $isWelcome ? '#contact'  : $welcomeUrl . '#contact';

        $data = self::LANDING_PAGE;
        $data['brand']['title'] = (string) \PediaCare\Configs\EnvHelper::get('APP_SHORT_NAME', $data['brand']['title']);
        $data['brand']['subtitle'] = (string) \PediaCare\Configs\EnvHelper::get('APP_SUBTITLE', $data['brand']['subtitle']);
        $data['brand']['path'] = $isWelcome ? '#' : $welcomeUrl;
        $data['links'] = [
            ['label' => 'Services', 'path' => $servicesTarget, 'target' => '#services'],
            ['label' => 'About Us', 'path' => $aboutTarget, 'target' => '#about'],
            ['label' => 'Clinic Hours', 'path' => $scheduleTarget, 'target' => '#schedule'],
            ['label' => 'Contact', 'path' => $contactTarget, 'target' => '#contact'],
        ];
        $data['actions']['signin']['path'] = Router::url('/signin');
        $data['actions']['booking']['path'] = $scheduleTarget;

        return $data;
    }
}
