
import { initQueueBoardScreen } from './screen.js';

export function initQueueBoardFeature() {
    initQueueBoardScreen();
}

if (typeof window !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQueueBoardFeature);
    } else {
        initQueueBoardFeature();
    }
}
