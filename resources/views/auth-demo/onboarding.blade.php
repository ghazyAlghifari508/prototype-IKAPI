{{--
  Buyer onboarding wizard (5 steps: jenis kelamin, avatar, kategori, gaya bacaan, durasi). Real form: POST /onboarding saves the
  answers on the buyer's own profile and continues to the home page (beranda). Gender is required; the avatar and reading
  preferences are optional ("Lewati untuk Sekarang").
  Source markup: docs/design/prototype-copy/user/onboarding_preferensi_bacaan_desktop.html. Classes and copy are kept;
  the localStorage draft and the fake completion screen were replaced by the server round trip.
  Behaviour: resources/js/ikapi/p6/auth/onboarding.js
--}}

@php
    /** Links to screens of later phases resolve to '#' until their route exists: no dead route errors, no fake pages. */
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
@endphp

@extends('layouts.plain')

@push('head')
<style>
@layer utilities {
html, body { margin: 0; padding: 0; }
  body { font-family: 'DM Sans', system-ui, sans-serif; background: #F5F5F6; color: #222225; }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
  .focus-ring:focus-visible { outline: 2px solid #673DE6; outline-offset: 2px; }
  .step-panel { animation: fade .18s ease-out; }
  .checklist-ring { stroke-dasharray: 145; stroke-dashoffset: 145; animation: ring .45s ease-out forwards; }
  .checklist-check { stroke-dasharray: 40; stroke-dashoffset: 40; animation: check .35s ease-out .35s forwards; }
  @keyframes ring { to { stroke-dashoffset: 0; } }
  @keyframes check { to { stroke-dashoffset: 0; } }
  @keyframes fade { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }
  @media (prefers-reduced-motion: reduce) {
    .step-panel, .checklist-ring, .checklist-check { animation: none !important; stroke-dashoffset: 0 !important; }
    *, *::before, *::after { transition: none !important; }
  }
}
</style>
@endpush

@section('title', 'Lengkapi Profil & Preferensi Bacaan - IKAPI Store Jawa Barat')

@section('body_class', 'min-h-screen antialiased')

@section('content')
  <main class="mx-auto flex min-h-screen w-full max-w-[1200px] flex-col px-4 py-6 sm:px-6">
    <div class="grid flex-1 grid-cols-1 overflow-hidden rounded-3xl border border-border bg-white lg:grid-cols-12">

      <!-- Illustration panel -->
      <div class="relative flex items-center justify-center bg-white px-6 py-8 lg:col-span-5 lg:px-10">
        <img src="{{ asset('assets/ikapi/ilustration/back-to-back-reading-companions-transparent.png') }}" alt="Dua pembaca duduk saling membelakangi sambil membaca buku" class="mx-auto h-auto w-full max-w-[400px] object-contain select-none">
      </div>

      <!-- Wizard panel -->
      <div class="col-span-1 flex flex-col justify-center bg-white p-6 sm:p-9 lg:col-span-7 lg:p-12">
        <div class="mx-auto w-full max-w-[460px]">

          @php
              $styleHints = [
                  'ringan' => 'Bahasanya sederhana dan mudah dipahami.',
                  'mendalam' => 'Pembahasannya lengkap dan terperinci.',
                  'naratif' => 'Disampaikan lewat alur cerita yang mengalir.',
                  'inspiratif' => 'Mengajak merenung dan menambah wawasan.',
              ];
              $genderIcons = ['male' => 'male', 'female' => 'female'];
          @endphp

          <!-- Server validation errors (e.g. gender missing, tampered option) -->
          <div id="onboarding-errors" class="{{ $errors->any() ? 'flex' : 'hidden' }} mb-6 items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-red-700" role="alert">
            <span class="material-symbols-outlined mt-0.5 shrink-0 text-[20px]">error</span>
            <div class="flex-1 text-[13px] font-semibold" id="onboarding-error-text">
              @foreach ($errors->all() as $message)
                <p>{{ $message }}</p>
              @endforeach
            </div>
            <button type="button" class="focus-ring rounded text-muted hover:text-ink" aria-label="Tutup pesan" data-close-errors>
              <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
          </div>

          <form id="onboarding-form" method="POST" action="{{ route('onboarding.store') }}" novalidate
                data-selected-gender="{{ $selected['gender'] }}"
                data-selected-categories="{{ json_encode($selected['categories']) }}"
                data-selected-styles="{{ json_encode($selected['styles']) }}"
                data-selected-duration="{{ $selected['duration'] }}"
                data-has-gender-error="{{ $errors->has('gender') ? '1' : '0' }}">
            @csrf

            <!-- Progress -->
            <div id="progress-block" class="mb-8">
              <p class="text-[12px] font-semibold text-muted" id="step-label">Langkah 1 dari 5</p>
              <div class="mt-2 flex items-center gap-1.5" role="progressbar" aria-valuemin="1" aria-valuemax="5" aria-valuenow="1" aria-label="Kemajuan onboarding" id="step-progress">
                <span class="h-1.5 flex-1 rounded-full bg-primary" data-bar="1"></span>
                <span class="h-1.5 flex-1 rounded-full bg-neutral" data-bar="2"></span>
                <span class="h-1.5 flex-1 rounded-full bg-neutral" data-bar="3"></span>
                <span class="h-1.5 flex-1 rounded-full bg-neutral" data-bar="4"></span>
                <span class="h-1.5 flex-1 rounded-full bg-neutral" data-bar="5"></span>
              </div>
            </div>

            <!-- STEP 1: jenis kelamin -->
            <section class="step-panel" data-step="1">
              <h1 class="text-[24px] font-bold leading-snug tracking-tight text-ink sm:text-[26px]">Pilih jenis kelamin</h1>
              <p class="mt-1.5 text-[14px] text-muted">Informasi ini membantu kami mengenalmu lebih baik dan menyesuaikan rekomendasi bacaan.</p>

              <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="radiogroup" aria-label="Jenis kelamin">
                @foreach ($genders as $gender)
                  <label class="focus-ring flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-border px-4 py-3.5 transition-colors hover:bg-neutral" data-gender-option>
                    <span class="flex items-center gap-3">
                      <span class="material-symbols-outlined text-[22px] text-primary" aria-hidden="true">{{ $genderIcons[$gender->value] ?? 'person' }}</span>
                      <span class="text-[14px] font-medium text-ink">{{ $gender->label() }}</span>
                    </span>
                    <input type="radio" name="gender" value="{{ $gender->value }}" class="h-4 w-4 accent-primary" @checked($selected['gender'] === $gender->value)>
                  </label>
                @endforeach
              </div>
              <p class="mt-2 hidden text-[12px] text-red-600" id="gender-error" role="alert">Pilih jenis kelamin terlebih dahulu.</p>

              <div class="mt-6 flex items-center justify-end gap-3">
                <button type="button" class="next-btn focus-ring inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 text-[14px] font-semibold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50" data-next="2" disabled>
                  <span>Lanjutkan</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
              </div>
            </section>

            <!-- STEP 2: avatar (optional) -->
            <section class="step-panel hidden" data-step="2">
              <h1 class="text-[24px] font-bold leading-snug tracking-tight text-ink sm:text-[26px]">Pilih avatar kamu</h1>
              <p class="mt-1.5 text-[14px] text-muted">Avatar akan tampil di profilmu. Langkah ini opsional, dan kamu bisa menggantinya atau mengunggah foto sendiri nanti di halaman profil.</p>

              <div class="mt-5 grid grid-cols-4 gap-3 sm:grid-cols-4" role="radiogroup" aria-label="Pilihan avatar">
                @foreach ($avatars as $key => $label)
                  <label class="relative flex cursor-pointer justify-center" title="{{ $label }}">
                    <input type="radio" name="avatar_preset" value="{{ $key }}" class="peer sr-only" @checked($selected['avatar'] === $key)>
                    <span class="block h-[68px] w-[68px] overflow-hidden rounded-full ring-2 ring-transparent ring-offset-2 transition peer-checked:ring-primary peer-focus-visible:ring-primary hover:ring-border">
                      <img src="{{ \App\Support\AvatarPresets::url($key) }}" alt="{{ $label }}" class="h-full w-full object-cover" loading="lazy">
                    </span>
                    <span class="absolute -bottom-1 right-1 hidden h-5 w-5 items-center justify-center rounded-full bg-primary text-white peer-checked:flex" aria-hidden="true">
                      <span class="material-symbols-outlined text-[14px]">check</span>
                    </span>
                  </label>
                @endforeach
              </div>

              <div class="mt-6 flex items-center justify-between gap-3">
                <button type="button" class="back-btn focus-ring inline-flex h-11 items-center gap-1.5 rounded-xl border border-border px-4 text-[14px] font-semibold text-ink transition-colors hover:bg-neutral" data-back="1">
                  <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                  <span>Kembali</span>
                </button>
                <button type="button" class="next-btn focus-ring inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 text-[14px] font-semibold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50" data-next="3">
                  <span id="avatar-next-label">Lanjutkan</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
              </div>
            </section>

            <!-- STEP 3: kategori -->
            <section class="step-panel hidden" data-step="3">
              <h1 class="text-[24px] font-bold leading-snug tracking-tight text-ink sm:text-[26px]">Kategori buku apa yang kamu sukai?</h1>
              <p class="mt-1.5 text-[14px] text-muted">Pilih kategori yang menarik buatmu. Bisa lebih dari satu.</p>

              <div class="mt-5 flex flex-wrap gap-2" role="group" aria-label="Kategori buku">
                @foreach ($categories as $key => $label)
                  <button type="button" class="option-card focus-ring inline-flex items-center gap-2 rounded-full border border-border px-4 py-2 text-[13.5px] font-medium text-ink transition-colors hover:border-primary hover:text-primary" data-category="{{ $key }}" aria-pressed="false">
                    <span>{{ $label }}</span>
                    <span class="material-symbols-outlined hidden text-[16px] text-primary option-check">check_circle</span>
                  </button>
                @endforeach
              </div>

              <div class="mt-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                  <button type="button" class="back-btn focus-ring inline-flex h-11 items-center gap-1.5 rounded-xl border border-border px-4 text-[14px] font-semibold text-ink transition-colors hover:bg-neutral" data-back="2">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    <span>Kembali</span>
                  </button>
                  <button type="button" id="btn-skip" class="focus-ring rounded-lg px-1 py-1 text-[13px] font-semibold text-muted transition-colors hover:text-ink">Lewati untuk Sekarang</button>
                </div>
                <button type="button" class="next-btn focus-ring inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 text-[14px] font-semibold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50" data-next="4" disabled>
                  <span>Lanjutkan</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
              </div>
            </section>

            <!-- STEP 4: gaya bacaan -->
            <section class="step-panel hidden" data-step="4">
              <h1 class="text-[24px] font-bold leading-snug tracking-tight text-ink sm:text-[26px]">Kamu lebih suka gaya bacaan seperti apa?</h1>
              <p class="mt-1.5 text-[14px] text-muted">Pilih cara penyampaian yang paling nyaman buatmu.</p>

              <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="group" aria-label="Gaya bacaan">
                @foreach ($styles as $key => $label)
                  <button type="button" class="option-card focus-ring flex items-start justify-between gap-3 rounded-xl border border-border px-4 py-3.5 text-left transition-colors hover:bg-neutral" data-style="{{ $key }}" aria-pressed="false">
                    <span>
                      <span class="block text-[13.5px] font-semibold text-ink">{{ $label }}</span>
                      <span class="mt-0.5 block text-[12.5px] leading-relaxed text-muted">{{ $styleHints[$key] ?? '' }}</span>
                    </span>
                    <span class="material-symbols-outlined hidden text-[18px] text-primary option-check">check_circle</span>
                  </button>
                @endforeach
              </div>

              <div class="mt-6 flex items-center justify-between gap-3">
                <button type="button" class="back-btn focus-ring inline-flex h-11 items-center gap-1.5 rounded-xl border border-border px-4 text-[14px] font-semibold text-ink transition-colors hover:bg-neutral" data-back="3">
                  <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                  <span>Kembali</span>
                </button>
                <button type="button" class="next-btn focus-ring inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 text-[14px] font-semibold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50" data-next="5" disabled>
                  <span>Lanjutkan</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
              </div>
            </section>

            <!-- STEP 5: durasi -->
            <section class="step-panel hidden" data-step="5">
              <h1 class="text-[24px] font-bold leading-snug tracking-tight text-ink sm:text-[26px]">Berapa lama kamu biasanya membaca dalam sehari?</h1>
              <p class="mt-1.5 text-[14px] text-muted">Tidak masalah kalau cuma sebentar, ini hanya untuk menyesuaikan rekomendasi.</p>

              <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="radiogroup" aria-label="Durasi membaca harian">
                @foreach ($durations as $key => $label)
                  <label class="focus-ring flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-border px-4 py-3.5 transition-colors hover:bg-neutral">
                    <span class="text-[14px] font-medium text-ink">{{ $label }}</span>
                    <input type="radio" name="duration" value="{{ $key }}" class="h-4 w-4 accent-primary" @checked($selected['duration'] === $key)>
                  </label>
                @endforeach
              </div>

              <div class="mt-6 flex items-center justify-between gap-3">
                <button type="button" class="back-btn focus-ring inline-flex h-11 items-center gap-1.5 rounded-xl border border-border px-4 text-[14px] font-semibold text-ink transition-colors hover:bg-neutral" data-back="4">
                  <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                  <span>Kembali</span>
                </button>
                <button type="submit" id="btn-finish" class="focus-ring inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-5 text-[14px] font-semibold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50" disabled>
                  <span data-finish-label>Selesai &amp; Ke Beranda</span>
                  <span class="material-symbols-outlined text-[18px]" data-finish-icon>arrow_forward</span>
                </button>
              </div>
            </section>

            <!-- Filled by onboarding.js from the selected categories/styles (name="categories[]", name="styles[]") -->
            <div id="onboarding-hidden" hidden></div>
          </form>
        </div>
      </div>
    </div>
  </main>
@endsection
