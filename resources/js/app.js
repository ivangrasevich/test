import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-loading-form]');

    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            const buttons = form.querySelectorAll('button[type="submit"]');

            buttons.forEach((btn) => {
                if (!btn.dataset.originalText) {
                    btn.dataset.originalText = btn.innerHTML;
                }

                const loadingText = btn.dataset.loadingText || 'Loading...';

                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${loadingText}`;

                btn.disabled = true;
            });
        });
    });
});
