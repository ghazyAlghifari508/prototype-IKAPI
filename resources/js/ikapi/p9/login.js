// login - Portal Administrator
// Presentation only. Credentials are verified by the shared POST /masuk endpoint
// with the administrator portal context; this module never authenticates anyone.
// It shows the same messages the server would, so a blank or malformed form is explained without a round trip.
import { onReady } from '../shared.js';

onReady(function () {
    if (!document.querySelector('#admin-login-form')) return;

    (function () {
        'use strict';

        var $ = function (id) { return document.getElementById(id); };
        var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        var busy = false;

        function showFeedback(message) {
            $('feedback-text').textContent = message;
            $('feedback').classList.remove('hidden');
            $('feedback').classList.add('flex');
        }

        function hideFeedback() {
            $('feedback').classList.add('hidden');
            $('feedback').classList.remove('flex');
        }

        function fieldMessage(el, message) {
            el.textContent = message;
            el.classList.toggle('hidden', !message);
        }

        function setBusy(on) {
            busy = on;
            var btn = $('submit-btn');
            btn.disabled = on;
            btn.setAttribute('aria-busy', on ? 'true' : 'false');
            $('submit-label').textContent = on ? 'Memeriksa...' : 'Masuk ke Dashboard';
            $('submit-icon').textContent = on ? 'progress_activity' : 'arrow_forward';
            $('submit-icon').classList.toggle('animate-spin', on);
        }

        $('toggle-password').addEventListener('click', function () {
            var input = $('admin-password');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            $('toggle-icon').textContent = show ? 'visibility_off' : 'visibility';
            this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        $('feedback-close').addEventListener('click', hideFeedback);

        ['admin-email', 'admin-password'].forEach(function (id) {
            $(id).addEventListener('input', function () {
                fieldMessage($('email-error'), '');
                fieldMessage($('password-error'), '');
            });
        });

        window.addEventListener('pageshow', function () { if (busy) setBusy(false); });

        $('admin-login-form').addEventListener('submit', function (e) {
            if (busy) { e.preventDefault(); return; }

            var email = $('admin-email').value.trim();
            var password = $('admin-password').value;
            var emailMessage = email === '' ? 'Alamat email wajib diisi.' : (!EMAIL_RE.test(email) ? 'Format alamat email tidak valid.' : '');
            var passwordMessage = password === '' ? 'Kata sandi wajib diisi.' : '';

            fieldMessage($('email-error'), emailMessage);
            fieldMessage($('password-error'), passwordMessage);

            if (emailMessage || passwordMessage) {
                e.preventDefault();
                showFeedback(emailMessage || passwordMessage);
                (emailMessage ? $('admin-email') : $('admin-password')).focus();
                return;
            }

            hideFeedback();
            setBusy(true); // native submit continues; the server checks the credentials and redirects
        });
    })();
});
