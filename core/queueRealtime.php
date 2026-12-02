<?php
declare(strict_types=1);

namespace PediaCare\Core;

use PediaCare\Configs\EnvHelper;

final class QueueRealtime
{
    public static function publishQueueChanged(): void
    {
        $port = (int) EnvHelper::get('QUEUE_WS_PORT');
        if ($port < 1 || $port > 65535) {
            return;
        }

        $socket = @stream_socket_client(
            "tcp://127.0.0.1:{$port}",
            $errorCode,
            $errorMessage,
            0.1,
            STREAM_CLIENT_CONNECT
        );
        if (!is_resource($socket)) {
            return;
        }

        stream_set_timeout($socket, 0, 100000);
        $body = json_encode(['type' => 'queue-updated']);
        $request = "POST /publish HTTP/1.1\r\n"
            . "Host: 127.0.0.1:{$port}\r\n"
            . "Content-Type: application/json\r\n"
            . 'Content-Length: ' . strlen((string) $body) . "\r\n"
            . "Connection: close\r\n\r\n"
            . $body;
        fwrite($socket, $request);
        fclose($socket);
    }
}