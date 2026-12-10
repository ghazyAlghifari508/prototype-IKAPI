// onboarding_preferensi_bacaan_desktop
// Buyer onboarding wizard (jenis kelamin -> avatar -> kategori -> gaya bacaan -> durasi). The answers are POSTed to
// /onboarding and saved on the buyer's own profile by the server, which then redirects to the home page.
// This module only drives the steps and mirrors the selection into the form fields; it stores nothing locally.
import { onReady } from '../../shared.js';

onReady(function () {
    const form = document.querySelector('#onboarding-form');
    if (!form) return;

    const $ = (id) => document.getElementById(id);
    const TOTAL_STEPS = 5;

    const parseList = (raw) => {
        try {
            const value = JSON.parse(raw || '[]');
            return Array.isArray(value) ? value.filter((v) => typeof v === 'string') : [];
        } catch (e) {
            return [];
        }
    };

    const prefs = {
        gender: form.dataset.selectedGender || '',
        categories: parseList(form.dataset.selectedCategories),
        styles: parseList(form.dataset.selectedStyles),
        duration: form.dataset.selectedDuration || '',
    };
    let step = 1;
    let busy = false;

    /* ---------- rendering ---------- */
    function paintProgress() {
        document.querySelectorAll('#step-progress [data-bar]').forEach(function (bar) {
            const i = Number(bar.getAttribute('data-bar'));
            bar.className = 'h-1.5 flex-1 rounded-full ' + (i <= step ? 'bg-primary' : 'bg-neutral');
        });
        $('step-label').textContent = 'Langkah ' + step + ' dari ' + TOTAL_STEPS;
        $('step-progress').setAttribute('aria-valuenow', String(step));
    }

    function paintRadioCards(selector, current) {
        document.querySelectorAll(selector).forEach(function (input) {
            input.checked = current === input.value;
            const label = input.closest('label');
            label.className = 'focus-ring flex cursor-pointer items-center justify-between gap-3 rounded-xl border px-4 py-3.5 transition-colors ' +
                (input.checked ? 'border-primary bg-soft' : 'border-border hover:bg-neutral');
        });
    }

    function paintSelection() {
        paintRadioCards('input[name="gender"]', prefs.gender);

        document.querySelectorAll('[data-category]').forEach(function (btn) {
            const on = prefs.categories.indexOf(btn.getAttribute('data-category')) !== -1;
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.className = 'option-card focus-ring inline-flex items-center gap-2 rounded-full border px-4 py-2 text-[13.5px] font-medium transition-colors ' +
                (on ? 'border-primary bg-soft text-primary' : 'border-border text-ink hover:border-primary hover:text-primary');
            btn.querySelector('.option-check').classList.toggle('hidden', !on);
        });

        document.querySelectorAll('[data-style]').forEach(function (btn) {
            const on = prefs.styles.indexOf(btn.getAttribute('data-style')) !== -1;
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.className = 'option-card focus-ring flex items-start justify-between gap-3 rounded-xl border px-4 py-3.5 text-left transition-colors ' +
                (on ? 'border-primary bg-soft' : 'border-border hover:bg-neutral');
            btn.querySelector('.option-check').classList.toggle('hidden', !on);
        });

        paintRadioCards('input[name="duration"]', prefs.duration);

        /* Each "Lanjutkan" unlocks when the step it leaves has an answer. */
        const ready = { 2: !!prefs.gender, 3: true, 4: prefs.categories.length > 0, 5: prefs.styles.length > 0 };
        document.querySelectorAll('.next-btn').forEach(function (btn) {
            btn.disabled = !ready[Number(btn.getAttribute('data-next'))];
        });
        $('btn-finish').disabled = busy || !prefs.duration;
    }

    function showStep(target) {
        step = Number(target);
        form.querySelectorAll('[data-step]').forEach(function (s) {
            s.classList.toggle('hidden', s.getAttribute('data-step') !== String(step));
        });
        paintProgress();
        paintSelection();
    }

    /* The categories/styles are buttons, so mirror them into real fields right before submitting. */
    function syncHiddenFields() {
        const holder = $('onboarding-hidden');
        holder.textContent = '';
        const add = function (name, value) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            holder.appendChild(input);
        };
        prefs.categories.forEach((v) => add('categories[]', v));
        prefs.styles.forEach((v) => add('styles[]', v));
    }

    function setBusy(on) {
        busy = on;
        $('btn-finish').disabled = on || !prefs.duration;
        $('btn-finish').setAttribute('aria-busy', on ? 'true' : 'false');
        form.querySelector('[data-finish-label]').textContent = on ? 'Menyimpan...' : 'Selesai & Ke Beranda';
        const icon = form.querySelector('[data-finish-icon]');
        icon.textContent = on ? 'progress_activity' : 'arrow_forward';
        icon.classList.toggle('animate-spin', on);
    }

    function toggleIn(list, key) {
        const i = list.indexOf(key);
        if (i === -1) list.push(key); else list.splice(i, 1);
    }

    /* ---------- interactions ---------- */
    document.querySelectorAll('input[name="gender"]').forEach(function (input) {
        input.addEventListener('change', function () {
            prefs.gender = input.value;
            $('gender-error').classList.add('hidden');
            paintSelection();
        });
    });

    document.querySelectorAll('[data-category]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            toggleIn(prefs.categories, btn.getAttribute('data-category'));
            paintSelection();
        });
    });

    document.querySelectorAll('[data-style]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            toggleIn(prefs.styles, btn.getAttribute('data-style'));
            paintSelection();
        });
    });

    document.querySelectorAll('input[name="duration"]').forEach(function (input) {
        input.addEventListener('change', function () {
            prefs.duration = input.value;
            paintSelection();
        });
    });

    document.querySelectorAll('.next-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            showStep(btn.getAttribute('data-next'));
        });
    });
    document.querySelectorAll('.back-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { showStep(btn.getAttribute('data-back')); });
    });

    /* "Lewati": finish with gender only (reading preferences stay empty). */
    $('btn-skip').addEventListener('click', function () {
        if (busy) return;
        if (!prefs.gender) {
            showStep(1);
            $('gender-error').classList.remove('hidden');
            return;
        }
        prefs.categories = [];
        prefs.styles = [];
        prefs.duration = '';
        paintSelection();
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
    });

    form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); return; }

        if (!prefs.gender) {
            e.preventDefault();
            showStep(1);
            $('gender-error').classList.remove('hidden');
            if (window.IkapiFlash) window.IkapiFlash.show('Pilih jenis kelamin terlebih dahulu.', 'error');
            return;
        }

        syncHiddenFields();
        setBusy(true); // native submit continues; the server validates, saves and redirects
    });

    /* Back/forward cache: never come back to a dead "Menyimpan..." button. */
    window.addEventListener('pageshow', function () { if (busy) setBusy(false); });

    const errorBox = $('onboarding-errors');
    const closeErrors = errorBox ? errorBox.querySelector('[data-close-errors]') : null;
    if (closeErrors) {
        closeErrors.addEventListener('click', function () {
            errorBox.classList.add('hidden');
            errorBox.classList.remove('flex');
        });
    }

    /* ---------- init ---------- */
    showStep(1);
    if (form.dataset.hasGenderError === '1') $('gender-error').classList.remove('hidden');
});
