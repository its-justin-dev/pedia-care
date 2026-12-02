
export function initRegisterStepper() {
    const form = document.getElementById('patientRegisterForm');
    const phases = [...document.querySelectorAll('.reg-phase-step')];
    const items = [...document.querySelectorAll('.reg-stepper-item')];
    const lines = [...document.querySelectorAll('.reg-stepper-line')];
    const previousButton = document.getElementById('regPrevBtn');
    const nextButton = document.getElementById('regNextBtn');
    const submitButton = document.getElementById('regSubmitBtn');
    const signInLink = document.getElementById('regSignInLink');
    if (!form || phases.length !== 4 || !nextButton || !submitButton) return;

    let activeStep = 1;

    const showStep = (step) => {
        activeStep = Math.max(1, Math.min(phases.length, Number(step) || 1));
        phases.forEach((phase, index) => phase.classList.toggle('active', index + 1 === activeStep));
        items.forEach((item, index) => {
            item.classList.toggle('active', index + 1 === activeStep);
            item.classList.toggle('completed', index + 1 < activeStep);
        });
        lines.forEach((line, index) => line.classList.toggle('completed', index + 1 < activeStep));

        if (previousButton) previousButton.style.display = activeStep > 1 ? 'inline-flex' : 'none';
        if (signInLink) signInLink.style.display = activeStep === 1 ? 'inline-flex' : 'none';
        nextButton.style.display = activeStep < phases.length ? 'inline-flex' : 'none';
        submitButton.style.display = activeStep === phases.length ? 'inline-flex' : 'none';

        if (activeStep === phases.length) window.PCRegisterUpdateReview?.();
        phases[activeStep - 1].scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    window.goToStep = (step) => {
        const targetStep = Number(step);
        if (targetStep <= activeStep) showStep(targetStep);
    };

    nextButton.addEventListener('click', () => {
        if (window.PCRegisterValidateStep?.(activeStep)) showStep(activeStep + 1);
    });

    previousButton?.addEventListener('click', () => showStep(activeStep - 1));
    items.forEach((item, index) => {
        item.addEventListener('click', () => {
            if (index + 1 < activeStep) showStep(index + 1);
        });
    });

    showStep(1);
}
