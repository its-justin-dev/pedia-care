
import { initProfileHeader } from './header.js';
import { initProfileHero } from './hero.js';
import { initProfileDetails } from './details.js';
import { initProfileHealth } from './health.js';
import { initProfileGuardian } from './guardian.js';
import { initProfileEditDrawer } from './edit_drawer.js';

document.addEventListener('DOMContentLoaded', () => {
    initProfileHeader();
    initProfileHero();
    initProfileDetails();
    initProfileHealth();
    initProfileGuardian();
    initProfileEditDrawer();

    if (window.location.hash === '#edit') {
        const potentialDrawers = ['patientProfileDrawer', 'pediatricianProfileDrawer', 'staffProfileDrawer', 'adminProfileDrawer'];
        for (const drawerId of potentialDrawers) {
            if (document.getElementById(drawerId) && typeof window.openDrawer === 'function') {
                window.openDrawer(drawerId);
                break;
            }
        }
    }
});
