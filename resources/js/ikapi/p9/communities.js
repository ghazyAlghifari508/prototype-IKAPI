// communities - Portal Administrator
// Ported from docs/design/prototype-copy/admin/kelola_komunitas_desktop.html (inline <script>, 428 lines).
// Server-backed: rows and mutations come from window.IKAPI_P9_DATA (admin/communities.blade.php).
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#community-rows')) return;

    (function () {
      'use strict';

      var $ = function (id) { return document.getElementById(id); };

      /* Server payload injected by admin/communities. */
      var SERVER = window.IKAPI_P9_DATA || null;
      var endpoints = (SERVER && SERVER.endpoints) || {};

      /* Local working copy of the server rows; every mutation is applied from the server response. */
      var records = ((SERVER && Array.isArray(SERVER.communities)) ? SERVER.communities : [])
        .map(function (c) { return Object.assign({}, c); });

      var ui = { query: '', status: 'all', selectedId: null, lastTrigger: null };

      function findRecord(id) {
        return records.filter(function (c) { return c.id === id; })[0] || null;
      }

      function topicCount(record) {
        return record.topicCount || 0;
      }

      function statusLabel(status) { return status === 'inactive' ? 'Nonaktif' : 'Aktif'; }

      function note(text) {
        var el = $('page-note');
        el.textContent = text || '';
        el.classList.toggle('hidden', !text);
      }

      function toast(text) {
        $('toast-text').textContent = text;
        $('toast').classList.remove('hidden');
        window.clearTimeout(toast.timer);
        toast.timer = window.setTimeout(function () { $('toast').classList.add('hidden'); }, 2600);
      }

      function filtered() {
        var list = records.slice();
        if (ui.status !== 'all') list = list.filter(function (c) { return (c.status || 'active') === ui.status; });
        var q = ui.query.trim().toLowerCase();
        if (q) {
          list = list.filter(function (c) {
            return (c.name + ' ' + c.location + ' ' + c.focusLabel).toLowerCase().indexOf(q) !== -1;
          });
        }
        return list;
      }

      function render() {
        var tbody = $('community-rows');
        var list = filtered();
        tbody.textContent = '';

        $('table-summary').textContent = list.length + ' komunitas ditampilkan';
        $('state-empty').classList.toggle('hidden', list.length > 0);

        list.forEach(function (c) {
          var tr = document.createElement('tr');
          tr.className = 'border-b border-divider transition-colors hover:bg-soft';

          var nameCell = document.createElement('td');
          nameCell.className = 'px-4 py-3';
          var wrap = document.createElement('div');
          wrap.className = 'flex items-center gap-3';
          var img = document.createElement('img');
          img.src = c.photo;
          img.alt = '';
          img.className = 'h-10 w-14 shrink-0 rounded border border-border object-cover';
          var text = document.createElement('div');
          text.className = 'min-w-0';
          var name = document.createElement('p');
          name.className = 'truncate text-[13.5px] font-semibold text-ink';
          name.textContent = c.name;
          var sub = document.createElement('p');
          sub.className = 'num mt-0.5 text-[11.5px] text-muted';
          sub.textContent = c.id;
          text.appendChild(name);
          text.appendChild(sub);
          wrap.appendChild(img);
          wrap.appendChild(text);
          nameCell.appendChild(wrap);

          var focusCell = document.createElement('td');
          focusCell.className = 'px-4 py-3 text-[13px] text-ink';
          focusCell.textContent = c.focusLabel;

          var locationCell = document.createElement('td');
          locationCell.className = 'px-4 py-3 text-[13px] text-muted';
          locationCell.textContent = c.location;

          var statusCell = document.createElement('td');
          statusCell.className = 'px-4 py-3';
          var status = document.createElement('span');
          status.className = (c.status || 'active') === 'inactive'
            ? 'text-[12px] font-semibold text-[#B42318]'
            : 'text-[12px] font-semibold text-[#0F7B4F]';
          status.textContent = statusLabel(c.status);
          statusCell.appendChild(status);

          var actionCell = document.createElement('td');
          actionCell.className = 'px-4 py-3 pr-5 text-right';
          var button = document.createElement('button');
          button.type = 'button';
          button.className = 'focus-ring inline-flex h-8 items-center rounded-lg border border-border px-3 text-[12.5px] font-semibold text-ink hover:bg-neutral';
          button.textContent = 'Tinjau';
          button.addEventListener('click', function () { openDrawer(c.id, button); });
          actionCell.appendChild(button);

          tr.appendChild(nameCell);
          tr.appendChild(focusCell);
          tr.appendChild(locationCell);
          tr.appendChild(statusCell);
          tr.appendChild(actionCell);
          tbody.appendChild(tr);
        });
      }

      /* ---------- drawer ---------- */
      function openDrawer(id, trigger) {
        var record = id ? findRecord(id) : null;
        if (!record) return;

        ui.selectedId = record.id;
        ui.lastTrigger = trigger || null;

        $('drawer-title').textContent = 'Detail Komunitas';
        $('drawer-id').textContent = record.id;
        $('view-photo').src = record.photo;
        $('view-photo').alt = record.photoAlt || '';
        $('view-name').textContent = record.name;
        $('view-focus').textContent = record.focusLabel;
        $('view-location').textContent = record.location;
        $('view-status').textContent = statusLabel(record.status);
        $('view-topics').textContent = topicCount(record);
        $('view-short').textContent = record.shortDesc;
        $('view-full').textContent = record.fullDesc || 'Belum ada deskripsi lengkap.';

        var toggle = $('btn-toggle-status');
        toggle.textContent = (record.status || 'active') === 'active' ? 'Nonaktifkan' : 'Aktifkan';

        openDrawerPanel();
      }

      function openDrawerPanel() {
        $('community-drawer').classList.add('is-open');
        $('community-drawer').setAttribute('aria-hidden', 'false');
        $('drawer-scrim').classList.remove('hidden');
        $('drawer-close').focus();
      }

      function closeDrawer() {
        var drawer = $('community-drawer');
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        $('drawer-scrim').classList.add('hidden');
        if (ui.lastTrigger) ui.lastTrigger.focus();
      }

      function showError(message) {
        note(message);
        toast(message);
      }

      function errorMessage(error, fallback) {
        if (error && error.errors) {
          var keys = Object.keys(error.errors);
          if (keys.length && error.errors[keys[0]]) {
            var first = error.errors[keys[0]];
            return Array.isArray(first) ? first[0] : String(first);
          }
        }
        return (error && error.message) || fallback;
      }

      function toggleStatus() {
        var record = findRecord(ui.selectedId);
        if (!record) return;

        var next = (record.status || 'active') === 'active' ? 'inactive' : 'active';
        var endpoint = next === 'inactive' ? endpoints.deactivate : endpoints.activate;
        if (!endpoint) return;

        var button = $('btn-toggle-status');
        button.disabled = true;

        requestJson(endpoint.replace('__ID__', record.id), { method: 'POST' })
          .then(function (payload) {
            var applied = payload && payload.data && payload.data.community
              ? payload.data.community.status
              : next;
            record.status = applied;
            note(applied === 'inactive'
              ? 'Komunitas dinonaktifkan. Profil dan diskusinya tidak lagi tampil di direktori publik.'
              : 'Komunitas diaktifkan kembali.');
            toast((payload && payload.message) || (applied === 'inactive' ? 'Komunitas dinonaktifkan.' : 'Komunitas diaktifkan.'));
            render();
            openDrawer(record.id, ui.lastTrigger);
          })
          .catch(function (error) {
            showError(errorMessage(error, 'Status komunitas belum dapat diubah.'));
          })
          .finally(function () { button.disabled = false; });
      }

      $('community-search').addEventListener('input', function (e) { ui.query = e.target.value; render(); });
      $('status-filter').addEventListener('change', function (e) { ui.status = e.target.value; render(); });
      $('btn-toggle-status').addEventListener('click', toggleStatus);
      $('drawer-close').addEventListener('click', closeDrawer);
      $('drawer-scrim').addEventListener('click', closeDrawer);

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        closeDrawer();
      });

      render();
    })();});
