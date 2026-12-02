
import { initQueueHeader } from './header.js';
import { initQueueTable } from './table.js';

export function initQueueFeature() {
    initQueueHeader();
    initQueueTable();
}

if (typeof window !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQueueFeature);
    } else {
        initQueueFeature();
    }
}
