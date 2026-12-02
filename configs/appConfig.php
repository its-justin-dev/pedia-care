<?php
declare(strict_types=1);

use PediaCare\Configs\EnvHelper;

$envHelper = EnvHelper::class;

// Splits "Monday - Friday: 8:00 AM - 5:00 PM" into ['days' => 'Monday - Friday', 'time' => '8:00 AM - 5:00 PM'].
$splitHours = static function (string $value, string $fallbackDays): array {
    $parts = explode(':', $value, 2);
    // Only split when the left side is a day label (letters, no digits), e.g. "Saturday".
    if (count($parts) === 2 && !preg_match('/\d/', $parts[0])) {
        return ['days' => trim($parts[0]), 'time' => trim($parts[1])];
    }
    return ['days' => $fallbackDays, 'time' => trim($value)];
};
$hoursWeekdays = (string) $envHelper::get('CLINIC_HOURS_WEEKDAYS');
$hoursSaturday = (string) $envHelper::get('CLINIC_HOURS_SATURDAY');
$hoursSunday   = (string) $envHelper::get('CLINIC_HOURS_SUNDAY');

return [
    'app' => [
        'name'        => $envHelper::get('APP_NAME'),
        'short_name'  => $envHelper::get('APP_SHORT_NAME'),
        'subtitle'    => $envHelper::get('APP_SUBTITLE'),
        'base_url'     => $envHelper::get('APP_BASE_URL'),
        'landing_page' => $envHelper::get('APP_LANDING_PAGE'),
        'version'      => $envHelper::get('APP_VERSION'),
        'env'         => $envHelper::get('APP_ENV'),
        'debug'       => (bool) $envHelper::get('APP_DEBUG'),
        'timezone'    => $envHelper::get('APP_TIMEZONE'),
        'currency'    => [
            'symbol' => $envHelper::get('CURRENCY_SYMBOL'),
            'code'   => $envHelper::get('CURRENCY_CODE'),
        ],
    ],
    'clinic' => [
        'name'            => $envHelper::get('CLINIC_NAME'),
        'tagline'         => $envHelper::get('CLINIC_TAGLINE'),
        'address'         => $envHelper::get('CLINIC_ADDRESS'),
        'phone'           => $envHelper::get('CLINIC_PHONE'),
        'mobile'          => $envHelper::get('CLINIC_MOBILE'),
        'email'           => $envHelper::get('CLINIC_EMAIL'),
        'operating_hours' => [
            'weekdays' => $hoursWeekdays,
            'saturday' => $hoursSaturday,
            'sunday'   => $hoursSunday,
        ],
        // Same hours, pre-split into day label + time for display.
        'operating_hours_parsed' => [
            'weekdays' => $splitHours($hoursWeekdays, 'Monday - Friday'),
            'saturday' => $splitHours($hoursSaturday, 'Saturday'),
            'sunday'   => $splitHours($hoursSunday, 'Sunday'),
        ],
    ],
    'session' => [
        'timeout'        => (int) $envHelper::get('SESSION_LIFETIME'),
        'cookie_name'    => $envHelper::get('SESSION_COOKIE_NAME'),
        'cookie_secure'  => (bool) $envHelper::get('SESSION_SECURE'),
        'cookie_httponly'=> (bool) $envHelper::get('SESSION_HTTPONLY'),
    ],
    'pagination' => [
        'per_page' => (int) $envHelper::get('PAGINATION_PER_PAGE'),
    ],
    'roles' => [
        'admin'        => 'Administrator',
        'receptionist' => 'Receptionist',
        'doctor'       => 'Pediatrician',
        'patient'      => 'Patient',
    ],
    'paths' => [
        'uploads' => $envHelper::get('UPLOAD_PATH'),
        'storage' => $envHelper::get('STORAGE_PATH'),
    ],
];
