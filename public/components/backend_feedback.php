<?php
declare(strict_types=1);

$backendToastMessages = (static function ($errors, $successes, $warnings): array {
    $notifications = [];
    $seen = [];
    foreach ([
        'error' => $errors,
        'success' => $successes,
        'warning' => $warnings,
    ] as $type => $messages) {
        $messages = is_array($messages) ? $messages : [$messages];
        foreach ($messages as $message) {
            if (!is_scalar($message)) {
                continue;
            }
            $message = trim((string) $message);
            $key = $type . "\0" . $message;
            if ($message !== '' && !isset($seen[$key])) {
                $seen[$key] = true;
                $notifications[] = ['type' => $type, 'message' => $message];
            }
        }
    }
    return $notifications;
})($backendToastErrors ?? [], $backendToastSuccesses ?? [], $backendToastWarnings ?? []);

unset($backendToastErrors, $backendToastSuccesses, $backendToastWarnings);
?>
<?php if ($backendToastMessages !== []): ?>
<script>
    (function (notifications) {
        if (window.PCBackendFeedback && typeof window.PCBackendFeedback.notify === 'function') {
            notifications.forEach(function (notification) {
                window.PCBackendFeedback.notify(notification.type, notification.message);
            });
            return;
        }

        window.PCBackendFeedbackQueue = window.PCBackendFeedbackQueue || [];
        notifications.forEach(function (notification) {
            window.PCBackendFeedbackQueue.push(notification);
        });
    })(<?= json_encode($backendToastMessages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>);
</script>
<?php endif; ?>
<?php unset($backendToastMessages); ?>
