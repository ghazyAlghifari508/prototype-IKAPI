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

      /* Server payload injected by admin.discussion-moderation; null on a standalone page. */
      var SERVER = window.IKAPI_P9_DATA || null;
      var serverBacked = SERVER !== null && SERVER.serverBacked === true;
      var endpoints = (SERVER && SERVER.endpoints) || {};

      var REPORT_KEY = 'ikapi_discussion_reports_demo';
      var TOPIC_KEY = 'ikapi_community_topics_demo';
      var REPLY_KEY = 'ikapi_community_replies_demo';
      var COMMUNITY_KEY = 'ikapi_communities_demo';

      var COMMUNITY_NAMES = {
        'community-filologi': 'Komunitas Filologi Pasundan',
        'community-klub-buku': 'Klub Buku Priangan (KBP)',
        'community-sejarah': 'Masyarakat Sejarah & Budaya Sunda'
      };

      var STATUS_LABEL = { pending: 'Menunggu', kept: 'Ditolak laporannya', removed: 'Konten dihapus' };

      var ui = { tab: 'pending', query: '', type: 'all', selectedKey: null, lastTrigger: null };
      var deciding = false;

      /* ---------- demo store (fallback dataset only) ---------- */
      function readJSON(key, fallback) {
        try {
          var raw = window.localStorage.getItem(key);
          if (!raw) return fallback;
          var parsed = JSON.parse(raw);
          return parsed && typeof parsed === 'object' ? parsed : fallback;
        } catch (e) { return fallback; }
      }

      function writeJSON(key, value) {
        try { window.localStorage.setItem(key, JSON.stringify(value)); return true; }
        catch (e) { return false; }
      }

      function reports() { return readJSON(REPORT_KEY, []) || []; }
      function topics() { return readJSON(TOPIC_KEY, []) || []; }
      function replies() { return readJSON(REPLY_KEY, []) || []; }
      function saveReports(list) { return writeJSON(REPORT_KEY, list); }
      function saveTopics(list) { return writeJSON(TOPIC_KEY, list); }
      function saveReplies(list) { return writeJSON(REPLY_KEY, list); }

      function communityName(id) {
        var list = readJSON(COMMUNITY_KEY, []);
        if (Array.isArray(list)) {
          var found = list.filter(function (c) { return c.id === id; })[0];
          if (found) return found.name;
        }
        return COMMUNITY_NAMES[id] || 'Komunitas';
      }

      function targetOf(report) {
        if (report.targetType === 'topic') {
          var topic = topics().filter(function (t) { return t.id === report.targetId; })[0];
          return topic || null;
        }
        var reply = replies().filter(function (r) { return r.id === report.targetId; })[0];
        return reply || null;
      }

      function parentTopicOf(reply) {
        if (!reply) return null;
        return topics().filter(function (t) { return t.id === reply.topicId; })[0] || null;
      }

      function reportCountFor(targetType, targetId) {
        return reports().filter(function (r) {
          return r.targetType === targetType && r.targetId === targetId;
        }).length;
      }

      /* ---------- queue records (server rows, or the browser demo dataset) ---------- */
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
            siblingsText: '',
            demo: false
          };
        });
      }

      function demoRecords() {
        return reports().map(function (r) {
          var target = targetOf(r);
          var topic = r.targetType === 'topic' ? target : parentTopicOf(target);
          var parent = (r.targetType === 'reply' && target && target.parentReplyId)
            ? replies().filter(function (x) { return x.id === target.parentReplyId; })[0] || null
            : null;
          var siblings = (r.targetType === 'reply' && topic)
            ? replies().filter(function (x) { return x.topicId === topic.id && x.id !== r.targetId && !x.removed; }).length
            : 0;

          return {
            key: 'demo-' + r.id,
            id: r.id,
            reportId: null,
            targetType: r.targetType,
            targetId: r.targetId,
            communityName: communityName(r.communityId),
            topicTitle: topic ? topic.title : 'Topik tidak ditemukan',
            excerpt: target ? (target.body || target.title || '') : '',
            author: target ? (target.authorName || '-') : '-',
            category: r.reasonLabel || 'Lainnya',
            reporters: reportCountFor(r.targetType, r.targetId),
            reportedAt: r.createdAt,
            timeText: shortTime(r.createdAt),
            status: r.status,
            details: r.details || '',
            contentRemoved: !!(target && target.removed),
            topicBodyText: topic ? topic.body : '',
            parentAuthor: parent ? parent.authorName : null,
            parentBody: parent ? (parent.removed ? 'Komentar telah dihapus' : parent.body) : '',
            siblingsText: r.targetType === 'reply'
              ? (siblings ? siblings + ' balasan lain pada topik ini.' : 'Belum ada balasan lain pada topik ini.')
              : '',
            demo: true,
            raw: r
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

      var records = serverBacked ? serverRecords() : demoRecords();
      /* The server counters are database truth (the rows above are capped); a decision keeps them in step. */
      var counts = (serverBacked ? serverCounts() : null) || deriveCounts(records);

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

      /* ---------- demo decisions (fallback dataset only) ---------- */
      function reloadDemo() {
        records = demoRecords();
        counts = deriveCounts(records);
      }

      function demoKeep(record) {
        var list = reports();
        var report = list.filter(function (r) { return r.id === record.raw.id; })[0];
        if (!report || report.status !== 'pending') return;

        report.status = 'kept';
        report.reviewedAt = new Date().toISOString();

        if (!saveReports(list)) { toast('Keputusan belum tersimpan. Coba lagi.'); return; }

        note('Laporan ' + report.id + ' ditutup. Konten tetap ditampilkan.');
        toast('Laporan dipertahankan.');
        reloadDemo();
        reopenIfVisible(record.key);
      }

      function demoRemove(record) {
        var list = reports();
        var report = list.filter(function (r) { return r.id === record.raw.id; })[0];
        if (!report || report.status !== 'pending') return;

        var target = targetOf(report);
        if (!target) { toast('Konten tidak ditemukan.'); return; }

        /* Only the reported target is affected; the rest of the thread stays. */
        if (report.targetType === 'topic') {
          var topicList = topics();
          var topic = topicList.filter(function (t) { return t.id === report.targetId; })[0];
          if (!topic) { toast('Topik tidak ditemukan.'); return; }
          topic.removed = true;
          topic.removedAt = new Date().toISOString();
          if (!saveTopics(topicList)) { toast('Keputusan belum tersimpan. Coba lagi.'); return; }
        } else {
          var replyList = replies();
          var reply = replyList.filter(function (x) { return x.id === report.targetId; })[0];
          if (!reply) { toast('Balasan tidak ditemukan.'); return; }
          reply.removed = true;
          reply.removedAt = new Date().toISOString();
          if (!saveReplies(replyList)) { toast('Keputusan belum tersimpan. Coba lagi.'); return; }
        }

        /* Every pending report for the same target is closed, records stay. */
        var now = new Date().toISOString();
        list.forEach(function (entry) {
          if (entry.targetType === report.targetType && entry.targetId === report.targetId && entry.status === 'pending') {
            entry.status = 'removed';
            entry.reviewedAt = now;
          }
        });

        if (!saveReports(list)) { toast('Keputusan belum tersimpan. Coba lagi.'); return; }

        note('Konten ' + (report.targetType === 'topic' ? 'topik' : 'balasan') + ' ' + report.targetId + ' dihapus dari tampilan publik.');
        toast('Konten dihapus dan laporan ditutup.');
        reloadDemo();
        reopenIfVisible(record.key);
      }

      /* ---------- decisions ---------- */
      function keepReport() {
        if (deciding) return;
        var record = byKey(ui.selectedKey);
        if (!record || record.status !== 'pending') return;

        if (!serverBacked) { demoKeep(record); return; }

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

        if (!serverBacked) { demoRemove(record); return; }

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

      /* ---------- demo data ---------- */
      function hoursAgo(h) { return new Date(Date.now() - h * 3600 * 1000).toISOString(); }

      function ensureDemoTopics() {
        var topicList = topics();
        if (topicList.length) return topicList;

        topicList = [
          { id: 'TPC-2026-101', communityId: 'community-klub-buku', title: 'Novel apa yang menarik untuk dibahas bersama?',
            body: 'Lagi cari novel dengan karakter dan konflik menarik untuk diskusi klub baca bulan ini.',
            authorId: 'USR-DEMO-NADIA', authorName: 'Nadia', createdAt: hoursAgo(30), updatedAt: null, removed: false },
          { id: 'TPC-2026-102', communityId: 'community-klub-buku', title: 'Bagaimana kalian memilih buku berikutnya?',
            body: 'Penasaran bagaimana anggota klub baca menentukan bacaan untuk diskusi bulanan.',
            authorId: 'USR-DEMO-RAKA', authorName: 'Raka', createdAt: hoursAgo(20), updatedAt: null, removed: false },
          { id: 'TPC-2026-103', communityId: 'community-filologi', title: 'E-book naskah kuno: versi digital atau cetak yang lebih nyaman?',
            body: 'Untuk menelaah naskah panjang, saya lebih nyaman membaca e-book karena bisa memperbesar bagian tulisan.',
            authorId: 'USR-DEMO-DINA', authorName: 'Dina', createdAt: hoursAgo(70), updatedAt: null, removed: false },
          { id: 'TPC-2026-105', communityId: 'community-sejarah', title: 'Buku sejarah lokal apa yang paling berkesan tahun ini?',
            body: 'Bagikan satu judul buku sejarah Priangan yang menurutmu paling berkesan.',
            authorId: 'USR-DEMO-RAKA', authorName: 'Raka', createdAt: hoursAgo(26), updatedAt: null, removed: false }
        ];
        saveTopics(topicList);

        var replyList = replies();
        if (!replyList.length) {
          saveReplies([
            { id: 'RPL-2026-201', topicId: 'TPC-2026-101', communityId: 'community-klub-buku',
              body: 'Menurutku novel dengan banyak sudut pandang akan menarik untuk dibahas bersama.',
              authorId: 'USR-DEMO-DINA', authorName: 'Dina', createdAt: hoursAgo(28), updatedAt: null, removed: false },
            { id: 'RPL-2026-205', topicId: 'TPC-2026-105', communityId: 'community-sejarah',
              body: 'Bumi Parahyangan: Jejak Purba cukup berkesan karena menghubungkan bentang alam dengan cerita warga.',
              authorId: 'USR-DEMO-NADIA', authorName: 'Nadia', createdAt: hoursAgo(20), updatedAt: null, removed: false }
          ]);
        }

        return topicList;
      }

      function seedDemoReports() {
        ensureDemoTopics();

        var list = reports();
        var existingIds = list.map(function (r) { return r.id; });
        var seeds = [
          { id: 'DRPT-DEMO-01', targetType: 'topic', targetId: 'TPC-2026-102', communityId: 'community-klub-buku',
            reporterUserId: 'USR-DEMO-NADIA', reasonId: 'spam', reasonLabel: 'Spam atau promosi',
            details: 'Judulnya terasa seperti promosi berulang, bukan pembahasan buku.', createdAt: hoursAgo(5), status: 'pending' },
          { id: 'DRPT-DEMO-02', targetType: 'reply', targetId: 'RPL-2026-201', communityId: 'community-klub-buku',
            reporterUserId: 'USR-DEMO-RAKA', reasonId: 'abuse', reasonLabel: 'Kata kasar atau pelecehan',
            details: 'Balasan menyebut anggota lain dengan kata yang tidak pantas.', createdAt: hoursAgo(3), status: 'pending' }
        ];

        seeds.forEach(function (seed) {
          if (existingIds.indexOf(seed.id) === -1) list.push(seed);
        });

        if (!saveReports(list)) { toast('Contoh laporan tidak dapat dimuat.'); return; }
        note('Contoh laporan demo dimuat. Data ini hanya tersimpan di browser ini.');
        toast('Contoh laporan dimuat.');
        reloadDemo();
        render();
      }

      function clearDemoReports() {
        if (!saveReports([])) { toast('Laporan demo tidak dapat dikosongkan.'); return; }
        note('Semua laporan demo dikosongkan.');
        toast('Laporan demo dikosongkan.');
        reloadDemo();
        render();
      }

      /* ---------- demo menu (hidden once the page is server-backed) ---------- */
      var demoToggle = $('demo-toggle'), demoMenu = $('demo-menu');

      function closeDemo() {
        if (!demoMenu || !demoToggle) return;
        demoMenu.classList.add('hidden');
        demoToggle.setAttribute('aria-expanded', 'false');
      }

      if (serverBacked) {
        /* Real rows are authoritative: the demo scenarios are never offered next to them. */
        if (demoToggle) demoToggle.classList.add('hidden');
        if (demoMenu) demoMenu.classList.add('hidden');
      } else if (demoToggle && demoMenu) {
        demoToggle.addEventListener('click', function () {
          var open = demoMenu.classList.contains('hidden');
          demoMenu.classList.toggle('hidden', !open);
          demoToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        demoMenu.addEventListener('click', function (e) {
          var item = e.target.closest('[data-demo]');
          if (!item) return;
          closeDemo();
          if (item.getAttribute('data-demo') === 'seed') seedDemoReports();
          else clearDemoReports();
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
        if (demoMenu && demoToggle && !demoMenu.contains(e.target) && !demoToggle.contains(e.target)) closeDemo();
      });

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (demoMenu && !demoMenu.classList.contains('hidden')) { closeDemo(); return; }
        closeDrawer();
      });

      render();
    })();});
