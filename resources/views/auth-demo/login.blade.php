{{--
  Buyer/publisher login. Real Laravel session authentication (POST /masuk, shared credential verification);
  markup and copy stay as the prototype. Source: docs/design/prototype-copy/user/masuk_login_desktop.html.
--}}

@php
    /** Links to screens of later phases resolve to '#' until their route exists: no dead route errors, no fake pages. */
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
@endphp

@extends('layouts.auth')

@push('head')
<style>
@layer utilities {
html, body { margin: 0; padding: 0; }
    body { font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; overflow-x: clip; }
    .focus-ring:focus-visible { outline: 2px solid #673de6; outline-offset: 2px; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    @media (prefers-reduced-motion: reduce) { *, *::before, *::after { transition: none !important; animation: none !important; } }
}
</style>
@endpush

@section('title', 'Masuk — IKAPI Jawa Barat')

@section('alt', 'Ilustrasi membaca IKAPI Store')

@section('width', 'md')

@section('content')
  <!-- Role tabs -->
  <div data-role-tabs class="flex items-center gap-1 rounded-xl border border-border-subtle bg-surface-neutral p-1" role="tablist" aria-label="Pilih jenis akun">
    <button type="button" id="tab-buyer" role="tab" aria-selected="true" aria-controls="auth-panel" class="role-tab focus-ring flex-1 rounded-lg px-3 py-2 text-[13px] font-bold text-primary">
      Pembeli
    </button>
    <button type="button" id="tab-publisher" role="tab" aria-selected="false" aria-controls="auth-panel" class="role-tab focus-ring flex-1 rounded-lg px-3 py-2 text-[13px] font-semibold text-ink-muted hover:text-ink-body">
      Penerbit
    </button>
  </div>

  <div class="space-y-1">
    <h1 class="text-[24px] sm:text-[26px] font-bold tracking-tight leading-snug text-ink-body" id="auth-heading">Selamat Datang Kembali</h1>
    <p class="text-[14px] text-ink-muted" id="auth-description">Masuk untuk melanjutkan membaca koleksi bukumu.</p>
  </div>

  <!-- Error banner -->
  <div class="{{ $errors->any() ? 'flex' : 'hidden' }} items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-red-700" id="validation-banner" role="alert">
    <span class="material-symbols-outlined mt-0.5 shrink-0 text-[20px]">error</span>
    <p class="flex-1 text-[13px] font-semibold" id="error-title">{{ $errors->first() ?: 'Kredensial belum lengkap' }}</p>
    <button type="button" class="focus-ring text-ink-muted hover:text-ink-body" aria-label="Tutup pesan" onclick="hideBanner()">
      <span class="material-symbols-outlined text-[18px]">close</span>
    </button>
  </div>

  <!-- Login form -->
  <form class="space-y-4" id="auth-form" method="POST" action="{{ route('login.store') }}" novalidate="">
    @csrf
    <input type="hidden" name="next" value="{{ request('next') }}">
    <input type="hidden" name="portal" id="portal-field" value="{{ in_array(old('portal'), ['buyer', 'publisher'], true) ? old('portal') : (request('role') === 'publisher' ? 'publisher' : 'buyer') }}">
    <div class="space-y-1.5">
      <label class="block text-[13px] font-bold text-ink-body" for="email-field">Alamat Email <span class="text-red-500">*</span></label>
      <div class="relative flex items-center">
        <span class="pointer-events-none absolute left-0 pl-3.5 text-ink-muted">
          <span class="material-symbols-outlined text-[19px]">alternate_email</span>
        </span>
        <input id="email-field" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required="" placeholder="nama@email.com" aria-describedby="email-error-msg" class="h-11 w-full rounded-xl border border-border-subtle bg-surface-neutral pl-10 pr-4 text-[14px] text-ink-body outline-none transition-all placeholder:text-ink-muted focus:border-primary focus:bg-white focus:ring-2 focus:ring-[#673de633]">
      </div>
      <p id="email-error-msg" class="{{ $errors->has('email') ? '' : 'hidden' }} text-[12px] text-red-600">{{ $errors->first('email') }}</p>
    </div>

    <div class="space-y-1.5">
      <div class="flex items-center justify-between">
        <label class="text-[13px] font-bold text-ink-body" for="password-field">Kata Sandi <span class="text-red-500">*</span></label>
        <a id="forgot-link" data-auth-swap="forward" class="focus-ring rounded text-[12px] font-semibold text-primary transition-colors hover:text-primary-hover hover:underline" href="{{ $links('password.request') }}">Lupa kata sandi?</a>
      </div>
      <div class="relative flex items-center">
        <span class="pointer-events-none absolute left-0 pl-3.5 text-ink-muted">
          <span class="material-symbols-outlined text-[19px]">key</span>
        </span>
        <input id="password-field" name="password" type="password" autocomplete="current-password" required="" placeholder="Masukkan kata sandi" aria-describedby="password-error-msg" class="h-11 w-full rounded-xl border border-border-subtle bg-surface-neutral pl-10 pr-10 text-[14px] text-ink-body outline-none transition-all placeholder:text-ink-muted focus:border-primary focus:bg-white focus:ring-2 focus:ring-[#673de633]">
        <button type="button" id="toggle-pw-btn" aria-label="Tampilkan kata sandi" class="focus-ring absolute right-2.5 rounded p-1 text-ink-muted transition-colors hover:text-ink-body">
          <span class="material-symbols-outlined text-[19px]" id="pw-visibility-icon">visibility</span>
        </button>
      </div>
      <p id="password-error-msg" class="{{ $errors->has('password') ? '' : 'hidden' }} text-[12px] text-red-600">{{ $errors->first('password') }}</p>
    </div>

    <label class="flex items-center gap-2 text-[13px] select-none">
      <input type="checkbox" id="remember-device" name="remember" value="1" checked="" class="h-4 w-4 cursor-pointer rounded border-border-subtle accent-primary text-primary">
      <span class="text-ink-muted">Ingat saya di peramban ini</span>
    </label>

    <button type="submit" id="submit-btn" class="focus-ring flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary text-[14px] font-bold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-70">
      <span id="submit-label">Masuk ke Akun</span>
      <span class="material-symbols-outlined text-[18px]" id="submit-icon">arrow_forward</span>
    </button>
  </form>

  <!-- Buyer-only Google sign-in -->
  <div id="google-block" class="space-y-4">
    <div class="relative flex items-center justify-center py-1">
      <div class="w-full border-t border-border-subtle"></div>
      <span class="absolute bg-white px-3 text-[12px] font-medium uppercase tracking-wider text-ink-muted">atau masuk dengan</span>
    </div>
    <a id="google-btn" href="{{ route('login.google') }}" class="focus-ring flex h-11 w-full items-center justify-center gap-3 rounded-xl border border-border-subtle bg-white text-[14px] font-semibold text-ink-body transition-colors hover:bg-surface-soft">
      <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24">
        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"></path>
        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"></path>
        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"></path>
        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"></path>
      </svg>
      <span>Lanjutkan dengan Google</span>
    </a>
  </div>

  <!-- Role-aware secondary navigation -->
  <div class="pt-1 text-center">
    <p class="text-[13px] text-ink-muted" id="switch-text">Belum memiliki akun IKAPI Store?</p>
    <a id="switch-link" data-auth-swap="forward" class="focus-ring mt-1 inline-block rounded text-[13px] font-semibold text-primary hover:text-primary-hover hover:underline" href="{{ $links('register') }}">Daftar Sekarang</a>
  </div>

  <p class="text-center text-[12px] text-ink-muted">
    <a class="focus-ring rounded hover:underline" href="{{ $links('home') }}">Kembali ke Beranda</a>
  </p>
@endsection
