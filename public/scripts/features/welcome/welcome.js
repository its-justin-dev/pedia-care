
import { initWelcomeHero } from './hero.js';
import { initWelcomeServices } from './services.js';
import { initWelcomeAbout } from './about.js';
import { initWelcomeSchedule } from './schedule.js';
import { initWelcomeContact } from './contact.js';

document.addEventListener('DOMContentLoaded', () => {
    initWelcomeHero();
    initWelcomeServices();
    initWelcomeAbout();
    initWelcomeSchedule();
    initWelcomeContact();

    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const revealOnScroll = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    const animatedElements = document.querySelectorAll('.sq-service-card, .sq-sched-card, .sq-contact-card, .hero-card-widget, .about-card');
    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(14px)';
        el.style.transition = 'opacity 0.35s ease-out, transform 0.35s ease-out';
        revealOnScroll.observe(el);
    });
});
