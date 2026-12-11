// monitoring - Portal Administrator
// Ported from docs/design/prototype-copy/admin/monitoring_global_desktop.html (inline <script>, 443 lines).
// Server-backed through window.IKAPI_P9_DATA: every supported period (totals, daily, transactions)
// ships in one payload, so the preset buttons switch without another request.
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#revenue-chart')) return;

    (function () {
      'use strict';

      var $ = function (id) { return document.getElementById(id); };
      var rupiah = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };

      var SERVER = window.IKAPI_P9_DATA || null;
      var serverBacked = !!(SERVER && SERVER.serverBacked === true);
      var endpoints = (SERVER && SERVER.endpoints) || {};

      var PERIOD_KEYS = ['14', '30', '90', 'semua'];
      var PAGE_SIZE = 5;

      var periods = normalizePeriods(SERVER && SERVER.periods);
      var publishers = (SERVER && SERVER.publishers) || [];

      var ui = { preset: '14', publisher: 'all', page: 1 };
      var applied = { preset: '14', publisher: 'all' };

      function note(t) { var el = $('page-note'); el.textContent = t || ''; el.classList.toggle('hidden', !t); }

      function emptyTotals() {
        return { revenue: 0, orders: 0, users: 0, books: 0, publishers: 0, reports: 0, payouts: 0 };
      }

      function normalizePeriods(raw) {
        var out = {};
        PERIOD_KEYS.forEach(function (key) {
          var entry = (raw && raw[key]) || {};
          out[key] = {
            totals: Object.assign(emptyTotals(), entry.totals || {}),
            daily: Array.isArray(entry.daily) ? entry.daily : [],
            transactions: Array.isArray(entry.transactions) ? entry.transactions : []
          };
        });
        return out;
      }

      function periodEntry() {
        return periods[applied.preset] || { totals: emptyTotals(), daily: [], transactions: [] };
      }

      function publisherLabel(value) {
        var hit = publishers.filter(function (p) { return String(p.id) === String(value); })[0];
        return hit ? hit.name : String(value);
      }

      function shortDay(dayKey) {
        return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' })
          .format(new Date(dayKey + 'T00:00:00+07:00'));
      }

      /* ---------- active slice ---------- */
      function activeRows() {
        if (applied.publisher === 'all') {
          return periodEntry().transactions.slice();
        }
        var id = String(applied.publisher);
        return periodEntry().transactions.filter(function (t) {
          return String(t.publisher_id) === id;
        });
      }

      function activeTotals() {
        var totals = periodEntry().totals;
        if (applied.publisher === 'all') return totals;

        var rows = activeRows();
        return Object.assign({}, totals, {
          revenue: rows.reduce(function (a, t) { return a + t.amount; }, 0),
          orders: rows.length
        });
      }

      function activePoints(rows) {
        var daily = periodEntry().daily;

        if (applied.publisher === 'all') return daily.slice();

        var revenue = {}, orders = {};
        rows.forEach(function (t) {
          revenue[t.date] = (revenue[t.date] || 0) + t.amount;
          orders[t.date] = (orders[t.date] || 0) + 1;
        });

        if (!daily.length) {
          return Object.keys(revenue).sort().map(function (day) {
            return { date: day, dateText: shortDay(day), revenue: revenue[day], orders: orders[day] };
          });
        }

        return daily.map(function (p) {
          return { date: p.date, dateText: p.dateText, revenue: revenue[p.date] || 0, orders: orders[p.date] || 0 };
        });
      }

      /* ---------- chart ---------- */
      var activePoint = null;

      function renderChart(points) {
        var svg = $('revenue-chart');
        svg.innerHTML = '';
        $('chart-tooltip').classList.add('hidden');
        $('chart-peak').textContent = '';

        if (!points.length) {
          $('chart-empty').classList.remove('hidden');
          $('chart-empty').classList.add('grid');
          return;
        }
        $('chart-empty').classList.add('hidden');
        $('chart-empty').classList.remove('grid');

        var W = 720, H = 260, padL = 64, padR = 20, padT = 20, padB = 42;
        var maxV = Math.max.apply(null, points.map(function (p) { return p.revenue; }));
        var top = maxV > 0 ? maxV * 1.15 : 1;
        var innerW = W - padL - padR;
        var innerH = H - padT - padB;
        var stepX = points.length > 1 ? innerW / (points.length - 1) : 0;

        var xOf = function (i) { return points.length > 1 ? padL + stepX * i : padL + innerW / 2; };
        var yOf = function (v) { return padT + innerH * (1 - v / top); };

        var NS = 'http://www.w3.org/2000/svg';
        function add(tag, attrs, text) {
          var el = document.createElementNS(NS, tag);
          Object.keys(attrs).forEach(function (k) { el.setAttribute(k, attrs[k]); });
          if (text !== undefined) el.textContent = text;
          svg.appendChild(el);
          return el;
        }

        /* grid + y labels */
        [0, 0.5, 1].forEach(function (f) {
          var v = top * f;
          var y = yOf(v);
          add('line', { x1: padL, x2: W - padR, y1: y, y2: y, stroke: '#EFEFF2', 'stroke-width': 1 });
          add('text', { x: padL - 10, y: y + 4, 'font-size': 11, fill: '#62636B', 'text-anchor': 'end' },
            'Rp ' + Math.round(v).toLocaleString('id-ID'));
        });

        /* area + line */
        var linePts = points.map(function (p, i) { return xOf(i) + ',' + yOf(p.revenue); }).join(' ');
        var areaPts = padL + ',' + yOf(0) + ' ' + linePts + ' ' + xOf(points.length - 1) + ',' + yOf(0);
        add('polygon', { points: areaPts, fill: '#673DE6', 'fill-opacity': 0.10 });
        add('polyline', { points: linePts, fill: 'none', stroke: '#673DE6', 'stroke-width': 2.5, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });

        /* x labels */
        points.forEach(function (p, i) {
          add('text', { x: xOf(i), y: H - 14, 'font-size': 11, fill: '#62636B', 'text-anchor': 'middle' },
            new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', timeZone: 'Asia/Jakarta' }).format(new Date(p.date + 'T00:00:00+07:00')));
        });

        /* points (keyboard focusable) */
        points.forEach(function (p, i) {
          var g = document.createElementNS(NS, 'g');
          g.setAttribute('tabindex', '0');
          g.setAttribute('role', 'button');
          g.setAttribute('aria-label', shortDay(p.date) + ', omzet ' + rupiah(p.revenue) + ', ' + p.orders + ' transaksi');
          g.setAttribute('data-point', String(i));
          g.style.cursor = 'pointer';

          var dot = document.createElementNS(NS, 'circle');
          dot.setAttribute('cx', xOf(i)); dot.setAttribute('cy', yOf(p.revenue)); dot.setAttribute('r', 4);
          dot.setAttribute('fill', '#FFFFFF'); dot.setAttribute('stroke', '#673DE6'); dot.setAttribute('stroke-width', 2);
          g.appendChild(dot);
          svg.appendChild(g);

          function show() { showTip(p, xOf(i), yOf(p.revenue)); activePoint = i; }
          g.addEventListener('mouseenter', show);
          g.addEventListener('focus', show);
          g.addEventListener('click', show);
          g.addEventListener('mouseleave', function () { if (activePoint !== i) hideTip(); });
          g.addEventListener('blur', hideTip);
        });

        /* dynamic peak */
        var peak = points.reduce(function (a, b) { return b.revenue > a.revenue ? b : a; }, points[0]);
        $('chart-peak').textContent = 'Puncak ' + shortDay(peak.date) + ', ' + rupiah(peak.revenue);
      }

      function showTip(p, x, y) {
        var tip = $('chart-tooltip');
        $('tip-date').textContent = shortDay(p.date);
        $('tip-revenue').textContent = rupiah(p.revenue);
        $('tip-count').textContent = String(p.orders);
        tip.classList.remove('hidden');
        var svg = $('revenue-chart');
        var ratio = svg.clientWidth / 720 || 1;
        tip.style.left = Math.min(Math.max(x * ratio - 60, 0), (svg.clientWidth - 170)) + 'px';
        tip.style.top = Math.max(y * ratio - 76, 0) + 'px';
      }
      function hideTip() { $('chart-tooltip').classList.add('hidden'); activePoint = null; }

      /* ---------- table ---------- */
      function render() {
        var rows = activeRows();
        var totals = activeTotals();
        var points = activePoints(rows);

        $('kpi-revenue').textContent = rupiah(totals.revenue);
        $('kpi-count').textContent = String(totals.orders);
        $('kpi-revenue-sub').textContent = applied.publisher === 'all'
          ? 'Dari transaksi pada periode terpilih'
          : 'Dari transaksi ' + publisherLabel(applied.publisher);
        $('kpi-books').textContent = String(totals.books);
        $('kpi-publishers').textContent = String(totals.publishers);

        renderChart(points);

        var pages = Math.max(1, Math.ceil(rows.length / PAGE_SIZE));
        if (ui.page > pages) ui.page = pages;
        var start = (ui.page - 1) * PAGE_SIZE;
        var visible = rows.slice(start, start + PAGE_SIZE);

        var tbody = $('tx-rows');
        tbody.innerHTML = '';
        visible.forEach(function (t) {
          var tr = document.createElement('tr');
          tr.className = 'border-b border-divider align-middle transition-colors hover:bg-soft';

          var tdWhen = document.createElement('td');
          tdWhen.className = 'num whitespace-nowrap px-5 py-3.5 text-muted lg:px-6';
          tdWhen.textContent = t.dateText;

          var tdId = document.createElement('td');
          tdId.className = 'num whitespace-nowrap px-4 py-3.5 font-semibold text-ink';
          tdId.textContent = '#' + t.reference;

          var tdBook = document.createElement('td');
          tdBook.className = 'px-4 py-3.5';
          var b = document.createElement('p');
          b.className = 'font-semibold text-ink';
          b.textContent = t.book;
          var p = document.createElement('p');
          p.className = 'mt-0.5 text-[12px] text-muted';
          p.textContent = t.publisher;
          tdBook.appendChild(b);
          tdBook.appendChild(p);

          var tdMethod = document.createElement('td');
          tdMethod.className = 'px-4 py-3.5 text-ink';
          tdMethod.textContent = t.method;

          var tdAmount = document.createElement('td');
          tdAmount.className = 'num whitespace-nowrap px-4 py-3.5 text-right font-semibold text-ink';
          tdAmount.textContent = rupiah(t.amount);

          var tdStatus = document.createElement('td');
          tdStatus.className = 'px-4 py-3.5 pr-5 lg:pr-6';
          var chip = document.createElement('span');
          chip.className = 'text-[12px] font-semibold text-[#0F7B4F]';
          chip.textContent = t.status;
          tdStatus.appendChild(chip);

          tr.appendChild(tdWhen); tr.appendChild(tdId); tr.appendChild(tdBook);
          tr.appendChild(tdMethod); tr.appendChild(tdAmount); tr.appendChild(tdStatus);
          tbody.appendChild(tr);
        });

        var empty = rows.length === 0;
        tbody.closest('table').classList.toggle('hidden', empty);
        $('state-empty').classList.toggle('hidden', !empty);
        $('btn-export').disabled = empty;
        $('btn-export').classList.toggle('opacity-40', empty);
        $('btn-export').classList.toggle('cursor-not-allowed', empty);

        $('table-count').textContent = 'Menampilkan ' + visible.length + ' dari ' + rows.length + ' transaksi';
        $('table-sub').textContent = applied.publisher === 'all'
          ? 'Transaksi pada periode terpilih'
          : 'Transaksi ' + publisherLabel(applied.publisher) + ' pada periode terpilih';
        $('page-current').textContent = String(ui.page);
        $('page-prev').disabled = ui.page <= 1;
        $('page-next').disabled = ui.page >= pages;

        var daily = periodEntry().daily;
        $('date-range').textContent = daily.length
          ? shortDay(daily[0].date) + ' - ' + shortDay(daily[daily.length - 1].date)
          : '-';

        paintPresets();
      }

      function paintPresets() {
        document.querySelectorAll('.preset-btn').forEach(function (b) {
          var on = b.getAttribute('data-preset') === ui.preset;
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
          b.className = 'preset-btn focus-ring rounded-lg px-3 py-1.5 text-[12.5px] ' +
            (on ? 'bg-white font-bold text-primary shadow-sm' : 'font-semibold text-muted hover:text-ink');
        });
      }

      /* ---------- filters ---------- */
      document.querySelectorAll('.preset-btn').forEach(function (b) {
        b.addEventListener('click', function () {
          ui.preset = b.getAttribute('data-preset');
          applied.preset = ui.preset;
          ui.page = 1;
          render();
        });
      });

      function paintPublishers() {
        var sel = $('publisher-filter');
        sel.innerHTML = '';
        var all = document.createElement('option');
        all.value = 'all'; all.textContent = 'Semua Penerbit';
        sel.appendChild(all);
        publishers.forEach(function (p) {
          var o = document.createElement('option');
          o.value = String(p.id); o.textContent = p.name;
          sel.appendChild(o);
        });
        var known = publishers.some(function (p) { return String(p.id) === String(ui.publisher); });
        sel.value = known ? String(ui.publisher) : 'all';
        ui.publisher = sel.value;
        applied.publisher = sel.value;
      }

      $('publisher-filter').addEventListener('change', function (e) {
        ui.publisher = e.target.value;
        applied.publisher = ui.publisher;
        ui.page = 1;
        render();
      });

      function doReset() {
        ui.preset = '14'; ui.publisher = 'all';
        applied.preset = '14'; applied.publisher = 'all';
        ui.page = 1;
        periods = normalizePeriods(SERVER && SERVER.periods);
        $('view-error').classList.add('hidden');
        $('view-data').classList.remove('hidden');
        $('retry-note').classList.add('hidden');
        paintPublishers();
        note('');
        render();
      }
      $('btn-reset').addEventListener('click', doReset);
      $('btn-reset-empty').addEventListener('click', doReset);

      $('page-prev').addEventListener('click', function () { if (ui.page > 1) { ui.page--; render(); } });
      $('page-next').addEventListener('click', function () { ui.page++; render(); });

      /* ---------- CSV export ---------- */
      $('btn-export').addEventListener('click', function () {
        var rows = activeRows();
        if (!rows.length) return;

        if (serverBacked && endpoints.export) {
          var url = endpoints.export
            .replace('__PERIODE__', encodeURIComponent(applied.preset))
            .replace('__PUBLISHER__', applied.publisher === 'all' ? '' : encodeURIComponent(applied.publisher));
          note('Mengunduh CSV transaksi periode terpilih.');
          window.location.assign(url);
          return;
        }

        var out = [['Tanggal', 'ID Transaksi', 'Buku', 'Penerbit', 'Metode Bayar', 'Nominal', 'Status']];
        rows.forEach(function (t) { out.push([t.dateText, t.reference, t.book, t.publisher, t.method, t.amount, t.status]); });
        out.push([]);
        out.push(['Total omzet', '', '', '', '', rows.reduce(function (a, t) { return a + t.amount; }, 0), '']);
        var csv = out.map(function (r) { return r.join(';'); }).join('\r\n');
        var blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
        var blobUrl = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = blobUrl;
        a.download = 'monitoring-transaksi-ikapi.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(blobUrl);
        note('CSV dibuat dari ' + rows.length + ' transaksi yang tampil saat ini.');
      });

      /* ---------- retry ---------- */
      $('btn-retry').addEventListener('click', function () {
        window.location.reload();
      });

      /* ---------- notifications / sidebar / keyboard ---------- */
      var notifBtn = $('btn-notif') || document.createElement('button');
      var notifPanel = $('notif-panel') || document.createElement('div');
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

      var sidebar = $('publisher-sidebar') || document.createElement('aside');
      var scrim = $('sidebar-scrim') || document.createElement('div');
      var toggle = $('sidebar-toggle') || document.createElement('button');
      function openSidebar() {
        sidebar.classList.add('is-open');
        scrim.classList.remove('hidden');
        toggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        var first = sidebar.querySelector('a');
        if (first) first.focus();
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

      window.addEventListener('resize', function () { hideTip(); });

      /* ---------- init ---------- */
      paintPublishers();
      render();
    })();});
