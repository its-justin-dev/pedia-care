
export function initWelcomeSchedule() {

    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const currentDayName = dayNames[new Date().getDay()];

    document.querySelectorAll('.sq-sched-card').forEach((card) => {
        const cardDay = card.querySelector('.sq-sched-day')?.textContent?.trim();
        if (cardDay && cardDay.includes(currentDayName)) {
            card.classList.add('today-active');
        }
    });
}
