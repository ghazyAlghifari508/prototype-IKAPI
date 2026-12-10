// akun_saya_profil_dropdown_navigasi_desktop
// Buyer profile form behaviour. The form is real (PUT /akun/profil, multipart): the server validates, saves on the
// signed-in buyer's own profile and answers with a redirect + flash alert. This module only adds the Shopee-style
// cascading address selects, the photo preview/removal and the same checks the server enforces.
import { onReady } from '../../shared.js';

onReady(function () {
    const form = document.querySelector('#profile-form');
    if (!form) return;

    const $ = (id) => document.getElementById(id);
    const PHONE_RE = /^(?:\+62|62|0)[0-9]{8,13}$/;
    const PHONE_MESSAGE = 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx atau +62xxxxxxxxxx.';
    const AVATAR_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    const AVATAR_MAX_BYTES = 2 * 1024 * 1024;

    const flash = (message, type) => { if (window.IkapiFlash) window.IkapiFlash.show(message, type || 'error'); };

    /* ---------- field errors ---------- */
    function fieldError(name, message) {
        const el = form.querySelector('[data-field-error="' + name + '"]');
        const input = form.querySelector('[name="' + name + '"]');
        if (el) { el.textContent = message || ''; el.classList.toggle('hidden', !message); }
        if (input) {
            input.classList.toggle('border-red-300', !!message);
            input.classList.toggle('border-border-subtle', !message);
        }
    }

    /* ---------- cascading address selects ---------- */
    const fieldset = $('address-fieldset');
    const regency = $('regency');
    const district = $('district');
    const village = $('village');
    const postal = $('postal-code');
    const detail = $('address-detail');
    const addressError = $('address-error');

    function setOptions(select, items, placeholder) {
        select.textContent = '';
        const first = document.createElement('option');
        first.value = '';
        first.textContent = placeholder;
        select.appendChild(first);
        items.forEach(function (item) {
            const option = document.createElement('option');
            option.value = item.code;
            option.textContent = item.name;
            select.appendChild(option);
        });
    }

    function lockSelect(select, placeholder) {
        setOptions(select, [], placeholder);
        select.disabled = true;
    }

    async function loadChildren(select, urlTemplate, code, placeholder) {
        select.disabled = true;
        setOptions(select, [], 'Memuat...');
        try {
            const res = await fetch(urlTemplate.replace('__CODE__', encodeURIComponent(code)), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (res.status === 401 || res.status === 419) throw new Error('session');
            if (!res.ok) throw new Error('http');
            const body = await res.json();
            const items = Array.isArray(body.data) ? body.data : [];
            setOptions(select, items, placeholder);
            select.disabled = items.length === 0;
            if (items.length === 0) setOptions(select, [], 'Data wilayah tidak tersedia');
            return true;
        } catch (err) {
            lockSelect(select, 'Gagal memuat. Pilih ulang induknya');
            flash(err && err.message === 'session'
                ? 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.'
                : 'Daftar wilayah tidak dapat dimuat. Periksa koneksi lalu coba lagi.');
            return false;
        }
    }

    /* Kode Pos is a typed field with suggestions: the codes of the kecamatan fill a datalist and the code of the
       chosen desa/kelurahan is filled in unless the person already typed something else. */
    const postalList = $('postal-suggestions');
    const POSTAL_RE = /^[0-9]{5}$/;
    // true from the moment a desa/kelurahan is picked until the person types in the field themselves, so the
    // suggestion for a newly chosen desa replaces an old value but never a code typed after choosing it.
    let postalAuto = false;

    function setSuggestions(codes) {
        postalList.textContent = '';
        codes.forEach(function (code) {
            const option = document.createElement('option');
            option.value = code;
            postalList.appendChild(option);
        });
    }

    function clearPostal() {
        setSuggestions([]);
        if (postalAuto) postal.value = '';
    }

    async function loadPostalCodes(villageCode) {
        try {
            const res = await fetch(fieldset.dataset.postalUrl.replace('__CODE__', encodeURIComponent(villageCode)), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (res.status === 401 || res.status === 419) throw new Error('session');
            if (!res.ok) throw new Error('http');
            const body = await res.json();
            const items = Array.isArray(body.data) ? body.data : [];
            setSuggestions(items.map((i) => i.code));
            if (postalAuto) {
                postal.value = typeof body.suggested === 'string' && POSTAL_RE.test(body.suggested) ? body.suggested : '';
            }
        } catch (err) {
            // Suggestions are a convenience: the field stays usable by typing.
            if (err && err.message === 'session') flash('Sesi berakhir. Muat ulang halaman lalu masuk kembali.');
        }
    }

    postal.addEventListener('input', function () {
        postalAuto = false;
        fieldError('postal_code', '');
        addressError.classList.add('hidden');
    });

    regency.addEventListener('change', async function () {
        addressError.classList.add('hidden');
        postalAuto = true; // the old kode pos belongs to the previous area
        clearPostal();
        lockSelect(village, 'Pilih Kecamatan dulu');
        if (!regency.value) { lockSelect(district, 'Pilih Kabupaten/Kota dulu'); return; }
        await loadChildren(district, fieldset.dataset.districtsUrl, regency.value, 'Pilih Kecamatan');
    });

    district.addEventListener('change', async function () {
        addressError.classList.add('hidden');
        postalAuto = true;
        clearPostal();
        if (!district.value) { lockSelect(village, 'Pilih Kecamatan dulu'); return; }
        await loadChildren(village, fieldset.dataset.villagesUrl, district.value, 'Pilih Desa/Kelurahan');
    });

    village.addEventListener('change', function () {
        addressError.classList.add('hidden');
        postalAuto = true;
        if (!village.value) { clearPostal(); return; }
        loadPostalCodes(village.value);
    });

    [detail].forEach(function (el) {
        el.addEventListener('input', function () { addressError.classList.add('hidden'); });
    });

    /* ---------- photo ---------- */
    const photoInput = $('photo-input');
    const avatarBox = $('form-avatar');
    const deleteBtn = $('btn-delete-photo');
    const removeFlag = $('remove-avatar');
    const photoError = $('photo-error');

    function paintAvatar(src) {
        avatarBox.textContent = '';
        if (src) {
            const img = document.createElement('img');
            img.src = src;
            img.alt = 'Foto profil';
            img.className = 'w-full h-full object-cover';
            avatarBox.appendChild(img);
        } else {
            const span = document.createElement('span');
            span.id = 'form-avatar-initials';
            span.textContent = initialsOf($('full-name').value) || avatarBox.dataset.initials || '?';
            avatarBox.appendChild(span);
        }
        deleteBtn.classList.toggle('hidden', !src);
    }

    function initialsOf(name) {
        const parts = name.trim().split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '';
        if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    const presetInputs = Array.from(document.querySelectorAll('input[name="avatar_preset"]'));
    const clearPresets = () => presetInputs.forEach(function (input) { input.checked = false; });

    presetInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            if (!input.checked) return;
            photoInput.value = ''; // a preset replaces a pending upload
            photoError.classList.add('hidden');
            removeFlag.value = '0';
            paintAvatar(input.dataset.avatarSrc);
            flash('Avatar dipilih. Tekan Simpan Perubahan untuk menerapkan.', 'info');
        });
    });

    photoInput.addEventListener('change', function () {
        photoError.classList.add('hidden');
        const file = photoInput.files && photoInput.files[0];
        if (!file) return;

        let problem = '';
        if (AVATAR_TYPES.indexOf(file.type) === -1) problem = 'Format foto harus JPG, PNG, atau WebP.';
        else if (file.size > AVATAR_MAX_BYTES) problem = 'Ukuran foto maksimal 2 MB.';

        if (problem) {
            photoInput.value = '';
            photoError.textContent = problem;
            photoError.classList.remove('hidden');
            flash(problem);
            return;
        }

        const reader = new FileReader();
        reader.onload = function (evt) {
            removeFlag.value = '0';
            clearPresets(); // an upload replaces a chosen preset
            paintAvatar(String(evt.target.result));
            flash('Pratinjau foto diperbarui. Tekan Simpan Perubahan untuk menerapkan.', 'info');
        };
        reader.onerror = function () { flash('Foto tidak dapat dibaca. Pilih berkas lain.'); };
        reader.readAsDataURL(file);
    });

    deleteBtn.addEventListener('click', function () {
        photoInput.value = '';
        clearPresets();
        removeFlag.value = '1';
        paintAvatar(null);
        flash('Foto profil akan dihapus setelah kamu menekan Simpan Perubahan.', 'info');
    });

    $('full-name').addEventListener('input', function () {
        fieldError('name', '');
        if (!avatarBox.querySelector('img')) paintAvatar(null);
    });
    $('phone').addEventListener('input', function () { fieldError('phone', ''); });
    $('birth-date').addEventListener('input', function () { fieldError('birth_date', ''); });

    /* ---------- submit ---------- */
    let busy = false;

    function setBusy(on) {
        busy = on;
        const btn = $('btn-save-profile');
        btn.disabled = on;
        btn.setAttribute('aria-busy', on ? 'true' : 'false');
        btn.querySelector('[data-save-label]').textContent = on ? 'Menyimpan...' : 'Simpan Perubahan';
        const icon = btn.querySelector('[data-save-icon]');
        icon.textContent = on ? 'progress_activity' : 'save';
        icon.classList.toggle('animate-spin', on);
    }
    window.addEventListener('pageshow', function () { if (busy) setBusy(false); });

    form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); return; }

        const name = $('full-name').value.replace(/\s+/g, ' ').trim();
        const phone = $('phone').value.replace(/[\s().\-]+/g, '');
        const problems = [];

        if (name.length < 2) {
            fieldError('name', name === '' ? 'Nama lengkap tidak boleh kosong.' : 'Nama lengkap minimal 2 karakter.');
            problems.push('name');
        } else fieldError('name', '');

        if (!PHONE_RE.test(phone)) {
            fieldError('phone', phone === '' ? 'Nomor WhatsApp / HP wajib diisi.' : PHONE_MESSAGE);
            problems.push('phone');
        } else fieldError('phone', '');

        const birth = $('birth-date').value;
        const today = new Date();
        const todayText = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
        if (birth && (birth > todayText || birth < '1900-01-01')) {
            fieldError('birth_date', birth > todayText ? 'Tanggal lahir tidak boleh melewati hari ini.' : 'Tanggal lahir tidak valid.');
            problems.push('birth');
        } else fieldError('birth_date', '');

        const postalValue = postal.value.trim();
        if (postalValue !== '' && !POSTAL_RE.test(postalValue)) {
            fieldError('postal_code', 'Kode pos harus terdiri dari 5 angka.');
            problems.push('postal');
        } else fieldError('postal_code', '');

        /* Address is all-or-nothing: either leave it empty or complete every level plus the detail. The kode pos
           is optional (typed, with suggestions). */
        const parts = [regency.value, district.value, village.value, detail.value.trim()];
        const filled = parts.filter(Boolean).length;
        if (filled > 0 && filled < parts.length) {
            let message = 'Lengkapi alamat: ';
            if (!regency.value) message += 'pilih Kabupaten/Kota.';
            else if (!district.value) message += 'pilih Kecamatan.';
            else if (!village.value) message += 'pilih Desa/Kelurahan.';
            else message += 'isi detail alamat (nama jalan, nomor rumah, RT/RW).';
            addressError.textContent = message;
            addressError.classList.remove('hidden');
            problems.push('address');
        } else if (filled === parts.length && detail.value.trim().length < 5) {
            addressError.textContent = 'Detail alamat terlalu singkat. Tulis nama jalan, nomor rumah, RT/RW, atau patokan.';
            addressError.classList.remove('hidden');
            problems.push('address');
        } else {
            addressError.classList.add('hidden');
        }

        if (problems.length) {
            e.preventDefault();
            flash('Perubahan belum disimpan. Periksa kolom yang ditandai.');
            const target = problems[0] === 'name' ? $('full-name')
                : problems[0] === 'phone' ? $('phone')
                : problems[0] === 'birth' ? $('birth-date')
                : problems[0] === 'postal' ? postal
                : (!regency.value ? regency : !district.value ? district : !village.value ? village : detail);
            target.focus();
            return;
        }

        setBusy(true); // native submit continues; the server validates again and redirects with an alert
    });
});
