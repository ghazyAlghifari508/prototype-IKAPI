// Confirm the password of an existing account to connect it with Google. The server decides; this module only
// toggles password visibility and shows a busy state so the button cannot be pressed twice.
import { onReady } from '../../shared.js';

onReady(function () {
    const form = document.querySelector('#google-link-form');
    if (!form) return;

    const input = document.getElementById('link-password');
    const error = document.getElementById('link-password-error');
    const button = document.getElementById('google-link-submit');
    let busy = false;

    function setBusy(on) {
        busy = on;
        button.disabled = on;
        button.setAttribute('aria-busy', on ? 'true' : 'false');
        button.querySelector('[data-submit-label]').textContent = on ? 'Memeriksa...' : 'Hubungkan & Masuk';
        const icon = button.querySelector('[data-submit-icon]');
        icon.textContent = on ? 'progress_activity' : 'link';
        icon.classList.toggle('animate-spin', on);
    }

    document.querySelectorAll('[data-toggle-password]').forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            const target = document.getElementById(toggle.getAttribute('data-toggle-password'));
            const reveal = target.type === 'password';
            target.type = reveal ? 'text' : 'password';
            toggle.querySelector('.material-symbols-outlined').textContent = reveal ? 'visibility_off' : 'visibility';
            toggle.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    input.addEventListener('input', function () {
        error.classList.add('hidden');
        input.classList.remove('border-red-300');
    });
    window.addEventListener('pageshow', function () { if (busy) setBusy(false); });

    form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); return; }

        if (input.value === '') {
            e.preventDefault();
            error.textContent = 'Kata sandi wajib diisi.';
            error.classList.remove('hidden');
            input.classList.add('border-red-300');
            input.focus();
            return;
        }

        setBusy(true);
    });
});
