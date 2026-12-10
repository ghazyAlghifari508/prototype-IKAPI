// masuk_login_desktop
// Buyer/publisher login presentation only. Credential verification and session
// creation happen on the server (POST /masuk); this module never decides whether
// a login succeeded. Role tabs only change copy and links, never identity.
import { onReady } from '../../shared.js';
import { initRoleTabs, playRoleSwap } from '../../shared/role-tabs.js';

onReady(function () {
    if (!document.querySelector('#auth-form')) return;

    (function () {
        'use strict';

        var $ = function (id) { return document.getElementById(id); };
        var role = 'buyer';
        var tabs = initRoleTabs(document.querySelector('[data-role-tabs]'));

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

        /* The white highlight is the sliding indicator, so the active tab only changes colour and weight. */
        function paintTab(btn, active) {
            btn.className = 'role-tab focus-ring flex-1 rounded-lg px-3 py-2 text-[13px] ' +
                (active ? 'font-bold text-primary' : 'font-semibold text-ink-muted hover:text-ink-body');
        }

        function setRole(next, animate) {
            var previous = role;
            role = (next === 'publisher') ? 'publisher' : 'buyer';
            var copy = ROLE_COPY[role];

            /* The tab the person is on travels with the form, so the server can say "this is a buyer account". */
            $('portal-field').value = role;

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

            if (animate && previous !== role) {
                tabs.move();
                playRoleSwap([
                    $('auth-heading').parentElement,
                    $('auth-form'),
                    $('google-block'),
                    $('switch-text').parentElement
                ], role === 'publisher' ? 1 : -1);
            }
        }

        /* Prototype markup calls this from an inline handler; ES modules are scoped. */
        window.hideBanner = hideBanner;

        $('tab-buyer').addEventListener('click', function () { setRole('buyer', true); });
        $('tab-publisher').addEventListener('click', function () { setRole('publisher', true); });

        $('toggle-pw-btn').addEventListener('click', function () {
            var input = $('password-field');
            var icon = $('pw-visibility-icon');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.textContent = show ? 'visibility_off' : 'visibility';
            this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        /* ---------- submit: same checks as the server, plus a busy state ---------- */
        var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        var busy = false;

        function fieldMessage(el, input, message) {
            el.textContent = message;
            el.classList.toggle('hidden', !message);
            input.classList.toggle('border-red-300', !!message);
            input.classList.toggle('border-border-subtle', !message);
        }

        function setBusy(on) {
            busy = on;
            var btn = $('submit-btn');
            btn.disabled = on;
            btn.setAttribute('aria-busy', on ? 'true' : 'false');
            $('submit-label').textContent = on ? 'Memeriksa...' : ROLE_COPY[role].cta;
            $('submit-icon').textContent = on ? 'progress_activity' : 'arrow_forward';
            $('submit-icon').classList.toggle('animate-spin', on);
        }

        $('email-field').addEventListener('input', function () { fieldMessage($('email-error-msg'), $('email-field'), ''); });
        $('password-field').addEventListener('input', function () { fieldMessage($('password-error-msg'), $('password-field'), ''); });
        window.addEventListener('pageshow', function () { if (busy) setBusy(false); });

        $('auth-form').addEventListener('submit', function (e) {
            if (busy) { e.preventDefault(); return; }

            var email = $('email-field').value.trim();
            var password = $('password-field').value;
            var emailMessage = email === '' ? 'Alamat email wajib diisi.' : (!EMAIL_RE.test(email) ? 'Format alamat email tidak valid.' : '');
            var passwordMessage = password === '' ? 'Kata sandi wajib diisi.' : '';

            fieldMessage($('email-error-msg'), $('email-field'), emailMessage);
            fieldMessage($('password-error-msg'), $('password-field'), passwordMessage);

            if (emailMessage || passwordMessage) {
                e.preventDefault();
                showBanner(emailMessage || passwordMessage);
                (emailMessage ? $('email-field') : $('password-field')).focus();
                return;
            }

            hideBanner();
            setBusy(true); /* native submit continues; the server checks the credentials and redirects */
        });

        var params = new URLSearchParams(window.location.search);
        var fromOld = $('portal-field').value === 'publisher';
        setRole(params.get('role') === 'publisher' || (!params.get('role') && fromOld) ? 'publisher' : 'buyer');
    })();
});