{{--
  Buyer profile (UC-03). Real form: PUT /akun/profil saves name, phone, gender, birth date, photo and a
  Shopee-style address (Kabupaten/Kota -> Kecamatan -> Desa/Kelurahan -> detail) on the signed-in buyer's own profile.
  Source markup: docs/design/prototype-copy/user/akun_saya_profil_dropdown_navigasi_desktop.html. Classes are kept; the
  localStorage profile was replaced by server data.
  Behaviour: resources/js/ikapi/p6/account/profile.js (cascading selects, photo preview, client checks).
--}}

@php
    /** Links to screens of later phases resolve to '#' until their route exists: no dead route errors, no fake pages. */
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';

    $initials = \App\Support\Presentation\ViewerIdentity::initials((string) $user->name);
    $avatarUrl = $profile?->avatarUrl();
    $chosenAvatar = \App\Support\AvatarPresets::isValid(old('avatar_preset', $profile?->avatar_preset)) ? old('avatar_preset', $profile?->avatar_preset) : null;

    $field = 'w-full h-11 px-4 bg-surface-neutral rounded-xl text-ink-body text-[14px] outline-none border focus:border-primary focus:bg-white focus:ring-2 focus:ring-[#673de633] transition-all';
    $select = $field.' disabled:cursor-not-allowed disabled:opacity-60';
    $border = fn (string $name): string => $errors->has($name) ? 'border-red-300' : 'border-border-subtle';
@endphp

@extends('layouts.public')

@push('head')
<style>
@layer utilities {
:root {
      --color-primary: #673de6;
      --color-primary-hover: #5025d1;
      --color-primary-deep: #2f1c6a;
      --color-canvas: #ffffff;
      --color-surface-soft: #f5f6ff;
      --color-surface-neutral: #f5f5f6;
      --color-text-primary: #222225;
      --color-text-secondary: #62636b;
      --color-border: #e5e7eb;
    }
    @layer base {
      html, body {
        margin: 0;
        padding: 0;
        background-color: #ffffff;
        color: #222225;
        font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      }
      body {
        overflow-x: clip;
      }
      main > :first-child {
        margin-top: 0 !important;
      }
      main > :last-child {
        margin-bottom: 0 !important;
      }
    }
    .scrollbar-none::-webkit-scrollbar {
      display: none;
    }
    .scrollbar-none {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }
}
</style>
@endpush

@section('title', 'Profil Saya — IKAPI Store Jawa Barat')

@section('header_z', 'z-40')

@section('search_placeholder', 'Cari judul buku, penulis, atau topik...')

@section('main_pt', 'pt-28')

@section('main_class', 'min-h-[calc(100vh-16rem)]')

@section('content')
  <div class="flex flex-col w-full">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 w-full flex flex-col gap-6">

      <!-- Mobile Compact Account Navigation Menu -->
      <details class="lg:hidden group bg-white border border-border-subtle rounded-2xl text-[14px] overflow-hidden shadow-xs">
        <summary class="px-4 py-3 cursor-pointer font-semibold text-ink-body flex items-center justify-between list-none select-none">
          <div class="flex items-center gap-2.5 text-primary">
            <span class="material-symbols-outlined text-[20px]">person</span>
            <span>Menu Akun: Profil Saya</span>
          </div>
          <span class="material-symbols-outlined text-[20px] text-ink-muted transition-transform group-open:rotate-180">expand_more</span>
        </summary>
        <div class="p-3 border-t border-border-subtle bg-surface-neutral flex flex-col gap-1">
          <a href="{{ $links('profile.show') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-surface-soft text-primary font-bold">Profil Saya</a>
          <a href="{{ $links('orders') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-ink-muted hover:text-ink-body font-medium">Riwayat Pesanan</a>
          <a href="{{ $links('library') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-ink-muted hover:text-ink-body font-medium">Perpustakaan Saya</a>
          <a href="{{ $links('reviews') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-ink-muted hover:text-ink-body font-medium">Riwayat Ulasan</a>
          <a href="{{ $links('profile.settings') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-ink-muted hover:text-ink-body font-medium">Pengaturan Akun</a>
          <a href="{{ $links('help') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-ink-muted hover:text-ink-body font-medium">Bantuan</a>
          <div class="h-px bg-border-subtle my-1"></div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-2.5 px-3 py-2 rounded-xl text-red-600 font-semibold">Keluar Akun</button>
          </form>
        </div>
      </details>

      <!-- Page Header -->
      <div class="pb-2 border-b border-border-subtle">
        <h1 class="text-[30px] md:text-[34px] font-bold text-ink-body tracking-tight leading-tight">
          Profil Saya
        </h1>
        <p class="text-[15px] text-ink-muted mt-1">
          Kelola informasi pribadi dan preferensi bacaanmu.
        </p>
      </div>

      <!-- 2-COLUMN WORKSPACE: Google Stitch Floating Sidebar + Main Content -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT FLOATING SIDEBAR (Independent Rounded Panel) -->
        <aside class="hidden lg:block lg:col-span-4 xl:col-span-3">
          <div class="lg:sticky lg:top-36 bg-white rounded-3xl border border-border-subtle shadow-sm p-6 flex flex-col gap-6">

            <!-- Mini Profile Identity Header -->
            <div class="flex items-center gap-3.5 pb-5 border-b border-border-subtle">
              <div id="sidebar-avatar" class="w-12 h-12 rounded-full bg-primary text-white font-bold text-[18px] flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
                @if ($avatarUrl)
                  <img src="{{ $avatarUrl }}" alt="Foto profil" class="w-full h-full object-cover">
                @else
                  <span id="sidebar-avatar-initials">{{ $initials }}</span>
                @endif
              </div>
              <div class="flex flex-col min-w-0">
                <span id="sidebar-user-name" class="font-bold text-[15px] text-ink-body truncate">{{ $user->name }}</span>
                <span id="sidebar-user-email" class="text-[12px] text-ink-muted truncate">{{ $user->email }}</span>
              </div>
            </div>

            <!-- Navigation Menu Links -->
            <nav class="flex flex-col gap-1.5 text-[14px]">
              <a href="{{ $links('profile.show') }}" class="nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-2xl bg-surface-soft text-primary font-bold shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span>Profil Saya</span>
              </a>
              <a href="{{ $links('orders') }}" class="nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-ink-muted hover:text-ink-body hover:bg-surface-neutral font-medium transition-colors">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                <span>Riwayat Pesanan</span>
              </a>
              <a href="{{ $links('library') }}" class="nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-ink-muted hover:text-ink-body hover:bg-surface-neutral font-medium transition-colors">
                <span class="material-symbols-outlined text-[20px]">local_library</span>
                <span>Perpustakaan Saya</span>
              </a>
              <a href="{{ $links('reviews') }}" class="nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-ink-muted hover:text-ink-body hover:bg-surface-neutral font-medium transition-colors">
                <span class="material-symbols-outlined text-[20px]">rate_review</span>
                <span>Riwayat Ulasan</span>
              </a>
              <a href="{{ $links('profile.settings') }}" class="nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-ink-muted hover:text-ink-body hover:bg-surface-neutral font-medium transition-colors">
                <span class="material-symbols-outlined text-[20px]">settings</span>
                <span>Pengaturan Akun</span>
              </a>
              <a href="{{ $links('help') }}" class="nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-ink-muted hover:text-ink-body hover:bg-surface-neutral font-medium transition-colors">
                <span class="material-symbols-outlined text-[20px]">help</span>
                <span>Bantuan</span>
              </a>

              <div class="h-px bg-border-subtle my-2"></div>

              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 px-3.5 py-2.5 rounded-2xl text-red-600 hover:bg-red-50 transition-colors font-semibold">
                  <span class="material-symbols-outlined text-[20px]">logout</span>
                  <span>Keluar Akun</span>
                </button>
              </form>
            </nav>

          </div>
        </aside>

        <!-- RIGHT MAIN: Profile Form Workspace -->
        <section class="lg:col-span-8 xl:col-span-9 bg-white rounded-3xl border border-border-subtle shadow-sm p-6 sm:p-8 lg:p-10 flex flex-col gap-8">

          <!-- Section Header -->
          <div class="pb-3 border-b border-border-subtle">
            <h2 class="text-[22px] sm:text-[24px] font-bold text-ink-body tracking-tight">
              Informasi Profil
            </h2>
            <p class="text-[14px] text-ink-muted mt-1">
              Perbarui nama, foto profil, alamat, dan preferensi bacaanmu.
            </p>
          </div>

          <!-- Server validation errors -->
          @if ($errors->any())
            <div id="profile-errors" class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-red-700" role="alert">
              <span class="material-symbols-outlined mt-0.5 shrink-0 text-[20px]">error</span>
              <div class="flex-1 text-[13px] font-semibold">
                <p>Perubahan belum disimpan. Periksa kolom berikut:</p>
                <ul class="mt-1 list-disc pl-5 font-medium">
                  @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                  @endforeach
                </ul>
              </div>
            </div>
          @endif

          <form id="profile-form" class="space-y-6" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="remove_avatar" id="remove-avatar" value="0">

            <!-- Avatar Upload / Management Block -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-6 p-5 rounded-2xl bg-surface-neutral border border-border-subtle">
              <div class="relative shrink-0 flex items-center justify-center">
                <div id="form-avatar" data-avatar-url="{{ $avatarUrl }}" data-initials="{{ $initials }}" class="w-20 h-20 rounded-full bg-primary text-white text-[24px] font-bold flex items-center justify-center shadow-xs overflow-hidden">
                  @if ($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="Foto profil" class="w-full h-full object-cover">
                  @else
                    <span id="form-avatar-initials">{{ $initials }}</span>
                  @endif
                </div>
              </div>
              <div class="flex flex-col gap-1.5 flex-1">
                <span class="text-[14px] font-bold text-ink-body">Foto Profil</span>
                <p class="text-[13px] text-ink-muted">
                  Format berkas: JPG, PNG, atau WebP. Ukuran maksimal 2 MB.
                </p>
                <div class="flex items-center gap-3 mt-1.5">
                  <label class="cursor-pointer h-9 px-4 rounded-xl bg-white hover:bg-surface-soft border border-border-subtle text-primary font-bold text-[13px] shadow-xs transition-colors flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">upload</span>
                    <span>Ubah Foto</span>
                    <input id="photo-input" name="avatar" type="file" accept="image/png, image/jpeg, image/webp" class="hidden">
                  </label>
                  <button id="btn-delete-photo" type="button" class="{{ $avatarUrl ? '' : 'hidden' }} h-9 px-3 text-ink-muted hover:text-red-600 font-medium text-[13px] transition-colors">
                    Hapus Foto
                  </button>
                </div>
                @error('avatar')
                  <p class="text-[12px] text-red-600">{{ $message }}</p>
                @enderror
                <p id="photo-error" class="hidden text-[12px] text-red-600" role="alert"></p>
              </div>
            </div>

            <!-- Avatar picker: alternative to uploading a photo -->
            <fieldset id="avatar-picker" class="space-y-3">
              <legend class="text-[14px] font-bold text-ink-body">Atau pilih avatar</legend>
              <p class="text-[13px] text-ink-muted">Pilih salah satu avatar bawaan. Memilih avatar akan menggantikan foto yang kamu unggah.</p>
              <div class="flex flex-wrap gap-3" role="radiogroup" aria-label="Pilihan avatar">
                @foreach ($avatars as $key => $label)
                  <label class="relative cursor-pointer" title="{{ $label }}">
                    <input type="radio" name="avatar_preset" value="{{ $key }}" class="peer sr-only" data-avatar-src="{{ \App\Support\AvatarPresets::url($key) }}" @checked($chosenAvatar === $key)>
                    <span class="block h-14 w-14 overflow-hidden rounded-full ring-2 ring-transparent ring-offset-2 transition peer-checked:ring-primary peer-focus-visible:ring-primary hover:ring-border-subtle">
                      <img src="{{ \App\Support\AvatarPresets::url($key) }}" alt="{{ $label }}" class="h-full w-full object-cover" loading="lazy">
                    </span>
                    <span class="absolute -bottom-1 -right-1 hidden h-5 w-5 items-center justify-center rounded-full bg-primary text-white peer-checked:flex" aria-hidden="true">
                      <span class="material-symbols-outlined text-[14px]">check</span>
                    </span>
                  </label>
                @endforeach
              </div>
              @error('avatar_preset')
                <p class="text-[12px] text-red-600">{{ $message }}</p>
              @enderror
            </fieldset>

            <!-- Profile Fields Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

              <!-- Nama Lengkap (Full Width) -->
              <div class="space-y-1.5 md:col-span-2">
                <label for="full-name" class="block text-[13px] font-bold text-ink-body">
                  Nama Lengkap <span class="text-red-500">*</span>
                </label>
                <input id="full-name" name="name" type="text" required maxlength="120" autocomplete="name" class="{{ $field }} {{ $border('name') }}" value="{{ old('name', $user->name) }}">
                <p class="{{ $errors->has('name') ? '' : 'hidden' }} text-[12px] text-red-600" data-field-error="name">{{ $errors->first('name') }}</p>
              </div>

              <!-- Email (Read-Only Info Display) -->
              <div class="space-y-1.5">
                <label for="email" class="block text-[13px] font-bold text-ink-body">
                  Alamat Email
                </label>
                <input id="email" type="email" readonly class="w-full h-11 px-4 bg-surface-neutral text-ink-muted text-[14px] rounded-xl outline-none border border-border-subtle cursor-not-allowed select-all" value="{{ $user->email }}">
              </div>

              <!-- Nomor WhatsApp / HP -->
              <div class="space-y-1.5">
                <label for="phone" class="block text-[13px] font-bold text-ink-body">
                  Nomor WhatsApp / HP <span class="text-red-500">*</span>
                </label>
                <input id="phone" name="phone" type="tel" required maxlength="20" autocomplete="tel" inputmode="tel" class="{{ $field }} {{ $border('phone') }}" value="{{ old('phone', $profile?->phone) }}">
                <p class="{{ $errors->has('phone') ? '' : 'hidden' }} text-[12px] text-red-600" data-field-error="phone">{{ $errors->first('phone') }}</p>
              </div>

              <!-- Jenis kelamin -->
              <div class="space-y-1.5">
                <label for="gender" class="block text-[13px] font-bold text-ink-body">Jenis Kelamin</label>
                <select id="gender" name="gender" class="{{ $select }} {{ $border('gender') }}">
                  <option value="">Pilih jenis kelamin</option>
                  @foreach ($genders as $gender)
                    <option value="{{ $gender->value }}" @selected($selected['gender'] === $gender->value)>{{ $gender->label() }}</option>
                  @endforeach
                </select>
                @error('gender')
                  <p class="text-[12px] text-red-600">{{ $message }}</p>
                @enderror
              </div>

              <!-- Tanggal lahir -->
              <div class="space-y-1.5">
                <label for="birth-date" class="block text-[13px] font-bold text-ink-body">Tanggal Lahir</label>
                <input id="birth-date" name="birth_date" type="date" min="1900-01-01" max="{{ now()->toDateString() }}" autocomplete="bday" class="{{ $field }} {{ $border('birth_date') }}" value="{{ $selected['birth_date'] }}">
                <p class="{{ $errors->has('birth_date') ? '' : 'hidden' }} text-[12px] text-red-600" data-field-error="birth_date">{{ $errors->first('birth_date') }}</p>
              </div>

              <!-- Alamat (Shopee style: dropdown bertingkat) -->
              <fieldset id="address-fieldset" class="space-y-4 md:col-span-2 rounded-2xl border border-border-subtle p-5"
                        data-regencies-url="{{ route('regions.regencies') }}"
                        data-districts-url="{{ url('/wilayah/kabupaten-kota/__CODE__/kecamatan') }}"
                        data-villages-url="{{ url('/wilayah/kecamatan/__CODE__/desa') }}"
                        data-postal-url="{{ url('/wilayah/desa/__CODE__/kode-pos') }}">
                <legend class="px-2 text-[14px] font-bold text-ink-body">Alamat</legend>
                <p class="text-[13px] text-ink-muted -mt-2">Pilih wilayah di Jawa Barat dari Kabupaten/Kota hingga Desa/Kelurahan, isi kode pos (muncul saran otomatis), lalu tulis detail alamatmu.</p>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                  <div class="space-y-1.5">
                    <label for="regency" class="block text-[13px] font-bold text-ink-body">Kabupaten/Kota</label>
                    <select id="regency" name="regency_code" class="{{ $select }} {{ $border('regency_code') }}" data-level="regency">
                      <option value="">Pilih Kabupaten/Kota</option>
                      @foreach ($regencies as $region)
                        <option value="{{ $region->code }}" @selected($selected['regency_code'] === $region->code)>{{ $region->name }}</option>
                      @endforeach
                    </select>
                    @error('regency_code')
                      <p class="text-[12px] text-red-600">{{ $message }}</p>
                    @enderror
                  </div>
                  <div class="space-y-1.5">
                    <label for="district" class="block text-[13px] font-bold text-ink-body">Kecamatan</label>
                    <select id="district" name="district_code" class="{{ $select }} {{ $border('district_code') }}" data-level="district" @disabled(! $selected['regency_code'])>
                      <option value="">{{ $selected['regency_code'] ? 'Pilih Kecamatan' : 'Pilih Kabupaten/Kota dulu' }}</option>
                      @foreach ($districts as $region)
                        <option value="{{ $region->code }}" @selected($selected['district_code'] === $region->code)>{{ $region->name }}</option>
                      @endforeach
                    </select>
                    @error('district_code')
                      <p class="text-[12px] text-red-600">{{ $message }}</p>
                    @enderror
                  </div>
                  <div class="space-y-1.5">
                    <label for="village" class="block text-[13px] font-bold text-ink-body">Desa/Kelurahan</label>
                    <select id="village" name="village_code" class="{{ $select }} {{ $border('village_code') }}" data-level="village" @disabled(! $selected['district_code'])>
                      <option value="">{{ $selected['district_code'] ? 'Pilih Desa/Kelurahan' : 'Pilih Kecamatan dulu' }}</option>
                      @foreach ($villages as $region)
                        <option value="{{ $region->code }}" @selected($selected['village_code'] === $region->code)>{{ $region->name }}</option>
                      @endforeach
                    </select>
                    @error('village_code')
                      <p class="text-[12px] text-red-600">{{ $message }}</p>
                    @enderror
                  </div>
                  <div class="space-y-1.5">
                    <label for="postal-code" class="block text-[13px] font-bold text-ink-body">Kode Pos</label>
                    <input id="postal-code" name="postal_code" type="text" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" autocomplete="postal-code" list="postal-suggestions" placeholder="Contoh: 45366" class="{{ $field }} {{ $border('postal_code') }}" value="{{ $selected['postal_code'] }}">
                    <datalist id="postal-suggestions">
                      @foreach ($postalCodes as $postal)
                        <option value="{{ $postal }}"></option>
                      @endforeach
                    </datalist>
                    <p class="{{ $errors->has('postal_code') ? '' : 'hidden' }} text-[12px] text-red-600" data-field-error="postal_code">{{ $errors->first('postal_code') }}</p>
                  </div>
                </div>

                <div class="space-y-1.5">
                  <label for="address-detail" class="block text-[13px] font-bold text-ink-body">Detail Alamat</label>
                  <textarea id="address-detail" name="address_detail" rows="3" maxlength="500" placeholder="Nama jalan, nomor rumah, RT/RW, patokan (contoh: samping masjid)" class="w-full rounded-xl border {{ $border('address_detail') }} bg-surface-neutral px-4 py-3 text-[14px] text-ink-body outline-none transition-all placeholder:text-ink-muted focus:border-primary focus:bg-white focus:ring-2 focus:ring-[#673de633]">{{ old('address_detail', $profile?->address_detail) }}</textarea>
                  @error('address_detail')
                    <p class="text-[12px] text-red-600">{{ $message }}</p>
                  @enderror
                  <p class="{{ $errors->has('address_detail') ? 'hidden' : '' }} text-[12px] text-ink-muted" data-address-hint>Kosongkan semua kolom alamat jika belum ingin mengisinya.</p>
                </div>
                <p id="address-error" class="hidden text-[12px] text-red-600" role="alert"></p>
              </fieldset>

            </div>

            <!-- Form Action Buttons -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-3 pt-4 border-t border-border-subtle">
              <a href="{{ route('profile.show') }}" class="h-11 px-5 rounded-xl border border-border-subtle bg-white hover:bg-surface-neutral text-ink-body text-[14px] font-semibold transition-colors flex items-center justify-center">
                Batal
              </a>
              <button id="btn-save-profile" type="submit" class="h-11 px-6 rounded-xl bg-primary hover:bg-primary-hover text-white text-[14px] font-bold flex items-center justify-center gap-2 transition-all shadow-xs active:scale-[0.99] cursor-pointer disabled:cursor-not-allowed disabled:opacity-70">
                <span class="material-symbols-outlined text-[18px]" data-save-icon>save</span>
                <span data-save-label>Simpan Perubahan</span>
              </button>
            </div>

          </form>

        </section>

      </div>

    </div>
  </div>
@endsection
