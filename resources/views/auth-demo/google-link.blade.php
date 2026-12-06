{{--
  Confirm the password of an existing account to connect it with the Google account that just signed in (POST /masuk/google/hubungkan).
  Source: docs/design/prototype-copy/user/lupa_kata_sandi_desktop.html (249 lines). Markup, classes, ids and copy are verbatim; only links,
  asset URLs and the shell come from the app. See docs/migration/p6-buyer-flows.md.
--}}

@php
    /** Links to screens of later phases resolve to '#' until their route exists: no dead route errors, no fake pages. */
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
@endphp

@extends('layouts.auth')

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
        background-color: #f5f5f6;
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

@section('title', 'Hubungkan Akun Google — IKAPI Store Jawa Barat')

@section('alt', 'Ilustrasi Pemulihan Akun IKAPI Store')

@section('width', 'md')

@section('stack', 'space-y-6')

@section('image_wrap', '1')

@section('content')
  <div class="space-y-1">
    <h1 class="text-[24px] sm:text-[26px] font-bold text-ink-body tracking-tight leading-snug">
      Hubungkan akun Google
    </h1>
    <p class="text-[14px] text-ink-muted">
      Email <strong class="text-ink-body break-all">{{ $email }}</strong> sudah terdaftar di IKAPI Store. Masukkan kata sandi akun tersebut untuk menghubungkannya dengan Google. Setelah itu kamu bisa masuk dengan Google.
    </p>
  </div>

  <form id="google-link-form" class="space-y-4" method="POST" action="{{ route('login.google.link.store') }}" novalidate>
    @csrf

    <div class="space-y-1.5">
      <label for="link-password" class="block text-[13px] font-bold text-ink-body">Kata Sandi Akun <span class="text-red-500">*</span></label>
      <div class="relative flex items-center">
        <span class="pointer-events-none absolute left-0 pl-3.5 text-ink-muted"><span class="material-symbols-outlined text-[19px]">key</span></span>
        <input id="link-password" name="password" type="password" autocomplete="current-password" required maxlength="1024" autofocus placeholder="Kata sandi akun IKAPI Store" aria-describedby="link-password-error" class="h-11 w-full rounded-xl border {{ $errors->has('password') ? 'border-red-300' : 'border-border-subtle' }} bg-surface-neutral pl-10 pr-10 text-[14px] text-ink-body outline-none transition-all placeholder:text-ink-muted focus:border-primary focus:bg-white focus:ring-2 focus:ring-[#673de633]">
        <button type="button" data-toggle-password="link-password" aria-label="Tampilkan kata sandi" class="focus-ring absolute right-2.5 rounded p-1 text-ink-muted transition-colors hover:text-ink-body">
          <span class="material-symbols-outlined text-[19px]">visibility</span>
        </button>
      </div>
      <p id="link-password-error" class="{{ $errors->has('password') ? '' : 'hidden' }} text-[12px] text-red-600" role="alert">{{ $errors->first('password') }}</p>
    </div>

    <button id="google-link-submit" type="submit" class="w-full h-11 rounded-xl bg-primary hover:bg-primary-hover text-white text-[14px] font-bold flex items-center justify-center gap-2 transition-all shadow-xs active:scale-[0.99] cursor-pointer disabled:cursor-not-allowed disabled:opacity-70">
      <span data-submit-label>Hubungkan &amp; Masuk</span>
      <span class="material-symbols-outlined text-[18px]" data-submit-icon>link</span>
    </button>
  </form>

  <div class="pt-2 flex flex-col items-center gap-2 text-[13.5px]">
    <a href="{{ route('password.request') }}" class="text-[12.5px] text-ink-muted hover:text-primary transition-colors">Lupa kata sandi?</a>
    <a href="{{ route('login') }}" data-auth-swap="back" class="text-primary hover:text-primary-hover font-semibold inline-flex items-center gap-1.5 hover:underline">
      <span class="material-symbols-outlined text-[16px]">arrow_back</span>
      <span>Batal, kembali ke Masuk</span>
    </a>
  </div>
@endsection
