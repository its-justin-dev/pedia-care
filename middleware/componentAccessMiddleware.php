<?php
declare(strict_types=1);

namespace PediaCare\Middleware;

class ComponentAccessMiddleware
{
    public static function handle(string $pageDirectory): void
    {
        $scriptFilename = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $targetDirectory = str_replace('\\', '/', realpath($pageDirectory) ?: $pageDirectory);

        $scriptBasename = basename($scriptFilename);

        $scriptDirectory = dirname($scriptFilename);
        if (strcasecmp($scriptDirectory, $targetDirectory) === 0) {
            if (strcasecmp($scriptBasename, 'index.php') !== 0) {
                $requestUri = $_SERVER['REQUEST_URI'] ?? '';
                $uriParts = explode('?', $requestUri, 2);
                $currentPath = $uriParts[0];

                $directoryUri = rtrim(dirname($currentPath), '/') . '/index.php';

                if (!empty($uriParts[1])) {
                    $directoryUri .= '?' . $uriParts[1];
                }

                header('Location: ' . $directoryUri, true, 302);
                exit;
            }
        }
    }
}
