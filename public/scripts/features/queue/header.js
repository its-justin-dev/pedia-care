
export function initQueueHeader() {

    const queueLink = document.querySelector('a[href="#patCurrentQueueCard"]');
    if (queueLink) {
        queueLink.addEventListener('click', (e) => {
            const target = document.getElementById('patCurrentQueueCard');
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
}

if (typeof window !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQueueHeader);
    } else {
        initQueueHeader();
    }
}
