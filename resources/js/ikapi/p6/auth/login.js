// masuk_login_desktop
// Buyer/publisher login presentation only. Credential verification and session
// creation happen on the server (POST /masuk); this module never decides whether
// a login succeeded. Role tabs only change copy and links, never identity.
import { onReady } from '../../shared.js';

onReady(function () {
    if (!document.querySelector('#auth-form')) return;

    (function () {
        'use strict';

        var $ = function (id) { return document.getElementById(id); };
        var role = 'buyer';

        var ROLE_COPY = {
            buyer: {
                heading: 'Selamat Datang Kembali',
                description: 'Masuk untuk melanjutkan membaca koleksi bukumu.',
                cta: 'Masuk ke Akun',
                switchText: 'Belum memiliki akun IKAPI Store?',
                switchLabel: 'Daftar Sekarang',
                register: '/daftar?role=buyer'
            },
            publisher: {
                heading: 'Masuk ke Portal Penerbit',
                description: 'Kelola buku dan pantau aktivitas penjualan.',
                cta: 'Masuk Portal Penerbit',
                switchText: 'Belum punya akun penerbit?',
                switchLabel: 'Daftar sebagai Penerbit',
                register: '/daftar?role=publisher'
            }
        };

        function showBanner(title) {
            $('error-title').textContent = title;
            $('validation-banner').classList.remove('hidden');
            $('validation-banner').classList.add('flex');
        }

        function hideBanner() {
            $('validation-banner').classList.add('hidden');
            $('validation-banner').classList.remove('flex');
        }

        function paintTab(btn, active) {
            btn.className = 'role-tab focus-ring flex-1 rounded-lg px-3 py-2 text-[13px] ' +
                (active ? 'bg-white font-bold text-primary shadow-sm' : 'font-semibold text-ink-muted hover:text-ink-body');
        }

        function setRole(next) {
            role = (next === 'publisher') ? 'publisher' : 'buyer';
            var copy = ROLE_COPY[role];

            $('auth-heading').textContent = copy.heading;
            $('auth-description').textContent = copy.description;
            $('submit-label').textContent = copy.cta;
            $('switch-text').textContent = copy.switchText;
            $('switch-link').textContent = copy.switchLabel;
            $('switch-link').setAttribute('href', copy.register);
            $('forgot-link').setAttribute('href', '/lupa-kata-sandi?role=' + role);

            $('tab-buyer').setAttribute('aria-selected', role === 'buyer' ? 'true' : 'false');
            $('tab-publisher').setAttribute('aria-selected', role === 'publisher' ? 'true' : 'false');
            paintTab($('tab-buyer'), role === 'buyer');
            paintTab($('tab-publisher'), role === 'publisher');

            /* Google OAuth is only offered where it is supported (buyer). */
            $('google-block').classList.toggle('hidden', role !== 'buyer');

            hideBanner();
            $('email-error-msg').classList.add('hidden');
            $('password-error-msg').classList.add('hidden');

            var url = new URL(window.location.href);
            url.searchParams.set('role', role);
            window.history.replaceState({}, '', url);
        }

        /* Prototype markup calls this from an inline handler; ES modules are scoped. */
        window.hideBanner = hideBanner;

        $('tab-buyer').addEventListener('click', function () { setRole('buyer'); });
        $('tab-publisher').addEventListener('click', function () { setRole('publisher'); });

        $('toggle-pw-btn').addEventListener('click', function () {
            var input = $('password-field');
            var icon = $('pw-visibility-icon');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.textContent = show ? 'visibility_off' : 'visibility';
            this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        $('google-btn').addEventListener('click', function () {
            showBanner('Google OAuth belum tersedia pada prototype ini.');
        });

        var params = new URLSearchParams(window.location.search);
        setRole(params.get('role') === 'publisher' ? 'publisher' : 'buyer');
    })();
});