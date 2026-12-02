
export function initQueueTable() {
    const snapshotUrl = document.querySelector('meta[name="patient-queue-snapshot-url"]')?.content;
    const socketPort = document.querySelector('meta[name="patient-queue-websocket-port"]')?.content;
    if (!snapshotUrl || !socketPort) return;

    let refreshing = false;
    let reconnectDelay = 500;
    let reconnectTimer = null;

    async function refreshQueue() {
        if (refreshing || document.visibilityState === 'hidden') return;
        refreshing = true;

        try {
            const response = await fetch(`${snapshotUrl}?_=${Date.now()}`, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin'
            });
            if (!response.ok) return;

            const snapshot = await response.json();
            if (!snapshot.success) return;

            const parser = new DOMParser();
            const fragments = new Map([
                ['.pat-queue-board', snapshot.queue_board]
            ]);

            for (const [selector, html] of fragments) {
                const current = document.querySelector(selector);
                const updated = parser.parseFromString(html, 'text/html').body.firstElementChild;
                if (!current || !updated || current.outerHTML === updated.outerHTML) continue;

                const scrollRegion = current.querySelector('.pat-queue-table-scroll');
                const scrollLeft = scrollRegion?.scrollLeft ?? 0;
                current.replaceWith(updated);
                const updatedScrollRegion = updated.querySelector('.pat-queue-table-scroll');
                if (updatedScrollRegion) updatedScrollRegion.scrollLeft = scrollLeft;
            }
        } catch (error) {
            console.error('Patient queue refresh failed:', error);
        } finally {
            refreshing = false;
        }
    }

    function connectQueueSocket() {
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const socket = new WebSocket(`${protocol}//${window.location.hostname}:${socketPort}/queue`);

        socket.addEventListener('open', () => {
            reconnectDelay = 500;
            refreshQueue();
        });
        socket.addEventListener('message', (event) => {
            try {
                if (JSON.parse(event.data).type === 'queue-updated') refreshQueue();
            } catch (error) {
                console.error('Invalid patient queue update received:', error);
            }
        });
        socket.addEventListener('close', () => {
            window.clearTimeout(reconnectTimer);
            reconnectTimer = window.setTimeout(connectQueueSocket, reconnectDelay);
            reconnectDelay = Math.min(reconnectDelay * 2, 10000);
        });
        socket.addEventListener('error', () => socket.close());
    }

    refreshQueue();
    connectQueueSocket();
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refreshQueue();
    });
}

if (typeof window !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQueueTable);
    } else {
        initQueueTable();
    }
}
