// Set a new password from the emailed reset link (POST /atur-ulang-kata-sandi). The server validates and decides;
// this module mirrors the rules for instant feedback, toggles visibility and shows a busy state.
import { onReady } from '../../shared.js';

onReady(function () {
    const form = document.querySelector('#new-password-form');
    if (!form) return;

    const $ = (id) => document.getElementById(id);
    const password = $('new-password');
    const confirmation = $('new-password-confirmation');
    const passwordError = $('new-password-error');
    const confirmationError = $('new-password-confirmation-error');
    const button = $('new-password-submit');
    let busy = false;

    function show(el, input, message) {
        el.textContent = message;
        el.classList.toggle('hidden', !message);
        input.classList.toggle('border-red-300', !!message);
        input.classList.toggle('border-border-subtle', !message);
    }

    function passwordProblem(value) {
        if (value === '') return 'Kata sandi baru wajib diisi.';
        if (value.length < 8) return 'Kata sandi minimal 8 karakter.';
        if (!/[A-Za-z]/.test(value)) return 'Kata sandi harus mengandung huruf.';
        if (!/[0-9]/.test(value)) return 'Kata sandi harus mengandung angka.';
        return '';
    }

    function setBusy(on) {
        busy = on;
        button.disabled = on;
        button.setAttribute('aria-busy', on ? 'true' : 'false');
        button.querySelector('[data-submit-label]').textContent = on ? 'Menyimpan...' : 'Simpan Kata Sandi Baru';
        const icon = button.querySelector('[data-submit-icon]');
        icon.textContent = on ? 'progress_activity' : 'check';
        icon.classList.toggle('animate-spin', on);
    }

    document.querySelectorAll('[data-toggle-password]').forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            const target = $(toggle.getAttribute('data-toggle-password'));
            const reveal = target.type === 'password';
            target.type = reveal ? 'text' : 'password';
            toggle.querySelector('.material-symbols-outlined').textContent = reveal ? 'visibility_off' : 'visibility';
            toggle.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    password.addEventListener('input', function () { show(passwordError, password, ''); });
    confirmation.addEventListener('input', function () { show(confirmationError, confirmation, ''); });
    window.addEventListener('pageshow', function () { if (busy) setBusy(false); });

    form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); return; }

        const problem = passwordProblem(password.value);
        const mismatch = !problem && password.value !== confirmation.value;

        show(passwordError, password, problem);
        show(confirmationError, confirmation, mismatch ? 'Konfirmasi kata sandi tidak sama.' : '');

        if (problem || mismatch) {
            e.preventDefault();
            (problem ? password : confirmation).focus();
            if (window.IkapiFlash) window.IkapiFlash.show('Kata sandi belum disimpan. Periksa kolom yang ditandai.', 'error');
            return;
        }

        setBusy(true); // native submit continues; the server validates and redirects
    });
});
