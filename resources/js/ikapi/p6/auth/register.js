// daftar_akun_register_desktop
// Registration page behaviour. The forms are real: they POST to /daftar (buyer) and /daftar/penerbit
// (publisher application) and the server is the authority on validation, account creation and redirects.
// This module only adds: role tabs, the publisher 3-step wizard, the same checks the server enforces (so mistakes
// are caught before a round trip), busy state, and the IKAPI member-number suggestion list.
import { onReady } from '../../shared.js';
import { initRoleTabs, playRoleSwap } from '../../shared/role-tabs.js';

onReady(function () {
    const buyerForm = document.querySelector('#buyer-form');
    if (!buyerForm) return;

    const $ = (id) => document.getElementById(id);
    const root = $('register-root');
    const publisherForm = $('publisher-form');

    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const PHONE_RE = /^(?:\+62|62|0)[0-9]{8,13}$/;
    const PHONE_MESSAGE = 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx atau +62xxxxxxxxxx.';
    const PASSWORD_MESSAGE = 'Kata sandi minimal 8 karakter, kombinasi huruf dan angka.';
    const STEP_TITLES = { 1: 'Informasi Penerbit', 2: 'Penanggung Jawab', 3: 'Keamanan Akun' };

    let role = 'buyer';
    let step = 1;
    let busy = false;

    /* ---------- banners & field errors ---------- */
    function showErr(name, on, message) {
        const el = document.querySelector('[data-err="' + name + '"]');
        if (!el) return;
        if (on && message) el.textContent = message;
        el.classList.toggle('hidden', !on);
        const input = fieldFor(name);
        if (input) {
            input.classList.toggle('border-red-300', !!on);
            input.classList.toggle('border-border-subtle', !on);
            if (on) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
        }
    }
    function fieldFor(name) {
        const map = {
            fullName: 'fullName', buyerEmail: 'buyerEmail', buyerPhone: 'buyerPhone', buyerPassword: 'buyerPassword',
            buyerPasswordConfirm: 'buyerPasswordConfirm', buyerTerms: 'buyerTerms',
            pubName: 'pubName', pubMember: 'pubMember', pubAddress: 'pubAddress', pubPic: 'pubPic', pubEmail: 'pubEmail',
            pubPhone: 'pubPhone', pubPassword: 'pubPassword', pubPasswordConfirm: 'pubPasswordConfirm', pubTerms: 'pubTerms',
        };
        return map[name] ? $(map[name]) : null;
    }
    function showBanner(title) {
        $('error-title').textContent = title;
        $('validation-banner').classList.remove('hidden');
        $('validation-banner').classList.add('flex');
    }
    function hideBanner() {
        $('validation-banner').classList.add('hidden');
        $('validation-banner').classList.remove('flex');
    }
    function showInfo(text) {
        $('info-text').textContent = text;
        $('info-banner').classList.remove('hidden');
        $('info-banner').classList.add('flex');
    }
    function hideInfo() {
        $('info-banner').classList.add('hidden');
        $('info-banner').classList.remove('flex');
    }
    /* Prototype markup calls these from inline handlers; ES modules are scoped, so publish them. */
    window.hideBanner = hideBanner;
    window.hideInfo = hideInfo;

    function focusFirstInvalid(names) {
        for (const name of names) {
            const input = fieldFor(name);
            if (input && !input.closest('.hidden')) { input.focus(); return; }
        }
    }

    /* ---------- busy state ---------- */
    function setBuyerBusy(on) {
        busy = on;
        const btn = $('buyer-submit');
        btn.disabled = on;
        btn.setAttribute('aria-busy', on ? 'true' : 'false');
        btn.querySelector('[data-btn-label]').textContent = on ? 'Mendaftarkan...' : 'Daftar';
        const icon = btn.querySelector('[data-btn-icon]');
        icon.textContent = on ? 'progress_activity' : 'arrow_forward';
        icon.classList.toggle('animate-spin', on);
    }
    function setPublisherBusy(on) {
        busy = on;
        const btn = $('pub-submit');
        btn.disabled = on;
        btn.setAttribute('aria-busy', on ? 'true' : 'false');
        $('pub-submit-label').textContent = on ? 'Mengirim pengajuan...' : 'Ajukan Pendaftaran';
        $('pub-submit-icon').textContent = on ? 'progress_activity' : 'send';
        $('pub-submit-icon').classList.toggle('animate-spin', on);
    }
    /* Coming back through the browser history must not leave a dead, disabled button. */
    window.addEventListener('pageshow', function () {
        if (busy) { setBuyerBusy(false); setPublisherBusy(false); }
    });

    /* ---------- role switch ---------- */
    /* The white highlight is the sliding indicator, so the active tab only changes colour and weight. */
    const tabs = initRoleTabs(document.querySelector('[data-role-tabs]'));

    function paintTab(btn, active) {
        btn.className = 'role-tab focus-ring flex-1 rounded-lg px-3 py-2 text-[13px] ' +
            (active ? 'font-bold text-primary' : 'font-semibold text-ink-muted hover:text-ink-body');
    }

    function setRole(next, opts) {
        const previous = role;
        role = next === 'publisher' ? 'publisher' : 'buyer';
        const isBuyer = role === 'buyer';

        $('auth-heading').textContent = isBuyer ? 'Buat Akun' : 'Daftar sebagai Penerbit';
        $('auth-description').textContent = isBuyer
            ? 'Daftar untuk membeli dan membaca e-book di IKAPI Store.'
            : 'Lengkapi data penerbit dalam tiga langkah.';
        $('switch-text').textContent = isBuyer ? 'Sudah punya akun?' : 'Sudah punya akun penerbit?';
        $('switch-link').textContent = 'Masuk';
        $('switch-link').setAttribute('href', '/masuk?role=' + role);
        $('google-block').classList.toggle('hidden', !isBuyer);
        buyerForm.classList.toggle('hidden', !isBuyer);
        publisherForm.classList.toggle('hidden', isBuyer);

        $('tab-buyer').setAttribute('aria-selected', isBuyer ? 'true' : 'false');
        $('tab-publisher').setAttribute('aria-selected', isBuyer ? 'false' : 'true');
        paintTab($('tab-buyer'), isBuyer);
        paintTab($('tab-publisher'), !isBuyer);

        if (!(opts && opts.keepBanners)) {
            hideBanner();
            hideInfo();
        }

        const url = new URL(window.location.href);
        url.searchParams.set('role', role);
        window.history.replaceState({}, '', url);

        if (opts && opts.animate && previous !== role) {
            tabs.move();
            playRoleSwap([
                $('auth-heading').parentElement,
                isBuyer ? buyerForm : publisherForm,
                isBuyer ? $('google-block') : null,
                $('switch-text').parentElement
            ], isBuyer ? -1 : 1);
        }
    }

    $('tab-buyer').addEventListener('click', function () { setRole('buyer', { animate: true }); });
    $('tab-publisher').addEventListener('click', function () { setRole('publisher', { animate: true }); });

    /* ---------- password visibility ---------- */
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = $(btn.getAttribute('data-toggle-pw'));
            const icon = btn.querySelector('.material-symbols-outlined');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.textContent = show ? 'visibility_off' : 'visibility';
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    /* ---------- shared field checks (mirror the server rules) ---------- */
    const normalizePhone = (v) => v.replace(/[\s().\-]+/g, '');
    const passwordOk = (v) => v.length >= 8 && /[A-Za-z]/.test(v) && /[0-9]/.test(v);

    /* ---------- buyer registration ---------- */
    buyerForm.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); return; }

        const name = $('fullName').value.trim();
        const email = $('buyerEmail').value.trim();
        const phone = normalizePhone($('buyerPhone').value.trim());
        const pw = $('buyerPassword').value;
        const pw2 = $('buyerPasswordConfirm').value;
        const terms = $('buyerTerms').checked;

        const checks = [
            ['fullName', name.length < 2, name === '' ? 'Nama lengkap wajib diisi.' : 'Nama lengkap minimal 2 karakter.'],
            ['buyerEmail', !EMAIL_RE.test(email), email === '' ? 'Alamat email wajib diisi.' : 'Masukkan format email yang benar.'],
            ['buyerPhone', !PHONE_RE.test(phone), phone === '' ? 'Nomor WhatsApp / HP wajib diisi.' : PHONE_MESSAGE],
            ['buyerPassword', !passwordOk(pw), pw === '' ? 'Kata sandi wajib diisi.' : PASSWORD_MESSAGE],
            ['buyerPasswordConfirm', pw2 !== pw, 'Konfirmasi kata sandi tidak sama.'],
            ['buyerTerms', !terms, 'Persetujuan ketentuan wajib dicentang.'],
        ];
        const failed = [];
        checks.forEach(function (c) { showErr(c[0], c[1], c[2]); if (c[1]) failed.push(c[0]); });

        if (failed.length) {
            e.preventDefault();
            showBanner('Periksa kembali formulir. Beberapa kolom perlu diperbaiki.');
            focusFirstInvalid(failed);
            return;
        }

        hideBanner();
        setBuyerBusy(true); // native submit continues; the server validates again and redirects
    });

    ['fullName', 'buyerEmail', 'buyerPhone', 'buyerPassword', 'buyerPasswordConfirm'].forEach(function (id) {
        $(id).addEventListener('input', function () { showErr(id, false); });
    });
    $('buyerTerms').addEventListener('change', function () { showErr('buyerTerms', false); });

    /* ---------- publisher wizard ---------- */
    function showStep(n) {
        step = n;
        publisherForm.querySelectorAll('[data-step]').forEach(function (el) {
            el.classList.toggle('hidden', Number(el.getAttribute('data-step')) !== n);
        });
        document.querySelectorAll('#step-track [data-step-bar]').forEach(function (bar) {
            const i = Number(bar.getAttribute('data-step-bar'));
            /* A segment fills only after its step is completed, so step 1 starts empty. */
            bar.className = 'h-1.5 flex-1 rounded-full ' + (i < n ? 'bg-primary' : 'bg-surface-neutral');
        });
        $('step-label').textContent = 'Langkah ' + n + ' dari 3';
        $('step-title').textContent = STEP_TITLES[n];
        $('step-track').setAttribute('aria-valuenow', String(n));
        $('pub-back').classList.toggle('hidden', n === 1);
        $('pub-back').classList.toggle('flex', n !== 1);
        $('pub-next').classList.toggle('hidden', n === 3);
        $('pub-next').classList.toggle('flex', n !== 3);
        $('pub-submit').classList.toggle('hidden', n !== 3);
        $('pub-submit').classList.toggle('flex', n === 3);
    }

    /* Returns the list of failing field keys for the step (and paints their errors). Step 1 is async because the
       member number is checked against the registry. */
    async function validateStep(n) {
        const failed = [];
        const flag = function (key, bad, message) { showErr(key, bad, message); if (bad) failed.push(key); };

        if (n === 1) {
            const name = $('pubName').value.trim();
            const address = $('pubAddress').value.trim();
            flag('pubName', name.length < 3, name === '' ? 'Nama penerbit wajib diisi.' : 'Nama penerbit minimal 3 karakter.');
            flag('pubAddress', address.length < 10, address === '' ? 'Alamat penerbit wajib diisi.' : 'Alamat penerbit terlalu singkat. Tulis alamat lengkap dengan kota dan kode pos.');

            const memberProblem = await checkMember();
            flag('pubMember', memberProblem !== null, memberProblem || '');
        } else if (n === 2) {
            const pic = $('pubPic').value.trim();
            const mail = $('pubEmail').value.trim();
            const tel = normalizePhone($('pubPhone').value.trim());
            flag('pubPic', pic.length < 2, pic === '' ? 'Nama penanggung jawab wajib diisi.' : 'Nama penanggung jawab minimal 2 karakter.');
            flag('pubEmail', !EMAIL_RE.test(mail), mail === '' ? 'Email kantor / redaksi wajib diisi.' : 'Masukkan format email yang benar.');
            flag('pubPhone', !PHONE_RE.test(tel), tel === '' ? 'Nomor WhatsApp / HP wajib diisi.' : PHONE_MESSAGE);
        } else {
            const pw = $('pubPassword').value;
            const pw2 = $('pubPasswordConfirm').value;
            flag('pubPassword', !passwordOk(pw), pw === '' ? 'Kata sandi wajib diisi.' : PASSWORD_MESSAGE);
            flag('pubPasswordConfirm', pw2 !== pw, 'Konfirmasi kata sandi tidak sama.');
            flag('pubTerms', !$('pubTerms').checked, 'Persetujuan ketentuan wajib dicentang.');
        }

        if (failed.length) {
            showBanner('Lengkapi kolom yang ditandai sebelum melanjutkan.');
            focusFirstInvalid(failed);
        } else {
            hideBanner();
        }
        return failed;
    }

    async function goNext() {
        if (busy) return;
        const next = $('pub-next');
        next.disabled = true;
        try {
            const failed = await validateStep(step);
            if (failed.length === 0 && step < 3) showStep(step + 1);
        } finally {
            next.disabled = false;
        }
    }

    $('pub-next').addEventListener('click', goNext);
    $('pub-back').addEventListener('click', function () { if (step > 1) { hideBanner(); showStep(step - 1); } });

    publisherForm.addEventListener('submit', async function (e) {
        if (busy) { e.preventDefault(); return; }

        /* Enter inside an earlier step behaves like "Lanjutkan"; only the last step submits. */
        if (step < 3) { e.preventDefault(); goNext(); return; }

        /* Validate every step so a problem in an earlier step is not silently posted. */
        e.preventDefault();
        setPublisherBusy(true);
        let firstBad = 0;
        for (let n = 1; n <= 3; n++) {
            const failed = await validateStep(n);
            if (failed.length && !firstBad) firstBad = n;
        }
        if (firstBad) {
            setPublisherBusy(false);
            showStep(firstBad);
            await validateStep(firstBad);
            return;
        }
        publisherForm.submit(); // programmatic submit does not re-fire this handler
    });

    ['pubName', 'pubAddress', 'pubPic', 'pubEmail', 'pubPhone', 'pubPassword', 'pubPasswordConfirm'].forEach(function (id) {
        $(id).addEventListener('input', function () { showErr(id, false); });
    });
    $('pubTerms').addEventListener('change', function () { showErr('pubTerms', false); });

    /* ---------- IKAPI member number suggestions (combobox) ---------- */
    const memberInput = $('pubMember');
    const memberList = $('pubMemberList');
    const memberStatus = $('pubMemberStatus');
    const searchUrl = root ? root.getAttribute('data-member-search-url') : null;
    const memberState = { items: [], active: -1, verified: null, controller: null, timer: null };

    const canon = (v) => v.replace(/\s+/g, '').toUpperCase();

    function setStatus(text) {
        memberStatus.textContent = '';
        if (text) {
            const icon = document.createElement('span');
            icon.className = 'material-symbols-outlined text-[16px]';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = 'check_circle';
            memberStatus.append(icon, document.createTextNode(' ' + text));
        }
        memberStatus.classList.toggle('hidden', !text);
        memberStatus.classList.toggle('flex', !!text);
    }

    function closeList() {
        memberList.classList.add('hidden');
        memberInput.setAttribute('aria-expanded', 'false');
        memberInput.removeAttribute('aria-activedescendant');
        memberState.active = -1;
    }

    function setActive(index) {
        memberState.active = index;
        memberList.querySelectorAll('[role="option"]').forEach(function (li, i) {
            const on = i === index;
            li.setAttribute('aria-selected', on ? 'true' : 'false');
            li.classList.toggle('bg-surface-soft', on);
            if (on) {
                memberInput.setAttribute('aria-activedescendant', li.id);
                li.scrollIntoView({ block: 'nearest' });
            }
        });
        if (index < 0) memberInput.removeAttribute('aria-activedescendant');
    }

    function openList() {
        memberList.classList.remove('hidden');
        memberInput.setAttribute('aria-expanded', 'true');
    }

    function messageRow(text) {
        const li = document.createElement('li');
        li.setAttribute('role', 'presentation');
        li.className = 'px-4 py-2.5 text-[13px] text-ink-muted';
        li.textContent = text;
        return li;
    }

    function renderItems(items) {
        memberState.items = items;
        memberList.textContent = '';

        if (items.length === 0) {
            memberList.appendChild(messageRow('Nomor anggota tidak ditemukan di data keanggotaan IKAPI.'));
            openList();
            return;
        }

        items.forEach(function (item, i) {
            const li = document.createElement('li');
            li.id = 'pubMember-opt-' + i;
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', 'false');
            li.setAttribute('aria-disabled', item.available ? 'false' : 'true');
            li.className = 'flex items-start justify-between gap-3 px-4 py-2.5 text-left ' +
                (item.available ? 'cursor-pointer hover:bg-surface-soft' : 'cursor-not-allowed opacity-60');

            const main = document.createElement('span');
            main.className = 'min-w-0';
            const number = document.createElement('span');
            number.className = 'block text-[13.5px] font-bold text-ink-body';
            number.textContent = item.member_number;
            const label = document.createElement('span');
            label.className = 'block truncate text-[12.5px] text-ink-muted';
            label.textContent = item.publisher_name + (item.city ? ' · ' + item.city : '');
            main.append(number, label);
            li.appendChild(main);

            if (!item.available) {
                const badge = document.createElement('span');
                badge.className = 'shrink-0 rounded-md bg-surface-neutral px-2 py-0.5 text-[11px] font-semibold text-ink-muted';
                badge.textContent = 'Sudah terdaftar';
                li.appendChild(badge);
            }

            /* mousedown (not click) so the input does not blur and close the list first. */
            li.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                if (item.available) selectItem(item);
            });
            li.addEventListener('mousemove', function () { if (item.available) setActive(i); });
            memberList.appendChild(li);
        });
        openList();
        setActive(items.findIndex((it) => it.available));
    }

    function selectItem(item) {
        memberInput.value = item.member_number;
        memberState.verified = item;
        showErr('pubMember', false);
        setStatus('Anggota IKAPI terdaftar: ' + item.publisher_name);
        if ($('pubName').value.trim() === '') $('pubName').value = item.publisher_name;
        closeList();
    }

    async function fetchMembers(q) {
        if (!searchUrl) return [];
        if (memberState.controller) memberState.controller.abort();
        memberState.controller = new AbortController();

        const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: memberState.controller.signal,
        });
        if (res.status === 429) throw new Error('rate');
        if (!res.ok) throw new Error('http');
        const body = await res.json();
        return Array.isArray(body.data) ? body.data : [];
    }

    memberInput.addEventListener('input', function () {
        const value = memberInput.value.trim();
        showErr('pubMember', false);
        setStatus('');
        if (memberState.verified && canon(memberState.verified.member_number) !== canon(value)) memberState.verified = null;

        window.clearTimeout(memberState.timer);
        if (value.length < 2) { closeList(); return; }

        memberState.timer = window.setTimeout(async function () {
            try {
                renderItems(await fetchMembers(value));
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                memberList.textContent = '';
                memberList.appendChild(messageRow(err && err.message === 'rate'
                    ? 'Terlalu banyak pencarian. Tunggu sebentar lalu coba lagi.'
                    : 'Saran tidak dapat dimuat. Periksa koneksi lalu coba lagi.'));
                openList();
            }
        }, 250);
    });

    memberInput.addEventListener('keydown', function (e) {
        const open = !memberList.classList.contains('hidden');
        const options = memberState.items;

        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!open || options.length === 0) return;
            e.preventDefault();
            const dir = e.key === 'ArrowDown' ? 1 : -1;
            let i = memberState.active;
            for (let n = 0; n < options.length; n++) {
                i = (i + dir + options.length) % options.length;
                if (options[i].available) { setActive(i); break; }
            }
        } else if (e.key === 'Enter') {
            if (open && memberState.active >= 0 && options[memberState.active]) {
                e.preventDefault();
                selectItem(options[memberState.active]);
            }
        } else if (e.key === 'Escape') {
            if (open) { e.preventDefault(); closeList(); }
        }
    });

    memberInput.addEventListener('blur', function () { window.setTimeout(closeList, 120); });
    memberInput.addEventListener('focus', function () {
        if (memberState.items.length && memberInput.value.trim().length >= 2 && !memberState.verified) openList();
    });

    /* Returns null when the typed number is a known, still available member; otherwise the message to show. */
    async function checkMember() {
        const value = memberInput.value.trim();
        if (value === '') return 'Nomor anggota IKAPI wajib diisi.';
        if (memberState.verified && canon(memberState.verified.member_number) === canon(value)) return null;

        try {
            const found = (await fetchMembers(value)).find((m) => canon(m.member_number) === canon(value));
            if (!found) return 'Nomor anggota IKAPI tidak ditemukan di data keanggotaan. Pilih dari daftar saran.';
            if (!found.available) return 'Nomor anggota IKAPI ini sudah digunakan pada pendaftaran penerbit lain.';
            selectItem(found);
            return null;
        } catch (err) {
            if (err && err.name === 'AbortError') return 'Pemeriksaan nomor anggota dibatalkan. Coba lagi.';
            return 'Nomor anggota belum dapat diperiksa. Periksa koneksi lalu coba lagi.';
        }
    }

    /* ---------- init ---------- */
    const params = new URLSearchParams(window.location.search);
    const initial = (root && root.getAttribute('data-initial-role')) || params.get('role');
    const serverErrors = document.querySelector('#validation-banner:not(.hidden)') !== null;

    setRole(initial === 'publisher' ? 'publisher' : 'buyer', { keepBanners: serverErrors });
    showStep(1);

    /* After a rejected publisher submit, reopen the first step that has a server error. */
    if (role === 'publisher' && serverErrors) {
        const bad = publisherForm.querySelector('[data-step] [data-err]:not(.hidden)');
        if (bad) {
            const stepEl = bad.closest('[data-step]');
            showStep(Number(stepEl.getAttribute('data-step')));
            const input = stepEl.querySelector('input.border-red-300, textarea.border-red-300');
            if (input) input.focus();
        }
        if (memberInput.value.trim() !== '' && !publisherForm.querySelector('[data-err="pubMember"]:not(.hidden)')) {
            checkMember(); // restore the verified marker for a number that was already valid
        }
    } else if (role === 'buyer' && serverErrors) {
        const input = buyerForm.querySelector('input.border-red-300');
        if (input) input.focus();
    }
});
