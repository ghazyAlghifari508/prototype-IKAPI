// discussion-moderation - Portal Administrator
// Ported verbatim from docs/design/prototype-copy/admin/moderasi_diskusi_komunitas_desktop.html (inline <script>, 447 lines).
// Only this wrapper is new: module scope, the app route names, the server payload and its actions.
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#tab-pending')) return;

    (function () {
      'use strict';

      var $ = function (id) { return document.getElementById(id); };

      /* Server payload injected by admin.discussion-moderation. */
      var SERVER = window.IKAPI_P9_DATA || null;
      var endpoints = (SERVER && SERVER.endpoints) || {};

      var STATUS_LABEL = { pending: 'Menunggu', kept: 'Ditolak laporannya', removed: 'Konten dihapus' };

      var ui = { tab: 'pending', query: '', type: 'all', selectedKey: null, lastTrigger: null };
      var deciding = false;

      /* ---------- queue records (server rows) ---------- */
      function shortTime(iso) {
        return new Date(iso).toLocaleString('id-ID', {
          day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
        });
      }

      function serverRecords() {
        return ((SERVER && SERVER.records) || []).map(function (r) {
          return {
            key: 'rpt-' + r.reportId,
            id: 'LAP-' + r.reportId,
            reportId: r.reportId,
            targetType: r.targetType,
            targetId: r.targetId,
            communityName: r.communityName || 'Komunitas',
            topicTitle: r.topicTitle || 'Topik tidak ditemukan',
            excerpt: r.excerpt || '',
            author: r.author || '-',
            category: r.category || 'Lainnya',
            reporters: typeof r.reporters === 'number' ? r.reporters : 1,
            reportedAt: r.reportedAt,
            timeText: r.timeText || shortTime(r.reportedAt),
            status: (r.decision === 'kept' || r.decision === 'removed') ? r.decision : 'pending',
            details: r.note || '',
            contentRemoved: r.decision === 'removed',
            topicBodyText: '',
            parentAuthor: null,
            parentBody: '',
            siblingsText: ''
          };
        });
      }

      function deriveCounts(list) {
        var counts = { pending: 0, kept: 0, removed: 0, all: list.length };
        list.forEach(function (r) {
          if (counts[r.status] !== undefined) counts[r.status] += 1;
        });
        return counts;
      }

      function serverCounts() {
        var source = (SERVER && SERVER.counts) || null;
        if (!source) return null;
        return {
          pending: Number(source.pending) || 0,
          kept: Number(source.kept) || 0,
          removed: Number(source.removed) || 0,
          all: Number(source.all) || 0
        };
      }

      var records = serverRecords();
      /* The server counters are database truth (the rows above are capped); a decision keeps them in step. */
      var counts = serverCounts() || deriveCounts(records);

      function byKey(key) { return records.filter(function (r) { return r.key === key; })[0]; }

      function statusLabelOf(record) {
        return STATUS_LABEL[record.status] || record.statusLabel || record.status;
      }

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

      /* ---------- server helpers ---------- */
      function endpointFor(template, id) {
        return String(template || '').replace('__ID__', id);
      }

      function serverMessage(payload, fallback) {
        return (payload && typeof payload.message === 'string' && payload.message !== '') ? payload.message : fallback;
      }

      function errorText(error) {
        var message = (error && error.message) ? error.message : 'Permintaan tidak dapat diproses.';
        var errors = error && error.errors;
        if (errors && typeof errors === 'object') {
          var parts = [];
          Object.keys(errors).forEach(function (key) {
            [].concat(errors[key] || []).forEach(function (m) { if (m) parts.push(String(m)); });
          });
          if (parts.length) message = message + ' ' + parts.join(' ');
        }
        return message;
      }

      /* The decision is patched from the response body only, never flipped optimistically. */
      function decisionFrom(payload, fallback) {
        var status = (payload && payload.data && payload.data.report) ? payload.data.report.status : null;
        if (status === 'dismissed') return 'kept';
        if (status === 'actioned') return 'removed';
        return STATUS_LABEL[status] ? status : fallback;
      }

      function applyDecision(record, next) {
        if (record.status === next) return;
        if (counts[record.status] !== undefined) counts[record.status] -= 1;
        if (counts[next] !== undefined) counts[next] += 1;
        record.status = next;
      }

      /* Actioning a report removes the reported content, so every row on that content says so. */
      function markTargetRemoved(record) {
        records.forEach(function (x) {
          if (x.targetType === record.targetType && x.targetId === record.targetId) x.contentRemoved = true;
        });
      }

      function paintFailure(error) {
        var message = errorText(error);
        var decision = $('detail-decision');
        decision.textContent = message;
        decision.style.color = '#B42318';
        note(message);
        toast(message);
      }

      /* ---------- filtering ---------- */
      function inTab(record) { return ui.tab === 'pending' ? record.status === 'pending' : true; }

      function filtered() {
        var list = records.filter(inTab);

        if (ui.type !== 'all') {
          list = list.filter(function (r) { return r.targetType === ui.type; });
        }

        var q = ui.query.trim().toLowerCase();
        if (q) {
          list = list.filter(function (r) {
            var haystack = [
              r.id, r.category, r.details, r.topicTitle, r.excerpt, r.author, r.communityName
            ].join(' ').toLowerCase();
            return haystack.indexOf(q) !== -1;
          });
        }

        return list.sort(function (a, b) {
          return new Date(b.reportedAt) - new Date(a.reportedAt);
        });
      }

      /* ---------- table ---------- */
      function render() {
        $('count-pending').textContent = '(' + counts.pending + ')';
        $('count-all').textContent = '(' + counts.all + ')';

        var pendingTab = ui.tab === 'pending';
        $('tab-pending').setAttribute('aria-selected', pendingTab ? 'true' : 'false');
        $('tab-pending').className = 'tab-btn focus-ring rounded-lg px-3 py-1.5 text-[12.5px] font-semibold ' +
          (pendingTab ? 'bg-primary text-white' : 'text-muted hover:text-ink');
        $('tab-all').setAttribute('aria-selected', pendingTab ? 'false' : 'true');
        $('tab-all').className = 'tab-btn focus-ring rounded-lg px-3 py-1.5 text-[12.5px] font-semibold ' +
          (pendingTab ? 'text-muted hover:text-ink' : 'bg-primary text-white');

        var list = filtered();
        var tbody = $('report-rows');
        tbody.textContent = '';
        $('table-summary').textContent = list.length + ' laporan ditampilkan';
        $('state-empty').classList.toggle('hidden', list.length > 0);

        list.forEach(function (record) {
          var tr = document.createElement('tr');
          tr.className = 'border-b border-divider transition-colors hover:bg-soft';

          var contentCell = document.createElement('td');
          contentCell.className = 'px-4 py-3';
          var type = document.createElement('span');
          type.className = 'block text-[11px] font-bold uppercase tracking-[0.06em] text-primary';
          type.textContent = record.targetType === 'topic' ? 'Topik' : 'Balasan';
          var preview = document.createElement('p');
          preview.className = 'mt-0.5 line-clamp-2 max-w-[320px] text-[13px] font-medium leading-snug text-ink';
          preview.textContent = record.excerpt || 'Konten tidak ditemukan';
          contentCell.appendChild(type);
          contentCell.appendChild(preview);

          var communityCell = document.createElement('td');
          communityCell.className = 'px-4 py-3 text-[12.5px] text-muted';
          communityCell.textContent = record.communityName;

          var reasonCell = document.createElement('td');
          reasonCell.className = 'px-4 py-3 text-[12.5px] text-ink';
          reasonCell.textContent = record.category;

          var reporterCell = document.createElement('td');
          reporterCell.className = 'num px-4 py-3 text-[12px] text-muted';
          reporterCell.textContent = record.reporters + ' laporan';

          var statusCell = document.createElement('td');
          statusCell.className = 'px-4 py-3';
          var status = document.createElement('span');
          status.className = record.status === 'pending'
            ? 'text-[12px] font-semibold text-muted'
            : record.status === 'removed'
              ? 'text-[12px] font-semibold text-[#B42318]'
              : 'text-[12px] font-semibold text-[#0F7B4F]';
          status.textContent = statusLabelOf(record);
          statusCell.appendChild(status);

          var actionCell = document.createElement('td');
          actionCell.className = 'px-4 py-3 pr-5 text-right';
          var button = document.createElement('button');
          button.type = 'button';
          button.className = 'focus-ring inline-flex h-8 items-center rounded-lg border border-border px-3 text-[12.5px] font-semibold text-ink hover:bg-neutral';
          button.textContent = 'Tinjau';
          button.setAttribute('data-open', record.key);
          actionCell.appendChild(button);

          tr.appendChild(contentCell);
          tr.appendChild(communityCell);
          tr.appendChild(reasonCell);
          tr.appendChild(reporterCell);
          tr.appendChild(statusCell);
          tr.appendChild(actionCell);
          tbody.appendChild(tr);
        });
      }

      function paintToggleButtons(record) {
        var target = record || byKey(ui.selectedKey);
        var decided = !target || target.status !== 'pending';
        $('btn-keep').disabled = decided || deciding;
        $('btn-remove').disabled = decided || deciding;
        if (!target) return;
        $('btn-keep').textContent = target.status === 'kept' ? 'Sudah Dipertahankan' : 'Pertahankan';
        $('btn-remove').textContent = target.status === 'removed' ? 'Konten Sudah Dihapus' : 'Hapus Konten';
      }

      function reopenIfVisible(key) {
        render();
        var stillListed = filtered().some(function (r) { return r.key === key; });
        if (stillListed) openDrawer(key, ui.lastTrigger); else closeDrawer();
      }

      /* ---------- drawer ---------- */
      function openDrawer(key, trigger) {
        var record = byKey(key);
        if (!record) return;

        ui.selectedKey = record.key;
        ui.lastTrigger = trigger || null;

        $('drawer-id').textContent = record.id;
        $('detail-community').textContent = record.communityName;
        $('detail-type').textContent = record.targetType === 'topic' ? 'Topik' : 'Balasan';
        $('detail-topic').textContent = record.topicTitle;
        $('detail-author').textContent = record.author;
        $('detail-time').textContent = record.timeText;
        $('detail-status').textContent = statusLabelOf(record);
        $('detail-report-count').textContent = record.reporters + ' laporan';
        $('detail-content').textContent = record.excerpt || 'Konten tidak tersedia.';
        $('detail-reason').textContent = record.category;
        $('detail-details').textContent = record.details ? record.details : 'Tidak ada keterangan tambahan.';

        var contentNote = $('detail-content-note');
        if (record.contentRemoved) {
          contentNote.textContent = 'Konten ini sudah tidak ditampilkan kepada anggota komunitas.';
          contentNote.classList.remove('hidden');
        } else {
          contentNote.classList.add('hidden');
        }

        var contextBlock = $('context-block');
        var parentReplyBlock = $('context-parent-reply');

        if (record.targetType === 'reply') {
          contextBlock.classList.remove('hidden');
          $('context-topic-title').textContent = 'Topik: ' + record.topicTitle;

          var topicBody = $('context-topic-body');
          topicBody.textContent = record.topicBodyText || '';
          topicBody.classList.toggle('hidden', !record.topicBodyText);

          parentReplyBlock.classList.toggle('hidden', !record.parentAuthor);
          if (record.parentAuthor) {
            $('context-parent-author').textContent = 'Membalas ' + record.parentAuthor + ':';
            $('context-parent-body').textContent = record.parentBody;
          }

          $('context-other-replies').textContent = record.siblingsText || '';
        } else {
          contextBlock.classList.add('hidden');
          parentReplyBlock.classList.add('hidden');
        }

        var decision = $('detail-decision');
        decision.style.color = '';
        if (record.status === 'kept') {
          decision.textContent = 'Laporan ditutup. Konten tetap ditampilkan.';
        } else if (record.status === 'removed') {
          decision.textContent = 'Konten dihapus dari tampilan publik dan laporan ditutup.';
        } else {
          decision.textContent = 'Belum ada keputusan. Laporan tidak otomatis menghapus konten.';
        }

        paintToggleButtons(record);

        $('review-drawer').classList.add('is-open');
        $('review-drawer').setAttribute('aria-hidden', 'false');
        $('drawer-scrim').classList.remove('hidden');
        $('drawer-close').focus();
      }

      function closeDrawer() {
        var drawer = $('review-drawer');
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        $('drawer-scrim').classList.add('hidden');
        if (ui.lastTrigger && document.contains(ui.lastTrigger)) ui.lastTrigger.focus();
        ui.lastTrigger = null;
      }

      /* ---------- decisions ---------- */
      function keepReport() {
        if (deciding) return;
        var record = byKey(ui.selectedKey);
        if (!record || record.status !== 'pending') return;

        deciding = true;
        note('');
        paintToggleButtons(record);

        requestJson(endpointFor(endpoints.dismiss, record.reportId), { method: 'POST' })
          .then(function (payload) {
            applyDecision(record, decisionFrom(payload, 'kept'));
            note('Laporan ' + record.id + ' ditutup. Konten tetap ditampilkan.');
            reopenIfVisible(record.key);
            toast(serverMessage(payload, 'Laporan dipertahankan.'));
          })
          .catch(paintFailure)
          .finally(function () {
            deciding = false;
            paintToggleButtons(byKey(ui.selectedKey) || record);
          });
      }

      function removeReport() {
        if (deciding) return;
        var record = byKey(ui.selectedKey);
        if (!record || record.status !== 'pending') return;

        deciding = true;
        note('');
        paintToggleButtons(record);

        /* The drawer's note is the reporter's keterangan: it is what the endpoint records. */
        var details = String(record.details || '').trim();
        var body = details === '' ? {} : { note: details };

        requestJson(endpointFor(endpoints.action, record.reportId), { method: 'POST', body: body })
          .then(function (payload) {
            applyDecision(record, decisionFrom(payload, 'removed'));
            markTargetRemoved(record);
            note('Konten ' + (record.targetType === 'topic' ? 'topik' : 'balasan') + ' ' + record.targetId + ' dihapus dari tampilan publik.');
            reopenIfVisible(record.key);
            toast(serverMessage(payload, 'Konten dihapus dan laporan ditutup.'));
          })
          .catch(paintFailure)
          .finally(function () {
            deciding = false;
            paintToggleButtons(byKey(ui.selectedKey) || record);
          });
      }

      /* ---------- toolbar / drawer wiring ---------- */
      $('tab-pending').addEventListener('click', function () { ui.tab = 'pending'; render(); });
      $('tab-all').addEventListener('click', function () { ui.tab = 'all'; render(); });
      $('report-search').addEventListener('input', function (e) { ui.query = e.target.value; render(); });
      $('type-filter').addEventListener('change', function (e) { ui.type = e.target.value; render(); });
      $('btn-keep').addEventListener('click', keepReport);
      $('btn-remove').addEventListener('click', removeReport);
      $('drawer-close').addEventListener('click', closeDrawer);
      $('drawer-scrim').addEventListener('click', closeDrawer);

      document.addEventListener('click', function (e) {
        var open = e.target.closest('[data-open]');
        if (open) {
          var record = byKey(open.getAttribute('data-open'));
          if (record) openDrawer(record.key, open);
          return;
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        closeDrawer();
      });

      render();
    })();});
