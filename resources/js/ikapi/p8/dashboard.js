// dashboard - Portal Penerbit
// Ported verbatim from docs/design/prototype-copy/penerbit/dashboard_penerbit_desktop.html (inline <script>, 241 lines).
// Only this wrapper is new: module scope and the app route names.
// Server data comes from window.IKAPI_P8_DATA (publisher/dashboard.blade.php).
import { onReady } from '../shared.js';

onReady(function () {
    if (!document.querySelector('#chart-panel')) return;

    (function () {
      'use strict';

      var DATA = window.IKAPI_P8_DATA || {};

      var rupiah = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };

      var $ = function (id) { return document.getElementById(id); };

      /* ---------------- Chart rendering ---------------- */
      function renderChart(data, labels) {
        var svg = $('sales-chart');
        if (!svg) return;

        data = data && data.length ? data : [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        labels = labels && labels.length ? labels : [];
        var W = 680, H = 220, padL = 30, padR = 8, padT = 16, padB = 28;
        var peak = Math.max.apply(null, data);
        var maxY = Math.max(3, Math.ceil(peak / 3) * 3);
        var ticks = [0, maxY / 3, (maxY / 3) * 2, maxY];
        var stepX = data.length > 1 ? (W - padL - padR) / (data.length - 1) : 0;
        var yOf = function (v) { return padT + (H - padT - padB) * (1 - v / maxY); };
        var xOf = function (i) { return padL + stepX * i; };
        var parts = [];

        var total = data.reduce(function (a, b) { return a + b; }, 0);
        var peakLabel = labels[data.indexOf(peak)] || '';
        parts.push('<desc id="chart-desc">Grafik garis penjualan harian ' + data.length + ' hari, total ' + total +
          ' eksemplar. Nilai tertinggi ' + peak + ' eksemplar pada ' + peakLabel + '.</desc>');

        ticks.forEach(function (t) {
          var y = yOf(t).toFixed(1);
          parts.push('<line x1="' + padL + '" x2="' + (W - padR) + '" y1="' + y + '" y2="' + y + '" stroke="#EFEFF2" stroke-width="1"' + (t === 0 ? ' stroke-dasharray="0"' : ' stroke-dasharray="3 4"') + '/>');
          parts.push('<text x="0" y="' + (parseFloat(y) + 4) + '" font-size="11" fill="#62636B">' + t + '</text>');
        });

        var linePts = data.map(function (v, i) { return xOf(i).toFixed(1) + ',' + yOf(v).toFixed(1); }).join(' ');
        var areaPts = padL + ',' + yOf(0).toFixed(1) + ' ' + linePts + ' ' + xOf(data.length - 1).toFixed(1) + ',' + yOf(0).toFixed(1);
        parts.push('<defs><linearGradient id="areaFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#673DE6" stop-opacity="0.14"/><stop offset="100%" stop-color="#673DE6" stop-opacity="0"/></linearGradient></defs>');
        parts.push('<polygon points="' + areaPts + '" fill="url(#areaFill)"/>');
        parts.push('<polyline points="' + linePts + '" fill="none" stroke="#673DE6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>');

        data.forEach(function (v, i) {
          var label = labels[i] || ('hari ' + (i + 1));
          parts.push('<circle cx="' + xOf(i).toFixed(1) + '" cy="' + yOf(v).toFixed(1) + '" r="' + (v === peak ? 4 : 3) + '" fill="#FFFFFF" stroke="#673DE6" stroke-width="2"><title>' + label + ' — ' + v + ' eksemplar</title></circle>');
        });

        [0, 9, 19, data.length - 1].forEach(function (i) {
          if (i < 0) return;
          var anchor = i === 0 ? 'start' : (i === data.length - 1 ? 'end' : 'middle');
          parts.push('<text x="' + xOf(i).toFixed(1) + '" y="' + (H - 6) + '" font-size="11" fill="#62636B" text-anchor="' + anchor + '">' + (labels[i] || '') + '</text>');
        });

        svg.innerHTML = parts.join('');
      }

      function setChartFootnote(text) {
        var footnote = document.querySelector('#chart-state-b div.mt-3 > span:last-child');
        if (footnote) footnote.textContent = text;
      }

      /* ---------------- State switching ---------------- */
      function setText(id, txt) { var el = $(id); if (el) el.textContent = txt; }

      function renderEvalRows(box, rows) {
        if (!box) return;
        box.innerHTML = '';
        rows.forEach(function (r) {
          var line = document.createElement('div');
          line.className = 'flex items-center justify-between border-b border-divider pb-2 text-[13px]';
          var label = document.createElement('span');
          label.className = 'text-muted';
          label.textContent = r[0];
          var value = document.createElement('span');
          value.className = 'num font-semibold text-ink';
          value.textContent = r[1];
          line.appendChild(label);
          line.appendChild(value);
          box.appendChild(line);
        });
      }

      /* ---------------- Server payload (real rows) ---------------- */
      function statusClass(status) {
        if (status === 'paid') return 'text-[#0F7B4F]';
        if (status === 'awaiting_payment') return 'text-[#B54708]';
        if (status === 'cancelled' || status === 'expired') return 'text-[#B42318]';
        return 'text-ink';
      }

      function renderRecentOrders(rows) {
        var tbody = document.querySelector('#table-state-b tbody');
        var has = rows.length > 0;

        $('table-state-a').classList.toggle('hidden', has);
        $('table-state-b').classList.toggle('hidden', !has);
        var caption = document.querySelector('#table-state-b caption');
        if (caption) caption.textContent = 'Transaksi penjualan terbaru pada katalog penerbit';
        if (!tbody) return;

        tbody.innerHTML = '';
        rows.forEach(function (o) {
          var tr = document.createElement('tr');
          tr.className = 'border-b border-divider transition-colors hover:bg-soft';

          var tdRef = document.createElement('td');
          tdRef.className = 'num whitespace-nowrap px-5 py-3.5 font-semibold text-primary lg:px-6';
          tdRef.textContent = '#' + (o.reference || '-');
          tr.appendChild(tdRef);

          var tdDate = document.createElement('td');
          tdDate.className = 'num whitespace-nowrap px-4 py-3.5 text-muted';
          tdDate.textContent = o.dateText || '';
          tr.appendChild(tdDate);

          var tdBook = document.createElement('td');
          tdBook.className = 'px-4 py-3.5';
          var title = document.createElement('span');
          title.className = 'block font-semibold text-ink';
          title.textContent = o.title || '-';
          var author = document.createElement('span');
          author.className = 'block text-[12px] text-muted';
          author.textContent = o.author || '';
          tdBook.appendChild(title);
          tdBook.appendChild(author);
          tr.appendChild(tdBook);

          var tdFormat = document.createElement('td');
          tdFormat.className = 'whitespace-nowrap px-4 py-3.5';
          var format = document.createElement('span');
          format.className = 'text-[12px] text-ink';
          format.textContent = o.format || 'E-Book';
          tdFormat.appendChild(format);
          tr.appendChild(tdFormat);

          var tdNet = document.createElement('td');
          tdNet.className = 'num whitespace-nowrap px-4 py-3.5 text-right font-semibold text-ink';
          tdNet.textContent = rupiah(o.net || 0);
          tr.appendChild(tdNet);

          var tdStatus = document.createElement('td');
          tdStatus.className = 'whitespace-nowrap px-4 py-3.5 pr-5 text-right lg:pr-6';
          var status = document.createElement('span');
          status.className = 'text-[12px] font-semibold ' + statusClass(o.status);
          status.textContent = o.statusLabel || 'Lunas';
          tdStatus.appendChild(status);
          tr.appendChild(tdStatus);

          tbody.appendChild(tr);
        });
      }

      function applyServerData() {
        var d = DATA;
        var daily = d.daily && d.daily.length ? d.daily : [];
        var labels = d.dailyLabels || [];
        var reviews = d.reviews || { total: 0, replied: 0, unreplied: 0, responseRate: 0 };
        var recent = d.recentOrders || [];
        var hasSales = daily.some(function (v) { return v > 0; });

        setText('kpi-books-val', Number(d.books || 0).toLocaleString('id-ID'));
        setText('kpi-books-sub', d.booksSub || '');
        setText('kpi-sold-val', Number(d.sold || 0).toLocaleString('id-ID'));
        setText('kpi-sold-sub', d.soldSub || '');
        setText('kpi-rev-val', rupiah(d.revenue || 0));
        setText('kpi-rev-sub', d.revenueSub || '');
        setText('kpi-bal-val', rupiah(d.balance || 0));
        setText('kpi-bal-sub', d.balanceSub || '');

        renderChart(daily, labels);
        $('chart-state-a').classList.toggle('hidden', hasSales);
        $('chart-state-b').classList.toggle('hidden', !hasSales);
        setChartFootnote('Data per ' + (d.updated || '-'));

        var reviewTotal = Number(reviews.total || 0);
        $('eval-state-a').classList.toggle('hidden', reviewTotal > 0);
        $('eval-state-b').classList.toggle('hidden', reviewTotal === 0);
        if (reviewTotal > 0) {
          renderEvalRows($('eval-body'), [
            ['Total ulasan', reviewTotal + ' ulasan'],
            ['Sudah dibalas', Number(reviews.replied || 0) + ' ulasan'],
            ['Belum dibalas', Number(reviews.unreplied || 0) + ' ulasan'],
            ['Tingkat respons', Number(reviews.responseRate || 0) + '%']
          ]);
        }

        renderRecentOrders(recent);
      }

      function showServerView() {
        $('view-data').classList.remove('hidden');
        $('analytics-container').classList.remove('hidden');
        $('chart-panel').classList.remove('hidden');
        $('eval-panel').classList.remove('hidden');
      }

      /* ---------------- Period selector (honest: 30-day window only) ---------------- */
      document.querySelectorAll('.period-btn').forEach(function (btn) {
        if (btn.hasAttribute('disabled')) return;
        btn.addEventListener('click', function () {
          if (btn.getAttribute('data-period') !== '30') return;
          document.querySelectorAll('.period-btn').forEach(function (b) {
            if (b.hasAttribute('disabled')) return;
            b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
            b.classList.toggle('bg-white', b === btn);
            b.classList.toggle('text-primary', b === btn);
            b.classList.toggle('font-bold', b === btn);
            b.classList.toggle('shadow-sm', b === btn);
            if (b !== btn) { b.classList.add('text-muted'); b.classList.remove('bg-white', 'text-primary', 'font-bold', 'shadow-sm'); }
          });
        });
      });

      /* ---------------- Notifications ---------------- */
      var notifBtn = $('btn-notif'), notifPanel = $('notif-panel');
      notifBtn.addEventListener('click', function () {
        var open = notifPanel.classList.contains('hidden');
        notifPanel.classList.toggle('hidden', !open);
        notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });

      document.addEventListener('click', function (e) {
        if (!notifPanel.contains(e.target) && !notifBtn.contains(e.target)) {
          notifPanel.classList.add('hidden');
          notifBtn.setAttribute('aria-expanded', 'false');
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        notifPanel.classList.add('hidden');
        notifBtn.setAttribute('aria-expanded', 'false');
        closeSidebar();
      });

      /* ---------------- Sidebar (mobile drawer) ---------------- */
      var sidebar = $('publisher-sidebar');
      var scrim = $('sidebar-scrim');
      var toggle = $('sidebar-toggle');

      function openSidebar() {
        sidebar.classList.add('is-open');
        scrim.classList.remove('hidden');
        toggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        sidebar.querySelector('a')?.focus();
      }
      function closeSidebar() {
        if (!sidebar.classList.contains('is-open')) return;
        sidebar.classList.remove('is-open');
        scrim.classList.add('hidden');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        toggle.focus();
      }
      toggle.addEventListener('click', function () {
        sidebar.classList.contains('is-open') ? closeSidebar() : openSidebar();
      });
      scrim.addEventListener('click', closeSidebar);
      sidebar.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', closeSidebar); });

      /* ---------------- Init ---------------- */
      showServerView();
      applyServerData();
    })();});