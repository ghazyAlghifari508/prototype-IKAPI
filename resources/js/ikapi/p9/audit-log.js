// audit-log - Portal Administrator
// Server-rendered page: the rows, filters and pagination links come from AuditLogPageController.
// This module only wires the shared shell (topbar notification panel, off-canvas sidebar) and
// submits the GET filter form when a select or a date input changes.
import { onReady } from '../shared.js';

onReady(function () {
    if (!document.querySelector('#audit-rows')) return;

    (function () {
        'use strict';

        var $ = function (id) { return document.getElementById(id); };

        /* ---------- filter form (server-side GET) ---------- */
        var form = $('audit-filter');
        if (form) {
            form.querySelectorAll('select, input[type="date"]').forEach(function (field) {
                field.addEventListener('change', function () {
                    if (typeof form.requestSubmit === 'function') form.requestSubmit();
                    else form.submit();
                });
            });
        }

        /* ---------- notification panel ---------- */
        var notifBtn = $('btn-notif');
        var notifPanel = $('notif-panel');

        function closeNotif() {
            if (!notifBtn || !notifPanel) return;
            notifPanel.classList.add('hidden');
            notifBtn.setAttribute('aria-expanded', 'false');
        }

        if (notifBtn && notifPanel) {
            notifBtn.addEventListener('click', function () {
                var open = notifPanel.classList.contains('hidden');
                notifPanel.classList.toggle('hidden', !open);
                notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            document.addEventListener('click', function (e) {
                if (!notifPanel.contains(e.target) && !notifBtn.contains(e.target)) closeNotif();
            });
        }

        /* ---------- off-canvas sidebar ---------- */
        var sidebar = $('publisher-sidebar');
        var scrim = $('sidebar-scrim');
        var toggle = $('sidebar-toggle');

        function openSidebar() {
            if (!sidebar || !toggle) return;
            sidebar.classList.add('is-open');
            if (scrim) scrim.classList.remove('hidden');
            toggle.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            var first = sidebar.querySelector('a');
            if (first) first.focus();
        }

        function closeSidebar() {
            if (!sidebar || !toggle || !sidebar.classList.contains('is-open')) return;
            sidebar.classList.remove('is-open');
            if (scrim) scrim.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            toggle.focus();
        }

        if (sidebar && toggle) {
            toggle.addEventListener('click', function () {
                if (sidebar.classList.contains('is-open')) closeSidebar();
                else openSidebar();
            });
            if (scrim) scrim.addEventListener('click', closeSidebar);
            sidebar.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', closeSidebar); });
        }

        /* ---------- keyboard ---------- */
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            closeNotif();
            closeSidebar();
        });
    })();
});
