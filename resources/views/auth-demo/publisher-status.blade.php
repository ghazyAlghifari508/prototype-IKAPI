{{--
  Publisher application status ("menunggu verifikasi admin"). Rendered from the persisted publisher profile
  (and the latest rejection reason recorded by an administrator): the page never stores or invents a status.
  Source markup: docs/design/prototype-copy/user/status_pendaftaran_penerbit_desktop.html. Classes and copy are kept;
  the localStorage record and the demo preview chips were removed.
--}}

@php
    /** Links to screens of later phases resolve to '#' until their route exists: no dead route errors, no fake pages. */
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';

    $states = [
        'pending' => [
            'label' => 'Menunggu persetujuan',
            'icon' => 'hourglass_top',
            'heading' => 'Pendaftaran penerbit sedang ditinjau',
            'description' => 'Data pendaftaranmu sudah diterima. Tim IKAPI sedang memeriksa pengajuan sebelum akun penerbit dapat digunakan.',
            'detailStatus' => 'Dalam peninjauan',
            'next' => 'Admin IKAPI akan memeriksa data pendaftaranmu. Setelah disetujui, kamu dapat mengakses Dashboard Penerbit.',
            'notice' => ['heading' => 'Dashboard belum dapat diakses', 'text' => 'Akses tersedia setelah pendaftaran disetujui.'],
        ],
        'approved' => [
            'label' => 'Disetujui',
            'icon' => 'check_circle',
            'heading' => 'Pendaftaran penerbit disetujui',
            'description' => 'Akun penerbitmu sudah disetujui. Kamu sekarang dapat mengakses Dashboard Penerbit.',
            'detailStatus' => 'Disetujui',
            'next' => 'Gunakan akun penerbitmu untuk masuk ke Dashboard Penerbit dan mulai mengelola katalog.',
            'notice' => null,
        ],
        'rejected' => [
            'label' => 'Tidak disetujui',
            'icon' => 'cancel',
            'heading' => 'Pendaftaran penerbit belum dapat disetujui',
            'description' => 'Pengajuan pendaftaranmu belum disetujui oleh tim IKAPI.',
            'detailStatus' => 'Tidak disetujui',
            'next' => 'Kamu dapat menghubungi tim IKAPI untuk menanyakan data yang perlu diperbaiki.',
            'notice' => ['heading' => 'Dashboard belum dapat diakses', 'text' => 'Akses tersedia setelah pendaftaran disetujui.'],
        ],
    ];

    $key = $application['status'] ?? 'pending';
    $state = $states[$key] ?? $states['pending'];

    $submittedAt = $application['submitted_at'] ?? null;
    $submittedLabel = $submittedAt
        ? $submittedAt->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i').' WIB'
        : null;

    $primary = 'focus-ring inline-flex h-11 items-center justify-center rounded-xl bg-primary px-5 text-[14px] font-bold text-white transition-colors hover:bg-primary-hover';
    $secondary = 'focus-ring inline-flex h-11 items-center justify-center rounded-xl border border-border-subtle bg-white px-5 text-[14px] font-semibold text-ink-body transition-colors hover:bg-surface-neutral';
@endphp

@extends('layouts.plain')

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

@section('title', 'Status Pendaftaran Penerbit — IKAPI Jawa Barat')

@section('body_class', 'min-h-screen bg-surface-neutral text-ink-body antialiased')

@section('content')
  <header class="border-b border-border-subtle bg-white">
      <div class="mx-auto flex h-16 w-full max-w-[1080px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ $links('home') }}" class="flex items-center gap-3" aria-label="Beranda IKAPI Jawa Barat">
          <img src="{{ asset('assets/ikapi/logo-ikapi-jabar.png') }}" alt="Logo IKAPI Jawa Barat" class="h-7 w-auto object-contain">
          <span class="text-[14px] font-semibold text-ink-muted">IKAPI Store</span>
        </a>
        <span class="text-[13px] font-semibold text-ink-muted">Status Pendaftaran</span>
      </div>
    </header>
  <main class="mx-auto w-full max-w-[1080px] px-4 py-8 sm:px-6 sm:py-12 lg:px-8">

      <div class="mx-auto w-full max-w-[640px]">

        <section class="rounded-2xl border border-border-subtle bg-white px-5 py-7 sm:px-8 sm:py-9" aria-labelledby="status-heading">

          <!-- Status -->
          <p id="status-line" class="flex items-center gap-2 text-[13px] font-semibold text-ink-muted" role="status" aria-live="polite">
            <span class="material-symbols-outlined text-[18px]" id="status-icon" aria-hidden="true">{{ $state['icon'] }}</span>
            <span id="status-label">{{ $state['label'] }}</span>
          </p>

          <h1 id="status-heading" class="mt-3 text-[22px] font-bold leading-snug tracking-tight text-ink-body sm:text-[24px]">
            {{ $state['heading'] }}
          </h1>
          <p id="status-description" class="mt-2 text-[14px] leading-relaxed text-ink-muted">
            {{ $state['description'] }}
          </p>

          <!-- Detail pengajuan -->
          <div id="detail-block" class="mt-7 border-t border-border-subtle pt-6">
            <h2 class="text-[12.5px] font-bold uppercase tracking-[0.06em] text-ink-muted">Detail pengajuan</h2>
            @if ($application)
              <dl class="mt-3 space-y-3 text-[14px]" id="detail-rows">
                <div class="flex items-start justify-between gap-4">
                  <dt class="text-ink-muted">Nama penerbit</dt>
                  <dd id="detail-name" class="max-w-[62%] break-words text-right font-semibold text-ink-body">{{ $application['name'] }}</dd>
                </div>
                @if ($application['member_number'])
                  <div class="flex items-start justify-between gap-4">
                    <dt class="text-ink-muted">Nomor anggota IKAPI</dt>
                    <dd id="detail-member" class="text-right font-semibold text-ink-body">{{ $application['member_number'] }}</dd>
                  </div>
                @endif
                <div class="flex items-start justify-between gap-4">
                  <dt class="text-ink-muted">Tanggal pengajuan</dt>
                  <dd id="detail-date" class="text-right font-semibold text-ink-body">{{ $submittedLabel ?? '-' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-4">
                  <dt class="text-ink-muted">Status</dt>
                  <dd id="detail-status" class="text-right font-semibold text-ink-body">{{ $state['detailStatus'] }}</dd>
                </div>
              </dl>
            @else
              <p id="detail-empty" class="mt-3 text-[13px] leading-relaxed text-ink-muted">
                Data pengajuan tidak ditemukan untuk akun ini. Hubungi admin IKAPI untuk bantuan.
              </p>
            @endif
          </div>

          <!-- Alasan penolakan (only when the administrator recorded one) -->
          @if ($key === 'rejected')
            <div id="reason-block" class="mt-7 border-t border-border-subtle pt-6">
              <h2 class="text-[12.5px] font-bold uppercase tracking-[0.06em] text-ink-muted">Alasan penolakan</h2>
              <p id="reason-text" class="mt-2 text-[14px] leading-relaxed text-ink-body">{{ ($application['reason'] ?? null) ?: 'Belum ada alasan penolakan yang dicatat. Hubungi Admin IKAPI untuk informasi lanjutan.' }}</p>
            </div>
          @endif

          <!-- Next steps -->
          <div class="mt-7 border-t border-border-subtle pt-6">
            <h2 id="next-heading" class="text-[14px] font-bold text-ink-body">Apa selanjutnya?</h2>
            <p id="next-text" class="mt-1.5 text-[14px] leading-relaxed text-ink-muted">{{ $state['next'] }}</p>
          </div>

          <!-- Access notice -->
          @if ($state['notice'])
            <div id="notice-block" class="mt-6 rounded-xl border border-border-subtle bg-surface-neutral px-4 py-3.5">
              <p id="notice-heading" class="text-[13.5px] font-bold text-ink-body">{{ $state['notice']['heading'] }}</p>
              <p id="notice-text" class="mt-1 text-[13px] leading-relaxed text-ink-muted">{{ $state['notice']['text'] }}</p>
            </div>
          @endif

          <!-- Actions for the current status -->
          <div class="mt-7 flex flex-col gap-2.5 sm:flex-row-reverse sm:justify-start" id="action-block">
            @if ($key === 'approved')
              <a href="{{ $links('publisher.dashboard') }}" class="{{ $primary }}">Masuk ke Dashboard</a>
            @elseif ($key === 'pending')
              <a href="{{ route('publisher.status', ['periksa' => 1]) }}" class="{{ $primary }}">Periksa Status</a>
            @else
              <a href="{{ $links('help.chatbot') }}" class="{{ $primary }}">Hubungi Admin</a>
            @endif

            <form method="POST" action="{{ route('logout') }}" class="contents">
              @csrf
              <button type="submit" class="{{ $secondary }}">Keluar dari Akun</button>
            </form>
          </div>
        </section>

      </div>
    </main>
@endsection
