'use strict';

function formatCountdown(seconds) {
    const minutes = Math.floor(seconds / 60);
    const remainder = seconds % 60;
    return `${String(minutes).padStart(2, '0')}:${String(remainder).padStart(2, '0')}`;
}

document.querySelectorAll('[data-countdown]').forEach((element) => {
    const expiresAt = Number(element.dataset.countdown);
    const update = () => {
        const remaining = Math.max(0, expiresAt - Math.floor(Date.now() / 1000));
        element.textContent = formatCountdown(remaining);
    };
    update();
    window.setInterval(update, 1000);
});

document.querySelectorAll('[data-resend-at]').forEach((button) => {
    const resendAt = Number(button.dataset.resendAt);
    const label = button.parentElement.querySelector('[data-resend-countdown]');
    const originalText = button.textContent;
    const update = () => {
        const remaining = Math.max(0, resendAt - Math.floor(Date.now() / 1000));
        button.disabled = remaining > 0;
        button.textContent = remaining > 0 ? `${originalText} (${formatCountdown(remaining)})` : originalText;
        if (label) {
            label.textContent = remaining > 0 ? 'Available when the timer ends.' : '';
        }
    };
    update();
    window.setInterval(update, 1000);
});

document.querySelectorAll('[data-loading-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = button.dataset.loadingLabel || 'Please wait...';
            button.setAttribute('aria-busy', 'true');
        }
    });
});
