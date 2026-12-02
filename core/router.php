<?php
declare(strict_types=1);

namespace PediaCare\Core;

final class Router
{
    private static array $routes = [
        '/'                               => '/public/pages/welcome.php',
        '/welcome'                        => '/public/pages/welcome.php',
        '/signin'                         => '/public/pages/signin.php',
        '/login'                          => '/public/pages/signin.php',
        '/logout'                         => '/public/pages/signin.php?logout=1',
        '/register'                       => '/public/pages/register.php',

        '/patient/dashboard'              => '/public/pages/patient/dashboard.php',
        '/patient/appointments'           => '/public/pages/patient/appointment.php',
        '/patient/appointments/book'      => '/public/pages/patient/appointment.php',
        '/patient/queue'                  => '/public/pages/patient/queue.php',
        '/patient/profile'                => '/public/pages/patient/profile.php',
        '/patient/profile/security'       => '/public/pages/patient/profile.php',
        '/patient/medical_record'         => '/public/pages/patient/medical_record.php',
        '/patient/billing'                => '/public/pages/patient/billing.php',
        '/patient/my_portal'              => '/public/pages/patient/dashboard.php',
        '/patient/portal'                 => '/public/pages/patient/dashboard.php',

        '/admin/dashboard'                => '/public/pages/admin/dashboard.php',
        '/admin/user'                     => '/public/pages/admin/user/index.php',
        '/admin/users'                    => '/public/pages/admin/Users.php',
        '/admin/pediatricians'            => '/public/pages/admin/pediatricians/index.php',
        '/admin/schedule'                 => '/public/pages/admin/schedule.php',
        '/admin/schedules'                => '/public/pages/admin/schedule.php',
        '/admin/schedule.php'             => '/public/pages/admin/schedule.php',
        '/admin/appointment'              => '/public/pages/admin/appointment.php',
        '/admin/appointments'             => '/public/pages/admin/appointment.php',
        '/admin/medical_record'           => '/public/pages/admin/medical_record.php',
        '/admin/medical_records'          => '/public/pages/admin/medical_record.php',
        '/admin/billing'                  => '/public/pages/admin/billing.php',
        '/admin/profile'                  => '/public/pages/admin/profile.php',
        '/admin/patients'                 => '/public/pages/admin/patients.php',
        '/admin/transactions'             => '/public/pages/admin/transactions/index.php',
        '/admin/payments'                 => '/public/pages/admin/payments/index.php',
        '/admin/reports'                  => '/public/pages/admin/reports/index.php',
        '/admin/medicines'                => '/public/pages/admin/medicines/index.php',

        '/pediatrician/dashboard'         => '/public/pages/pediatrician/dashboard.php',
        '/pediatrician/profile'           => '/public/pages/pediatrician/profile.php',
        '/pediatrician/medical_record'    => '/public/pages/pediatrician/medical_record.php',
        '/pediatrician/billing'           => '/public/pages/pediatrician/billing.php',
        '/pediatrician/schedule'          => '/public/pages/pediatrician/schedule.php',
        '/pediatrician/schedule.php'     => '/public/pages/pediatrician/schedule.php',
        '/pediatrician/appointment'       => '/public/pages/pediatrician/appointment.php',
        '/pediatrician/patients'          => '/public/pages/pediatrician/appointment.php',
        '/pediatrician/checkups'          => '/public/pages/pediatrician/checkups/index.php',
        '/pediatrician/patient'           => '/public/pages/pediatrician/appointment.php',
        '/pediatrician/patient_history'   => '/public/pages/pediatrician/patient_history/index.php',
        '/pediatrician/history'           => '/public/pages/pediatrician/patient_history/index.php',
        '/pediatrician/transactions'      => '/public/pages/pediatrician/transactions/index.php',
        '/pediatrician/reports'           => '/public/pages/pediatrician/reports/index.php',

        '/staff/dashboard'                => '/public/pages/staff/dashboard.php',
        '/staff/appointment'              => '/public/pages/staff/appointment.php',
        '/staff/medical_record'           => '/public/pages/staff/medical_record.php',
        '/staff/billing'                  => '/public/pages/staff/billing.php',
        '/staff/profile'                  => '/public/pages/staff/profile.php',
        '/staff/schedule'                 => '/public/pages/staff/schedule.php',
        '/staff/schedule.php'            => '/public/pages/staff/schedule.php',
        '/staff/patients'                 => '/public/pages/staff/patients.php',
        '/receptionist/dashboard'         => '/public/pages/staff/dashboard.php',
        '/receptionist/appointment'       => '/public/pages/staff/appointment.php',
        '/receptionist/medical_record'    => '/public/pages/staff/medical_record.php',
        '/receptionist/billing'           => '/public/pages/staff/billing.php',
        '/receptionist/profile'           => '/public/pages/staff/profile.php',
        '/receptionist/patients'          => '/public/pages/staff/patients.php',

        '/api/get_receipt'                => '/public/api/get_receipt.php',
        '/api/get_transaction'            => '/public/api/get_transaction.php',
        '/api/billing'                    => '/public/api/billing_api.php',
        '/api/queue-board-snapshot'       => '/public/api/queue_board_snapshot.php',
        '/api/patient/queue-snapshot'     => '/public/api/patient_queue_snapshot.php',
        '/api/pediatrician/appointment/queue-status' => '/public/api/pediatrician_appointment_queue_status.php',
        '/api/pediatrician/appointment/clinical-encounter' => '/public/api/pediatrician_appointment_clinical_encounter.php',
        '/api/pediatrician/medical-records'          => '/public/api/medical_record_api.php',
        '/api/admin/users'                           => '/public/api/users_api.php',
        '/api/appointments'                        => '/public/api/appointment_api.php',
        '/api/patients'                            => '/public/api/patients_api.php',
    ];

    public static function getBasePath(): string
    {
        static $basePath = null;
        if ($basePath !== null) {
            return $basePath;
        }

        $envBase = \PediaCare\Configs\EnvHelper::get('APP_BASE_URL');
        if (is_string($envBase) && trim($envBase) !== '') {
            $trimmed = trim($envBase);
            $basePath = ($trimmed === '/' ? '' : rtrim($trimmed, '/'));
            return $basePath;
        }

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        if ($scriptName !== '') {
            $dir = str_replace('\\', '/', dirname($scriptName));
            if ($dir === '/' || $dir === '.' || $dir === '\\') {
                $basePath = '';
            } else {
                $basePath = rtrim($dir, '/');
            }
            return $basePath;
        }

        $basePath = '';
        return $basePath;
    }

    public static function dispatch(): void
    {
        $baseDir = dirname(__DIR__);
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $uriPath = parse_url($requestUri, PHP_URL_PATH) ?? '/';

        $appBase = self::getBasePath();
        $matchesAppBase = $appBase !== ''
            && strncasecmp($uriPath, $appBase, strlen($appBase)) === 0
            && (strlen($uriPath) === strlen($appBase) || $uriPath[strlen($appBase)] === '/');
        if ($matchesAppBase) {
            $uriPath = substr($uriPath, strlen($appBase));
        }

        $cleanPath = rtrim($uriPath, '/');
        if ($cleanPath === '') {
            $cleanPath = '/';
        }

        if (isset(self::$routes[$cleanPath])) {
            $target = self::$routes[$cleanPath];
            $targetParts = explode('?', $target, 2);
            $targetScript = $baseDir . $targetParts[0];

            if (!empty($targetParts[1])) {
                parse_str($targetParts[1], $extraParams);
                $_GET = array_merge($extraParams, $_GET);
            }

            if (file_exists($targetScript)) {
                require $targetScript;
                exit;
            }
        }

        $autoScript = $baseDir . '/public/pages' . $cleanPath . '/index.php';
        if (file_exists($autoScript)) {
            require $autoScript;
            exit;
        }

        $directPhp = $baseDir . '/public/pages' . $cleanPath . '.php';
        if (file_exists($directPhp)) {
            require $directPhp;
            exit;
        }

        $assetCandidate = null;
        if (is_file($baseDir . $cleanPath)) {
            $assetCandidate = $baseDir . $cleanPath;
        } elseif (is_file($baseDir . '/public' . $cleanPath)) {
            $assetCandidate = $baseDir . '/public' . $cleanPath;
        }

        if ($assetCandidate !== null) {
            $ext = strtolower(pathinfo($assetCandidate, PATHINFO_EXTENSION));
            $mimes = [
                'css'   => 'text/css; charset=UTF-8',
                'js'    => 'application/javascript; charset=UTF-8',
                'png'   => 'image/png',
                'jpg'   => 'image/jpeg',
                'jpeg'  => 'image/jpeg',
                'gif'   => 'image/gif',
                'svg'   => 'image/svg+xml',
                'webp'  => 'image/webp',
                'woff2' => 'font/woff2',
                'woff'  => 'font/woff',
                'ttf'   => 'font/ttf',
                'ico'   => 'image/x-icon',
            ];
            if (isset($mimes[$ext])) {
                header('Content-Type: ' . $mimes[$ext]);
                header('Cache-Control: public, max-age=86400');
                readfile($assetCandidate);
                exit;
            }
            if ($ext === 'php') {
                require $assetCandidate;
                exit;
            }
        }

        http_response_code(404);
        $homeUrl = self::url('/welcome');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">';
        echo '<title>404 Not Found</title>';
        // Same tokens as the app shell: dvh so the iOS URL bar cannot crop the card, safe-area padding
        // for a notch, a fluid box that fits a 320px viewport, a 44px call-to-action.
        echo '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;min-height:100dvh;margin:0;padding:calc(20px + env(safe-area-inset-top)) calc(20px + env(safe-area-inset-right)) calc(20px + env(safe-area-inset-bottom)) calc(20px + env(safe-area-inset-left));box-sizing:border-box;} .box{background:#fff;padding:clamp(24px,6vw,32px) clamp(20px,5vw,40px);border-radius:12px;border:1px solid #e2e8f0;text-align:center;box-shadow:0 10px 25px -5px rgba(0,0,0,0.05);width:100%;max-width:420px;box-sizing:border-box;} h1{margin:0 0 10px;font-size:clamp(1.35rem,5vw,2rem);line-height:1.25;color:#0284c7;} p{color:#475569;margin:0 0 20px;font-size:1rem;line-height:1.55;word-wrap:break-word;} a{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 20px;background:#0284c7;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;font-size:1rem;} a:hover{background:#0369a1;} a:focus-visible{outline:2px solid #0284c7;outline-offset:2px;}</style>';
        echo '</head><body><div class="box"><h1>404 - Page Not Found</h1><p>The requested route does not exist.</p><a href="' . htmlspecialchars($homeUrl) . '">Return to Homepage</a></div></body></html>';
        exit;
    }

    public static function url(string $path = ''): string
    {
        $base = self::getBasePath();
        $path = '/' . ltrim($path, '/');
        if ($path === '/') {
            return $base !== '' ? $base : '/';
        }
        return $base . $path;
    }

    public static function uploadedFileUrl(string $path): string
    {
        $relativePath = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($relativePath === '' || !str_starts_with($relativePath, 'uploads/')) {
            return '';
        }

        $projectRoot = dirname(__DIR__);
        $uploadsRoot = realpath($projectRoot . DIRECTORY_SEPARATOR . 'uploads');
        $filePath = realpath($projectRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if ($uploadsRoot === false || $filePath === false) {
            return '';
        }

        $uploadsPrefix = rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($filePath, $uploadsPrefix)) {
            return '';
        }

        return self::url('/' . $relativePath);
    }
}
