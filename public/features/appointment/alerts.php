<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/bootstrap.php';

use PediaCare\Middleware\ComponentAccessMiddleware;

ComponentAccessMiddleware::handle(__DIR__);

$role = $role ?? 'staff';

if ($role === 'patient') {
    $backendToastErrors = empty($error) ? [] : [$error];
    $backendToastSuccesses = empty($success) ? [] : [$success];
    $backendToastWarnings = [];
} elseif ($role === 'pediatrician') {
    $backendToastErrors = ($loadError ?? '') !== '' ? [$loadError] : [];
    $backendToastWarnings = ($loadError ?? '') === '' && ($doctorId ?? 0) <= 0
        ? ['Your account does not have a doctor profile linked. The appointment worklist is unavailable until your profile is linked.']
        : [];
    $backendToastSuccesses = [];
} else {
    $backendToastErrors = ($loadError ?? '') !== '' ? [$loadError] : [];
    $backendToastSuccesses = ($walkInSuccess ?? '') !== '' ? [$walkInSuccess] : [];
    $backendToastWarnings = [];
}

require dirname(__DIR__, 2) . '/components/backend_feedback.php';
