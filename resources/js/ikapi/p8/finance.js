// finance - Portal Penerbit
// Ported verbatim from docs/design/prototype-copy/penerbit/pendapatan_dan_pencairan_desktop.html (inline <script>, 493 lines).
// Only this wrapper is new: module scope and the app route names.
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#btn-review')) return;

    (function () {
      'use strict';

      var $ = function (id) { return document.getElementById(id); };
      var rupiah = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };
      var MIN_WITHDRAWAL = 100000;
      var VERIFY_THRESHOLD = 5000000;

      /* Real payload injected by publisher.finance. */
      var SERVER = window.IKAPI_P8_DATA || {};
      var endpoints = SERVER.endpoints || {};
      if (Number.isFinite(Number(SERVER.minWithdrawal))) MIN_WITHDRAWAL = Number(SERVER.minWithdrawal);
      if (Number.isFinite(Number(SERVER.verifyThreshold))) VERIFY_THRESHOLD = Number(SERVER.verifyThreshold);

      var state = {
        net: 0,
        available: 0,
        pending: 0,
        reserved: 0,
        withdrawn: 0,
        hasBank: false,
        bankName: '',
        holder: '',
        masked: '',
        accountId: null
      };
      var withdrawals = [];
      var ui = { query: '', filter: 'all', page: 1, pageSize: 5 };
      var submitting = false;

      /* ---------- server payload mapping ---------- */
      function statusCode(status) {
        if (status === 'rejected') return 'gagal';
        if (status === 'completed') return 'selesai';
        return 'proses';
      }

      function maskNumber(number) {
        var digits = String(number == null ? '' : number).replace(/\D/g, '');
        var last = digits.slice(-4);
        return last ? '•••• ' + last : '—';
      }

      function mapWithdrawal(w) {
        return {
          id: w.number || ('WDR-' + w.id),
          rawId: w.id,
          date: w.date || '',
          amount: Number(w.amount) || 0,
          status: statusCode(w.status),
          serverStatus: w.status,
          bank: w.masked || '',
          rejectionReason: w.rejection_reason || '',
          histories: w.histories || []
        };
      }

      /* Initial (and only) paint of real server data. */
      function applyServer() {
        var balances = SERVER.balances || {};
        var accounts = SERVER.bankAccounts || [];

        state.net = Number(balances.net) || 0;
        state.available = Number(balances.available) || 0;
        state.pending = Number(balances.pending) || 0;
        state.reserved = Number(balances.reserved) || 0;
        state.withdrawn = Number(balances.withdrawn) || 0;

        var primary = accounts.filter(function (a) { return a.is_primary; })[0] || accounts[0] || null;
        state.hasBank = !!primary;
        state.accountId = primary ? primary.id : null;
        state.bankName = primary ? (primary.bank_name || primary.bank || '') : '';
        state.holder = primary ? (primary.holder || '') : '';
        state.masked = primary ? maskNumber(primary.number) : '';

        withdrawals = (SERVER.withdrawals || []).map(mapWithdrawal);
      }

      /* Apply a mutation response: balances and history come from the server, never from the browser. */
      function applyServerMutation(payload) {
        var data = (payload && payload.data) || {};

        if (data.balances) {
          state.net = Number(data.balances.net) || 0;
          state.available = Number(data.balances.available) || 0;
          state.pending = Number(data.balances.pending) || 0;
          state.reserved = Number(data.balances.reserved) || 0;
          state.withdrawn = Number(data.balances.withdrawn) || 0;
        }

        if (Array.isArray(data.withdrawals)) {
          withdrawals = data.withdrawals.map(mapWithdrawal);
        }

        return data.withdrawal ? mapWithdrawal(data.withdrawal) : null;
      }

      function errorMessage(error) {
        if (error && error.errors) {
          var keys = Object.keys(error.errors);
          if (keys.length && error.errors[keys[0]] && error.errors[keys[0]].length) {
            return String(error.errors[keys[0]][0]);
          }
        }
        return (error && error.message) ? String(error.message) : 'Permintaan tidak dapat diproses.';
      }

      /* ---------- helpers ---------- */
      function fmtDate(value) {
        if (!value) return '—';
        var d = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(value + 'T00:00:00+07:00') : new Date(value);
        if (isNaN(d.getTime())) return String(value);
        return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(d);
      }
      function note(text) { var el = $('page-note'); el.textContent = text || ''; el.classList.toggle('hidden', !text); }
      function parseAmount(str) { return Number(String(str).replace(/[^\d]/g, '')) || 0; }
      function formatInput(digits) { return digits ? Number(digits).toLocaleString('id-ID') : ''; }
      function statusLabel(s) { return s === 'selesai' ? 'Selesai' : (s === 'proses' ? 'Dalam Proses' : 'Gagal'); }
      function statusClass(s) {
        return s === 'selesai'
          ? 'text-[12px] font-semibold text-[#0F7B4F]'
          : 'text-[12px] font-semibold text-muted';
      }
      function proofText(w) {
        if (w.status === 'gagal') {
          return w.rejectionReason ? 'Pengajuan ditolak: ' + w.rejectionReason : 'Pengajuan ditolak.';
        }
        if (w.status === 'selesai') {
          return 'Dana telah ditransfer ke rekening tujuan.';
        }
        return 'Belum tersedia selama pengajuan masih diproses.';
      }

      /* ---------- KPI + bank ---------- */
      function paintSummary() {
        $('kpi-net').textContent = rupiah(state.net);
        $('kpi-available').textContent = rupiah(state.available);
        $('kpi-pending').textContent = rupiah(state.pending);

        var bankCard = $('bank-card-active');
        var bankLines = bankCard ? bankCard.querySelectorAll('p') : [];
        if (bankLines[0]) bankLines[0].textContent = state.bankName || '—';
        if (bankLines[1]) bankLines[1].textContent = state.holder || '—';
        if (bankLines[2]) bankLines[2].textContent = state.masked || '—';

        $('bank-card-active').classList.toggle('hidden', !state.hasBank);
        $('bank-card-empty').classList.toggle('hidden', state.hasBank);
        $('bank-summary').textContent = state.hasBank ? state.bankName + ', ' + state.holder + ', ' + state.masked : '';
        $('bank-empty').classList.toggle('hidden', state.hasBank);
        $('bank-summary').classList.toggle('hidden', !state.hasBank);

        /* Withdrawal is blocked while no bank account is registered. */
        var blocked = !state.hasBank;
        $('btn-review').disabled = blocked;
        $('btn-review').classList.toggle('opacity-60', blocked);
        $('btn-review').classList.toggle('cursor-not-allowed', blocked);
        $('input-nominal').disabled = blocked;
        $('input-nominal').classList.toggle('bg-neutral', blocked);
        $('confirm-check').disabled = blocked;
      }

      /* ---------- history ---------- */
      function filteredWithdrawals() {
        var q = ui.query.trim().toLowerCase();
        return withdrawals.filter(function (w) {
          var okSearch = !q || w.id.toLowerCase().indexOf(q) !== -1;
          var okStatus = ui.filter === 'all' || w.status === ui.filter;
          return okSearch && okStatus;
        });
      }

      function renderHistory() {
        var list = filteredWithdrawals();
        var pages = Math.max(1, Math.ceil(list.length / ui.pageSize));
        if (ui.page > pages) ui.page = pages;
        var start = (ui.page - 1) * ui.pageSize;
        var visible = list.slice(start, start + ui.pageSize);

        var tbody = $('history-rows');
        tbody.innerHTML = '';

        visible.forEach(function (w) {
          var tr = document.createElement('tr');
          tr.className = 'border-b border-divider transition-colors hover:bg-soft';

          var tdId = document.createElement('td');
          tdId.className = 'px-5 py-3.5 lg:px-6';
          var idEl = document.createElement('span');
          idEl.className = 'num block font-semibold text-ink';
          idEl.textContent = w.id;
          var dateEl = document.createElement('span');
          dateEl.className = 'block text-[12px] text-muted';
          dateEl.textContent = fmtDate(w.date);
          tdId.appendChild(idEl);
          tdId.appendChild(dateEl);

          var tdAmount = document.createElement('td');
          tdAmount.className = 'num whitespace-nowrap px-4 py-3.5 text-right font-semibold text-ink';
          tdAmount.textContent = rupiah(w.amount);

          var tdBank = document.createElement('td');
          tdBank.className = 'num px-4 py-3.5 text-muted';
          tdBank.textContent = state.hasBank ? (w.bank || state.masked) : '—';

          var tdStatus = document.createElement('td');
          tdStatus.className = 'px-4 py-3.5';
          var chip = document.createElement('span');
          chip.className = statusClass(w.status);
          chip.textContent = statusLabel(w.status);
          tdStatus.appendChild(chip);

          var tdAction = document.createElement('td');
          tdAction.className = 'px-4 py-3.5 pr-5 text-right lg:pr-6';
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'focus-ring grid h-8 w-8 place-items-center rounded-lg text-muted transition-colors hover:bg-neutral hover:text-ink';
          btn.setAttribute('aria-label', 'Lihat detail pengajuan ' + w.id);
          btn.setAttribute('data-detail', w.id);
          btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">visibility</span>';
          tdAction.appendChild(btn);

          tr.appendChild(tdId); tr.appendChild(tdAmount); tr.appendChild(tdBank); tr.appendChild(tdStatus); tr.appendChild(tdAction);
          tbody.appendChild(tr);
        });

        var empty = list.length === 0;
        $('history-empty').classList.toggle('hidden', !empty);
        tbody.closest('table').classList.toggle('hidden', empty);
        $('history-count').textContent = 'Menampilkan ' + visible.length + ' dari ' + list.length + ' pengajuan';
        $('page-current').textContent = String(ui.page);
        $('page-prev').disabled = ui.page <= 1;
        $('page-next').disabled = ui.page >= pages;
      }

      /* ---------- validation ---------- */
      function showNominalError(msg) {
        var el = $('nominal-error');
        el.textContent = msg || '';
        el.classList.toggle('hidden', !msg);
        $('input-nominal').setAttribute('aria-invalid', msg ? 'true' : 'false');
      }

      function validate() {
        var amount = parseAmount($('input-nominal').value);
        showNominalError('');
        $('confirm-error').classList.add('hidden');

        if (!state.hasBank) { note('Rekening bank belum terdaftar. Tambahkan rekening pada Pengaturan Profil.'); return null; }
        if (!amount) { showNominalError('Nominal pencairan wajib diisi.'); $('input-nominal').focus(); return null; }
        if (amount < MIN_WITHDRAWAL) { showNominalError('Minimum pencairan ' + rupiah(MIN_WITHDRAWAL) + '.'); $('input-nominal').focus(); return null; }
        if (amount > state.available) { showNominalError('Nominal melebihi saldo tersedia.'); $('input-nominal').focus(); return null; }
        if (!$('confirm-check').checked) { $('confirm-error').classList.remove('hidden'); $('confirm-check').focus(); return null; }
        if (submitting) return null;

        if (amount > VERIFY_THRESHOLD) {
          note('Pengajuan di atas ' + rupiah(VERIFY_THRESHOLD) + ' akan diverifikasi tambahan sebelum diproses.');
        } else {
          note('');
        }
        return amount;
      }

      /* ---------- modals ---------- */
      var lastTrigger = null;

      function openModal(id, trigger) {
        lastTrigger = trigger || null;
        $(id).classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        var focusable = $(id).querySelector('input, button');
        if (focusable) focusable.focus();
      }
      function closeModal(id) {
        $(id).classList.add('hidden');
        document.body.style.overflow = '';
        if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus();
        lastTrigger = null;
      }

      /* ---------- nominal input ---------- */
      $('input-nominal').addEventListener('input', function (e) {
        var digits = e.target.value.replace(/[^\d]/g, '');
        e.target.value = formatInput(digits);
        showNominalError('');
      });

      /* ---------- review -> confirm -> submit ---------- */
      function paintConfirm(amount) {
        $('confirm-amount').textContent = rupiah(amount);
        $('confirm-bank').textContent = state.bankName + ' ' + state.masked;
        var cells = document.querySelectorAll('#modal-confirm dd');
        if (cells[2]) cells[2].textContent = state.holder || '—';
      }

      $('withdraw-form').addEventListener('submit', function (e) {
        e.preventDefault();
        if (submitting) return;
        var amount = validate();
        if (!amount) return;
        paintConfirm(amount);
        openModal('modal-confirm', $('btn-review'));
      });

      document.querySelectorAll('[data-close-confirm]').forEach(function (el) {
        el.addEventListener('click', function () { closeModal('modal-confirm'); });
      });

      $('btn-submit').addEventListener('click', function () {
        if (submitting) return;
        /* Re-validate at final submit: never trust the earlier pass. */
        var amount = parseAmount($('input-nominal').value);
        if (!amount || amount < MIN_WITHDRAWAL || amount > state.available || !state.hasBank) {
          closeModal('modal-confirm');
          showNominalError('Periksa kembali nominal pencairan.');
          return;
        }

        /* The backend is authoritative, nothing is claimed before it answers. */
        submitting = true;
        var submitBtn = $('btn-submit');
        submitBtn.disabled = true;
        $('submit-label').textContent = 'Memproses...';
        showNominalError('');

        requestJson(endpoints.store, {
          method: 'POST',
          body: { amount: amount, bank_account_id: state.accountId }
        })
          .then(function (payload) {
            var created = applyServerMutation(payload);
            ui.page = 1;
            closeModal('modal-confirm');
            $('success-number').textContent = created ? created.id : '-';
            $('success-amount').textContent = rupiah(amount);
            openModal('modal-success', $('btn-review'));
            $('input-nominal').value = '';
            $('confirm-check').checked = false;
            note((payload && payload.message) || 'Pengajuan pencairan diterima.');
            paintSummary();
            renderHistory();
          })
          .catch(function (error) {
            var message = errorMessage(error);
            closeModal('modal-confirm');
            showNominalError(message);
            note(message);
          })
          .finally(function () {
            submitting = false;
            submitBtn.disabled = false;
            $('submit-label').textContent = 'Ajukan Pencairan';
          });
      });

      document.querySelectorAll('[data-close-success]').forEach(function (el) {
        el.addEventListener('click', function () { closeModal('modal-success'); });
      });

      /* ---------- detail ---------- */
      document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-detail]');
        if (!btn) return;
        var id = btn.getAttribute('data-detail');
        var w = withdrawals.filter(function (x) { return x.id === id; })[0];
        if (!w) return;
        $('detail-number').textContent = w.id;
        $('detail-status').textContent = statusLabel(w.status);
        $('detail-date').textContent = fmtDate(w.date);
        $('detail-amount').textContent = rupiah(w.amount);
        $('detail-bank').textContent = state.hasBank ? state.bankName + ' ' + (w.bank || state.masked) : '—';
        $('detail-proof').textContent = proofText(w);
        openModal('modal-detail', btn);
      });

      document.querySelectorAll('[data-close-detail]').forEach(function (el) {
        el.addEventListener('click', function () { closeModal('modal-detail'); });
      });

      /* ---------- search / filter / pagination ---------- */
      $('history-search').addEventListener('input', function (e) {
        ui.query = e.target.value;
        ui.page = 1;
        renderHistory();
      });
      $('history-filter').addEventListener('change', function (e) {
        ui.filter = e.target.value;
        ui.page = 1;
        renderHistory();
      });
      $('btn-reset-filter').addEventListener('click', function () {
        ui.query = '';
        ui.filter = 'all';
        ui.page = 1;
        $('history-search').value = '';
        $('history-filter').value = 'all';
        renderHistory();
      });
      $('page-prev').addEventListener('click', function () { if (ui.page > 1) { ui.page--; renderHistory(); } });
      $('page-next').addEventListener('click', function () { ui.page++; renderHistory(); });

      /* ---------- export (real CSV from the data in this page) ---------- */
      $('btn-export').addEventListener('click', function () {
        var rows = [['No. Pengajuan', 'Tanggal', 'Nominal', 'Rekening', 'Status']];
        withdrawals.forEach(function (w) {
          rows.push([w.id, w.date, w.amount, w.bank || (state.hasBank ? state.masked : '-'), statusLabel(w.status)]);
        });
        rows.push([]);
        rows.push(['Total Pendapatan Neto', '', state.net]);
        rows.push(['Saldo Tersedia', '', state.available]);
        rows.push(['Dalam Proses Transfer', '', state.pending]);

        var csv = rows.map(function (r) { return r.join(';'); }).join('\r\n');
        var blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'rekap-royalti-ikapi.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        note('Rekap CSV dibuat dari data pada halaman ini.');
      });

      /* ---------- notifications / sidebar / keyboard ---------- */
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
        if (!$('modal-confirm').classList.contains('hidden')) { closeModal('modal-confirm'); return; }
        if (!$('modal-success').classList.contains('hidden')) { closeModal('modal-success'); return; }
        if (!$('modal-detail').classList.contains('hidden')) { closeModal('modal-detail'); return; }
        notifPanel.classList.add('hidden');
        notifBtn.setAttribute('aria-expanded', 'false');
        closeSidebar();
      });

      var sidebar = $('publisher-sidebar'), scrim = $('sidebar-scrim'), toggle = $('sidebar-toggle');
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

      /* ---------- init ---------- */
      applyServer();
      paintSummary();
      renderHistory();
    })();});
