
export function initQueueBoardScreen() {
    const snapshotUrl = document.querySelector('meta[name="queue-board-snapshot-url"]')?.content;
    const socketPort = document.querySelector('meta[name="queue-board-websocket-port"]')?.content;
    if (!snapshotUrl || !socketPort) return;

    let refreshing = false;
    let reconnectDelay = 500;
    let reconnectTimer = null;

    async function refreshQueueBoard() {
        if (refreshing || document.visibilityState === 'hidden') return;
        refreshing = true;

        try {
            const response = await fetch(`${snapshotUrl}?_=${Date.now()}`, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            if (!response.ok) return;

            const snapshot = await response.json();
            if (!snapshot.success || typeof snapshot.queue_board !== 'string') return;

            const current = document.querySelector('.pat-queue-board');
            const updated = new DOMParser()
                .parseFromString(snapshot.queue_board, 'text/html')
                .body.firstElementChild;
            if (!current || !updated || current.outerHTML === updated.outerHTML) return;

            const scrollRegion = current.querySelector('.pat-queue-table-scroll');
            const scrollLeft = scrollRegion?.scrollLeft ?? 0;
            current.replaceWith(updated);
            const updatedScrollRegion = updated.querySelector('.pat-queue-table-scroll');
            if (updatedScrollRegion) updatedScrollRegion.scrollLeft = scrollLeft;
        } catch (error) {
            console.error('Clinic queue board refresh failed:', error);
        } finally {
            refreshing = false;
        }
    }

    function connectQueueSocket() {
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const socket = new WebSocket(`${protocol}//${window.location.hostname}:${socketPort}/queue`);

        socket.addEventListener('open', () => {
            reconnectDelay = 500;
            refreshQueueBoard();
        });
        socket.addEventListener('message', (event) => {
            try {
                if (JSON.parse(event.data).type === 'queue-updated') refreshQueueBoard();
            } catch (error) {
                console.error('Invalid clinic queue update received:', error);
            }
        });
        socket.addEventListener('close', () => {
            window.clearTimeout(reconnectTimer);
            reconnectTimer = window.setTimeout(connectQueueSocket, reconnectDelay);
            reconnectDelay = Math.min(reconnectDelay * 2, 10000);
        });
        socket.addEventListener('error', () => socket.close());
    }

    refreshQueueBoard();
    connectQueueSocket();
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refreshQueueBoard();
    });
}

if (typeof window !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQueueBoardScreen);
    } else {
        initQueueBoardScreen();
    }
}
