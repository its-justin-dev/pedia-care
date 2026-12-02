const http = require('http');
const { WebSocket, WebSocketServer } = require('ws');

const host = process.env.QUEUE_WS_BIND_HOST || '127.0.0.1';
const port = Number(process.env.QUEUE_WS_PORT || 8787);
const allowedOrigins = new Set(
    (process.env.QUEUE_WS_ALLOWED_ORIGINS || 'localhost,127.0.0.1,::1')
        .split(',')
        .map((origin) => origin.trim().toLowerCase())
        .filter(Boolean)
);

const server = http.createServer((request, response) => {
    if (request.method === 'GET' && request.url === '/health') {
        response.writeHead(200, { 'Content-Type': 'application/json' });
        response.end(JSON.stringify({ running: true, clients: sockets.clients.size }));
        return;
    }

    if (request.method !== 'POST' || request.url !== '/publish') {
        response.writeHead(404);
        response.end();
        return;
    }

    const address = request.socket.remoteAddress || '';
    const isLoopback = address === '127.0.0.1'
        || address === '::1'
        || address === '::ffff:127.0.0.1';
    if (!isLoopback) {
        response.writeHead(403);
        response.end();
        return;
    }

    let body = '';
    request.on('data', (chunk) => {
        body += chunk;
        if (body.length > 1024) request.destroy();
    });
    request.on('end', () => {
        let message;
        try {
            message = JSON.parse(body);
        } catch {
            response.writeHead(400);
            response.end();
            return;
        }

        if (message.type !== 'queue-updated') {
            response.writeHead(400);
            response.end();
            return;
        }

        const event = JSON.stringify({ type: 'queue-updated' });
        for (const client of sockets.clients) {
            if (client.readyState === WebSocket.OPEN) client.send(event);
        }

        response.writeHead(202, { 'Content-Type': 'application/json' });
        response.end('{"accepted":true}');
    });
});

const sockets = new WebSocketServer({ noServer: true });
server.on('upgrade', (request, socket, head) => {
    let originHost = '';
    try {
        originHost = new URL(request.headers.origin || '').hostname.toLowerCase();
    } catch {
        socket.destroy();
        return;
    }

    if (request.url !== '/queue' || !allowedOrigins.has(originHost)) {
        socket.write('HTTP/1.1 403 Forbidden\r\nConnection: close\r\n\r\n');
        socket.destroy();
        return;
    }

    sockets.handleUpgrade(request, socket, head, (client) => {
        sockets.emit('connection', client, request);
    });
});

server.listen(port, host, () => {
    console.log(`Queue WebSocket server listening on ws://${host}:${port}/queue`);
});

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => server.close(() => process.exit(0)));
}
