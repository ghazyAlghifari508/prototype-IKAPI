// settings - Portal Penerbit
// Ported verbatim from docs/design/prototype-copy/penerbit/pengaturan_profil_desktop.html (inline <script>, 366 lines).
// Only this wrapper is new: module scope, the demo fixture injection and the app route names.
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#b-bank')) return;

    (function () {
      'use strict';

      var $ = function (id) { return document.getElementById(id); };

      /* Real profile/accounts are rendered from the server payload; the demo fixture is a fallback. */
      var SERVER = window.IKAPI_P8_DATA || null;
      var serverBacked = SERVER !== null;
      var endpoints = (SERVER && SERVER.endpoints) || {};

      /* Baseline demo data (from the existing page). */
      var DEMO_PROFILE = {
        name: 'PT Kiblat Buku Utama',
        pic: 'H. Asep Ridwan, M.Hum',
        email: 'redaksi@kiblatbuku.co.id',
        phone: '0812-2145-8890',
        address: 'Jl. Lengkong Besar No. 127, Lengkong, Kota Bandung, Jawa Barat 40261',
        member: '041/JBA/2020'
      };
      var DEMO_BANK = { id: null, bank: 'Bank Central Asia (BCA)', number: '5220394892', holder: 'PT Kiblat Buku Utama' };

      var serverAccounts = (SERVER && SERVER.accounts) || [];

      function primaryAccount(accounts) {
        var primary = accounts.filter(function (a) { return a.is_primary; })[0];
        return primary || accounts[0] || null;
      }
      function bankFromAccount(account) {
        if (!account) return { id: null, bank: '', number: '', holder: '' };
        return {
          id: account.id,
          bank: account.bank_name || account.bank || '',
          number: account.number || '',
          holder: account.holder || ''
        };
      }

      var SAVED_PROFILE = Object.assign({}, DEMO_PROFILE, serverBacked ? (SERVER.profile || {}) : {});
      var SAVED_BANK = serverBacked ? bankFromAccount(primaryAccount(serverAccounts)) : Object.assign({}, DEMO_BANK);

      var savedProfile = Object.assign({}, SAVED_PROFILE);
      var draftProfile = Object.assign({}, SAVED_PROFILE);
      var savedBank = Object.assign({}, SAVED_BANK);
      var draftBank = Object.assign({}, SAVED_BANK);
      var hasBank = serverBacked ? serverAccounts.length > 0 : true;
      var savingProfile = false;
      var savingBank = false;
      var ui = { demo: 'A' };
      var lastTrigger = null;

      /* ---------- helpers ---------- */
      function mask(n) { return n ? '•••• ' + String(n).slice(-4) : '—'; }
      function digits(v) { return String(v).replace(/\D/g, ''); }
      function sameProfile(a, b) {
        return a.name === b.name && a.pic === b.pic && a.phone === b.phone && a.address === b.address;
      }
      function showToast(msg) {
        $('toast-text').textContent = msg;
        $('toast').classList.remove('hidden');
        window.clearTimeout(showToast.t);
        showToast.t = window.setTimeout(function () { $('toast').classList.add('hidden'); }, 2600);
      }
      function setFieldError(name, on, msg) {
        var p = document.querySelector('[data-err="' + name + '"]');
        if (!p) return;
        if (msg) p.textContent = msg;
        p.classList.toggle('hidden', !on);
        var input = $('p-' + name);
        if (input) input.setAttribute('aria-invalid', on ? 'true' : 'false');
      }
      function setBankError(name, on, msg) {
        var p = document.querySelector('[data-berr="' + name + '"]');
        if (!p) return;
        if (msg) p.textContent = msg;
        p.classList.toggle('hidden', !on);
      }

      /* ---------- profile rendering ---------- */
      function paintProfile() {
        $('p-name').value = draftProfile.name;
        $('p-pic').value = draftProfile.pic;
        $('p-email').value = draftProfile.email;
        $('p-phone').value = draftProfile.phone;
        $('p-address').value = draftProfile.address;
        $('p-member').textContent = draftProfile.member || '—';
        paintProfileDirty();
      }

      function paintProfileDirty() {
        var dirty = !sameProfile(draftProfile, savedProfile);
        $('btn-profile-save').disabled = !dirty || savingProfile;
        $('btn-profile-cancel').disabled = !dirty || savingProfile;
        $('profile-dirty-note').classList.toggle('hidden', !dirty);
      }

      function readForm() {
        draftProfile.name = $('p-name').value.trim();
        draftProfile.pic = $('p-pic').value.trim();
        draftProfile.phone = $('p-phone').value.trim();
        draftProfile.address = $('p-address').value.trim();
      }

      function validateProfile() {
        readForm();
        var ok = true;
        if (!draftProfile.name) { setFieldError('name', true); ok = false; } else setFieldError('name', false);
        if (!draftProfile.pic) { setFieldError('pic', true); ok = false; } else setFieldError('pic', false);
        var phoneDigits = digits(draftProfile.phone);
        var phoneOk = phoneDigits.length >= 8 && phoneDigits.length <= 16;
        if (!phoneOk) { setFieldError('phone', true); ok = false; } else setFieldError('phone', false);
        if (!draftProfile.address) { setFieldError('address', true); ok = false; } else setFieldError('address', false);
        paintProfileDirty();
        return ok;
      }

      ['p-name', 'p-pic', 'p-phone', 'p-address'].forEach(function (id) {
        $(id).addEventListener('input', function () {
          readForm();
          paintProfileDirty();
          ['name', 'pic', 'phone', 'address'].forEach(function (n) { setFieldError(n, false); });
        });
      });

      $('profile-form').addEventListener('submit', function (e) {
        e.preventDefault();
        if (savingProfile) return;
        if (!validateProfile()) return;
        if (sameProfile(draftProfile, savedProfile)) return;

        if (serverBacked) { saveProfile(); return; }

        savingProfile = true;
        $('btn-profile-save').disabled = true;
        $('profile-save-label').textContent = 'Menyimpan...';

        window.setTimeout(function () {
          savingProfile = false;
          $('profile-save-label').textContent = 'Simpan Perubahan';
          savedProfile = Object.assign({}, draftProfile);
          paintProfileDirty();
          showToast('Perubahan profil tersimpan pada prototype ini.');
        }, 700);
      });

      function saveProfile() {
        savingProfile = true;
        $('btn-profile-save').disabled = true;
        $('profile-save-label').textContent = 'Menyimpan...';

        requestJson(endpoints.update, {
          method: 'PUT',
          body: {
            publisher_name: draftProfile.name,
            pic_name: draftProfile.pic,
            phone: draftProfile.phone,
            address: draftProfile.address
          }
        })
          .then(function (payload) {
            savingProfile = false;
            $('profile-save-label').textContent = 'Simpan Perubahan';

            var profile = (payload && payload.data && payload.data.profile) || null;
            savedProfile = profile ? Object.assign({}, draftProfile, profile) : Object.assign({}, draftProfile);
            draftProfile = Object.assign({}, savedProfile);
            paintProfile();
            showToast((payload && payload.message) || 'Informasi penerbit tersimpan.');
          })
          .catch(function (error) {
            savingProfile = false;
            $('profile-save-label').textContent = 'Simpan Perubahan';
            applyProfileErrors(error);
            showToast(profileErrorMessage(error));
            paintProfileDirty();
          });
      }

      function applyProfileErrors(error) {
        var errors = (error && error.errors) || {};
        var map = { publisher_name: 'name', pic_name: 'pic', phone: 'phone', address: 'address' };

        Object.keys(map).forEach(function (key) {
          var messages = errors[key];
          setFieldError(map[key], !!(messages && messages.length), messages && messages[0]);
        });
      }

      function profileErrorMessage(error) {
        return (error && error.message) || 'Perubahan profil belum dapat disimpan.';
      }

      $('btn-profile-cancel').addEventListener('click', function () {
        readForm();
        if (sameProfile(draftProfile, savedProfile)) return;
        lastTrigger = $('btn-profile-cancel');
        openModal('modal-unsaved');
      });

      $('btn-discard').addEventListener('click', function () {
        draftProfile = Object.assign({}, savedProfile);
        closeModal('modal-unsaved');
        paintProfile();
        ['name', 'pic', 'phone', 'address'].forEach(function (n) { setFieldError(n, false); });
      });

      document.querySelectorAll('[data-close-unsaved]').forEach(function (el) {
        el.addEventListener('click', function () { closeModal('modal-unsaved'); });
      });

      /* ---------- bank ---------- */
      function paintBank() {
        var showSummary = hasBank;
        $('bank-summary').classList.toggle('hidden', !showSummary);
        $('bank-empty').classList.toggle('hidden', showSummary);
        if (showSummary) {
          $('bank-name').textContent = savedBank.bank;
          $('bank-holder').textContent = savedBank.holder;
          $('bank-masked').textContent = mask(savedBank.number);
        }
      }

      function ensureBankOption(value) {
        if (!value) return;
        var select = $('b-bank');
        var known = Array.prototype.some.call(select.options, function (option) { return option.value === value; });
        if (known) return;
        var option = document.createElement('option');
        option.value = value;
        option.textContent = value;
        select.appendChild(option);
      }

      function openBankForm(mode) {
        draftBank = Object.assign({}, hasBank ? savedBank : { id: null, bank: '', number: '', holder: '' });
        $('bank-form-title').textContent = mode === 'add' ? 'Tambah Rekening Bank' : 'Ubah Rekening Bank';
        ensureBankOption(draftBank.bank);
        $('b-bank').value = draftBank.bank || '';
        $('b-number').value = draftBank.number || '';
        $('b-holder').value = draftBank.holder || '';
        ['bank', 'number', 'holder'].forEach(function (n) { setBankError(n, false); });
        $('bank-form').classList.remove('hidden');
        $('btn-bank-edit').disabled = true;
        $('btn-bank-add') && ($('btn-bank-add').disabled = true);
      }

      function closeBankForm() {
        $('bank-form').classList.add('hidden');
        $('btn-bank-edit').disabled = false;
        if ($('btn-bank-add')) $('btn-bank-add').disabled = false;
      }

      $('btn-bank-edit').addEventListener('click', function () {
        lastTrigger = $('btn-bank-edit');
        openBankForm('edit');
      });
      $('btn-bank-add').addEventListener('click', function () {
        lastTrigger = $('btn-bank-add');
        openBankForm('add');
      });
      $('btn-bank-cancel').addEventListener('click', function () {
        closeBankForm();
        draftBank = Object.assign({}, savedBank);
      });

      $('bank-form').addEventListener('submit', function (e) {
        e.preventDefault();
        var bank = $('b-bank').value;
        var holder = $('b-holder').value.trim();
        var number = digits($('b-number').value);

        var ok = true;
        if (!bank) { setBankError('bank', true); ok = false; } else setBankError('bank', false);
        if (!holder) { setBankError('holder', true); ok = false; } else setBankError('holder', false);
        if (number.length < 8) { setBankError('number', true); ok = false; } else setBankError('number', false);
        if (!ok) return;

        draftBank = { id: draftBank.id || null, bank: bank, number: number, holder: holder };

        $('confirm-old-bank').textContent = hasBank ? savedBank.bank : 'Belum ada rekening';
        $('confirm-old-account').textContent = hasBank ? mask(savedBank.number) : '—';
        $('confirm-new-bank').textContent = bank;
        $('confirm-new-account').textContent = holder + ', ' + mask(number);
        openModal('modal-bank-confirm', lastTrigger || $('btn-bank-review'));
      });

      document.querySelectorAll('[data-close-bank-confirm]').forEach(function (el) {
        el.addEventListener('click', function () { closeModal('modal-bank-confirm'); });
      });

      $('btn-bank-confirm').addEventListener('click', function () {
        if (serverBacked) { saveBankAccount(); return; }

        savedBank = Object.assign({}, draftBank);
        hasBank = true;
        closeModal('modal-bank-confirm');
        closeBankForm();
        paintBank();
        showToast('Perubahan rekening tersimpan pada prototype ini.');
      });

      /* Payout accounts are persisted through the bank-account endpoints that already own them. */
      function saveBankAccount() {
        if (savingBank) return;

        var button = $('btn-bank-confirm');
        var isUpdate = !!draftBank.id;
        var url = isUpdate
          ? String(endpoints.bankUpdate || '').replace('__ID__', draftBank.id)
          : String(endpoints.bankStore || '');

        savingBank = true;
        button.disabled = true;

        requestJson(url, {
          method: isUpdate ? 'PUT' : 'POST',
          body: {
            bank_name: draftBank.bank,
            account_number: draftBank.number,
            account_holder: draftBank.holder,
            is_primary: true
          }
        })
          .then(function (payload) {
            savingBank = false;
            button.disabled = false;

            applyAccounts(payload && payload.data ? payload.data.accounts : null);
            closeModal('modal-bank-confirm');
            closeBankForm();
            paintBank();
            showToast((payload && payload.message) || 'Rekening pencairan tersimpan.');
          })
          .catch(function (error) {
            savingBank = false;
            button.disabled = false;

            closeModal('modal-bank-confirm');
            reopenBankForm();
            applyBankErrors(error);
            showToast((error && error.message) || 'Rekening pencairan belum dapat disimpan.');
          });
      }

      function reopenBankForm() {
        $('bank-form').classList.remove('hidden');
        $('btn-bank-edit').disabled = true;
        if ($('btn-bank-add')) $('btn-bank-add').disabled = true;
      }

      function applyBankErrors(error) {
        var errors = (error && error.errors) || {};
        var map = { bank_name: 'bank', account_number: 'number', account_holder: 'holder' };

        Object.keys(map).forEach(function (key) {
          var messages = errors[key];
          setBankError(map[key], !!(messages && messages.length), messages && messages[0]);
        });
      }

      function applyAccounts(accounts) {
        if (!accounts) return;
        serverAccounts = accounts;
        savedBank = bankFromAccount(primaryAccount(serverAccounts));
        draftBank = Object.assign({}, savedBank);
        hasBank = serverAccounts.length > 0;
      }

      /* ---------- modals ---------- */
      function openModal(id, trigger) {
        lastTrigger = trigger || null;
        $(id).classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        var focusable = $(id).querySelector('button');
        if (focusable) focusable.focus();
      }
      function closeModal(id) {
        $(id).classList.add('hidden');
        document.body.style.overflow = '';
        if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus();
        lastTrigger = null;
      }

      /* ---------- demo states A–H ---------- */
      var demoToggle = $('demo-toggle'), demoMenu = $('demo-menu');
      if (serverBacked) {
        /* Real data is authoritative: the demo affordance is not offered. */
        if (demoToggle) demoToggle.classList.add('hidden');
        if (demoMenu) demoMenu.classList.add('hidden');
      }
      function closeDemo() {
        if (demoMenu) demoMenu.classList.add('hidden');
        if (demoToggle) demoToggle.setAttribute('aria-expanded', 'false');
      }
      function syncDemoMenu() {
        document.querySelectorAll('.demo-item').forEach(function (b) {
          var on = b.getAttribute('data-demo') === ui.demo;
          b.setAttribute('aria-checked', on ? 'true' : 'false');
          b.classList.toggle('bg-soft', on);
          var c = b.querySelector('.demo-check');
          if (c) c.classList.toggle('hidden', !on);
        });
      }

      function applyDemo(s) {
        ui.demo = s;
        savingProfile = false;
        $('profile-save-label').textContent = 'Simpan Perubahan';
        closeModal('modal-unsaved');
        closeModal('modal-bank-confirm');
        closeBankForm();
        $('view-error').classList.add('hidden');
        $('view-main').classList.remove('hidden');

        savedProfile = Object.assign({}, SAVED_PROFILE);
        draftProfile = Object.assign({}, SAVED_PROFILE);
        savedBank = Object.assign({}, SAVED_BANK);
        draftBank = Object.assign({}, SAVED_BANK);
        hasBank = serverBacked ? serverAccounts.length > 0 : true;

        paintProfile();
        paintBank();

        if (s === 'B') {
          hasBank = false;
          paintBank();
        } else if (s === 'C') {
          openBankForm('edit');
        } else if (s === 'D') {
          draftProfile.name = '';
          draftProfile.phone = 'abc';
          draftProfile.address = '';
          paintProfile();
          validateProfile();
        } else if (s === 'E') {
          draftProfile.phone = '0812-2145-8899';
          paintProfile();
          savingProfile = true;
          $('btn-profile-save').disabled = true;
          $('profile-save-label').textContent = 'Menyimpan...';
        } else if (s === 'F') {
          showToast('Perubahan profil tersimpan pada prototype ini.');
        } else if (s === 'G') {
          draftProfile.phone = '0812-2145-8899';
          draftProfile.address = draftProfile.address + ' (revisi)';
          paintProfile();
        } else if (s === 'H') {
          $('view-main').classList.add('hidden');
          $('view-error').classList.remove('hidden');
        }
        syncDemoMenu();
      }

      if (demoToggle) {
        demoToggle.addEventListener('click', function () {
          var open = demoMenu.classList.contains('hidden');
          demoMenu.classList.toggle('hidden', !open);
          demoToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
      }
      if (demoMenu) {
        demoMenu.addEventListener('click', function (e) {
          var btn = e.target.closest('.demo-item');
          if (!btn) return;
          closeDemo();
          applyDemo(btn.getAttribute('data-demo'));
        });
      }

      $('btn-retry').addEventListener('click', function () {
        var btn = $('btn-retry');
        btn.disabled = true;
        window.setTimeout(function () {
          btn.disabled = false;
          $('view-error').classList.add('hidden');
          $('view-main').classList.remove('hidden');
          applyDemo('A');
          showToast(serverBacked ? 'Informasi pengaturan dimuat kembali.' : 'Data ditampilkan kembali menggunakan data demo.');
        }, 700);
      });

      /* ---------- notifications / sidebar / keyboard ---------- */
      var notifBtn = $('btn-notif'), notifPanel = $('notif-panel');
      notifBtn.addEventListener('click', function () {
        var open = notifPanel.classList.contains('hidden');
        notifPanel.classList.toggle('hidden', !open);
        notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });

      document.addEventListener('click', function (e) {
        if (!demoMenu || !demoToggle || (!demoMenu.contains(e.target) && !demoToggle.contains(e.target))) closeDemo();
        if (!notifPanel.contains(e.target) && !notifBtn.contains(e.target)) {
          notifPanel.classList.add('hidden');
          notifBtn.setAttribute('aria-expanded', 'false');
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (!$('modal-bank-confirm').classList.contains('hidden')) { closeModal('modal-bank-confirm'); return; }
        if (!$('modal-unsaved').classList.contains('hidden')) { closeModal('modal-unsaved'); return; }
        closeDemo();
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
      paintProfile();
      paintBank();
      syncDemoMenu();
    })();});
