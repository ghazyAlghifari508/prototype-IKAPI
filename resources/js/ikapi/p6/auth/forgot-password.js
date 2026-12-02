// lupa_kata_sandi_desktop
// Forgot-password form. The form is real (POST /lupa-kata-sandi): the server checks that the email is registered,
// mails the reset link and answers with a redirect + flash alert. This module only adds the same checks the server
// makes, and a busy state so the button cannot be pressed twice.
import { onReady } from '../../shared.js';

onReady(function () {
    const form = document.querySelector('#reset-password-form');
    if (!form) return;

    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const input = document.getElementById('recovery-email');
    const error = document.getElementById('recovery-email-error');
    const button = document.getElementById('submit-btn');
    const label = document.getElementById('submit-btn-text');
    const icon = document.getElementById('submit-btn-icon');
    const originalLabel = label.textContent;
    let busy = false;

    function showError(message) {
        error.textContent = message;
        error.classList.toggle('hidden', !message);
        input.classList.toggle('border-red-300', !!message);
        input.classList.toggle('border-border-subtle', !message);
    }

    function setBusy(on) {
        busy = on;
        button.disabled = on;
        button.setAttribute('aria-busy', on ? 'true' : 'false');
        label.textContent = on ? 'Mengirim Tautan...' : originalLabel;
        icon.textContent = on ? 'progress_activity' : 'arrow_forward';
        icon.classList.toggle('animate-spin', on);
    }

    input.addEventListener('input', function () { showError(''); });
    window.addEventListener('pageshow', function () { if (busy) setBusy(false); });

    form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); return; }

        const email = input.value.trim();

        if (email === '') {
            e.preventDefault();
            showError('Alamat email wajib diisi.');
            input.focus();
            return;
        }

        if (!EMAIL_RE.test(email)) {
            e.preventDefault();
            showError('Format alamat email tidak valid.');
            input.focus();
            if (window.IkapiFlash) window.IkapiFlash.show('Masukkan alamat email yang valid.', 'error');
            return;
        }

        setBusy(true); // native submit continues; the server checks the account and redirects with an alert
    });
});
