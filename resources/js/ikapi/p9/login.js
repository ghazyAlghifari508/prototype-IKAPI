// login - Portal Administrator
// Presentation only. Credentials are verified by the shared POST /masuk endpoint
// with the administrator portal context; this module never authenticates anyone.
import { onReady } from '../shared.js';

onReady(function () {
    if (!document.querySelector('#admin-login-form')) return;

    (function () {
        'use strict';

        var $ = function (id) { return document.getElementById(id); };

        $('toggle-password').addEventListener('click', function () {
            var input = $('admin-password');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            $('toggle-icon').textContent = show ? 'visibility_off' : 'visibility';
            this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        $('feedback-close').addEventListener('click', function () {
            $('feedback').classList.add('hidden');
            $('feedback').classList.remove('flex');
        });

        ['admin-email', 'admin-password'].forEach(function (id) {
            $(id).addEventListener('input', function () {
                $('email-error').classList.add('hidden');
                $('password-error').classList.add('hidden');
            });
        });
    })();
});