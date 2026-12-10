{{--
  Log Audit: jejak keputusan administrator dari tabel `admin_audit_logs` (ADM-8).
  Halaman dirender server-side; filter dan paginasi memakai query string.
  Shell (topbar, sidebar, banner) berasal dari layouts.admin - struktur dan kelas mengikuti monitoring.blade.php.
--}}

@extends('layouts.admin')

@section('title', 'Log Audit - Portal Administrator IKAPI Jawa Barat')

@section('manual_shell', '1')

@push('head')
<style>
@layer utilities {
:root { --topbar-h: 64px; --sidebar-w: 248px; }
  html, body { margin: 0; padding: 0; }
  body { font-family: 'DM Sans', system-ui, sans-serif; background: #FFFFFF; color: #222225; }
  .shell-main { margin-left: 0; }
  @media (min-width: 1024px) { .shell-main { margin-left: var(--sidebar-w); } }
  .banner-bleed { margin-left: 0; }
  @media (min-width: 1024px) { .banner-bleed { margin-left: calc(-1 * var(--sidebar-w)); } }
  #publisher-sidebar { top: var(--topbar-h); }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
  .num { font-variant-numeric: tabular-nums; }
  .focus-ring:focus-visible { outline: 2px solid #673DE6; outline-offset: 2px; }
  .focus-ring-light:focus-visible { outline: 2px solid #FFFFFF; outline-offset: 2px; }
  #publisher-sidebar { transform: translateX(-100%); transition: transform .22s ease; }
  #publisher-sidebar.is-open { transform: translateX(0); }
  @media (min-width: 1024px) { #publisher-sidebar { transform: none; transition: none; } }
  @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
  ::-webkit-scrollbar { width: 10px; height: 10px; }
  ::-webkit-scrollbar-thumb { background: #DCDCE2; border-radius: 9999px; }
}
</style>
@endpush

@php
    $activeFilters = array_filter($filters, static fn ($value): bool => $value !== null && $value !== '');
@endphp

@section('content')
  <!-- Heading -->
  <div class="mb-4 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
    <div class="min-w-0">
      <h1 class="text-[26px] font-bold leading-tight tracking-tight text-ink lg:text-[30px]">Log Audit</h1>
      <p class="mt-1 text-[14px] text-muted">Riwayat keputusan administratif: penerbit, katalog, ulasan, dan pencairan.</p>
    </div>
    <p class="num text-[13px] text-muted">Total <span class="font-semibold text-ink">{{ $logs->total() }}</span> catatan</p>
  </div>

  <!-- Filters -->
  <section aria-labelledby="filter-title" class="mb-4 rounded-2xl border border-border bg-white p-5">
    <h2 id="filter-title" class="text-[15px] font-bold tracking-tight text-ink">Filter Catatan</h2>
    <form id="audit-filter" method="GET" action="{{ route('admin.audit-log') }}" class="mt-3 flex flex-wrap items-end gap-3">
      <div class="w-full sm:w-52">
        <label for="action-filter" class="mb-1.5 block text-[12px] font-semibold text-muted">Aksi</label>
        <select id="action-filter" name="action" class="h-10 w-full rounded-xl border border-border bg-white px-3 text-[13.5px] font-medium text-ink outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
          <option value="">Semua Aksi</option>
          @foreach ($actions as $action)
            <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ $actionLabels[$action] ?? $action }}</option>
          @endforeach
        </select>
      </div>
      <div class="w-full sm:w-48">
        <label for="target-filter" class="mb-1.5 block text-[12px] font-semibold text-muted">Jenis Target</label>
        <select id="target-filter" name="target_type" class="h-10 w-full rounded-xl border border-border bg-white px-3 text-[13.5px] font-medium text-ink outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
          <option value="">Semua Target</option>
          @foreach ($targetTypes as $targetType)
            <option value="{{ $targetType }}" @selected($filters['target_type'] === $targetType)>{{ $targetType }}</option>
          @endforeach
        </select>
      </div>
      <div class="min-w-[220px] flex-1">
        <label for="audit-search" class="mb-1.5 block text-[12px] font-semibold text-muted">Cari Aktor atau Target</label>
        <div class="relative">
          <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[19px] text-muted">search</span>
          <input id="audit-search" name="q" type="search" value="{{ $filters['q'] }}" autocomplete="off" placeholder="Nama, email, atau ID target..." class="h-10 w-full rounded-xl border border-border bg-white pl-10 pr-3 text-[14px] text-ink outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15">
        </div>
      </div>
      <div>
        <label for="audit-from" class="mb-1.5 block text-[12px] font-semibold text-muted">Dari Tanggal</label>
        <input id="audit-from" name="from" type="date" value="{{ $filters['from'] }}" class="num h-10 rounded-xl border border-border bg-white px-3 text-[13.5px] text-ink outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
      </div>
      <div>
        <label for="audit-to" class="mb-1.5 block text-[12px] font-semibold text-muted">Sampai Tanggal</label>
        <input id="audit-to" name="to" type="date" value="{{ $filters['to'] }}" class="num h-10 rounded-xl border border-border bg-white px-3 text-[13.5px] text-ink outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
      </div>
      <button type="submit" class="focus-ring inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-[13.5px] font-semibold text-white hover:bg-primary-hover">
        <span class="material-symbols-outlined text-[18px]">filter_alt</span>
        <span>Terapkan</span>
      </button>
      <a href="{{ route('admin.audit-log') }}" class="focus-ring inline-flex h-10 items-center rounded-xl border border-border px-4 text-[13.5px] font-semibold text-ink hover:bg-neutral">Reset</a>
    </form>
    <p class="mt-3 text-[12px] leading-relaxed text-muted">Filter aksi, target, aktor, dan rentang tanggal (zona waktu Asia/Jakarta) berlaku pada tabel di bawah.</p>
  </section>

  <!-- Table -->
  <section aria-labelledby="table-title" class="overflow-hidden rounded-2xl border border-border bg-white">
    <div class="flex flex-col gap-2 border-b border-divider p-5 sm:flex-row sm:items-center sm:justify-between lg:px-6">
      <div>
        <h2 id="table-title" class="text-[17px] font-bold tracking-tight text-ink">Riwayat Aktivitas</h2>
        <p id="table-sub" class="num mt-0.5 text-[13px] text-muted">Menampilkan {{ $logs->count() }} dari {{ $logs->total() }} catatan</p>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table id="audit-table" class="w-full min-w-[980px] border-collapse text-left {{ $logs->isEmpty() ? 'hidden' : '' }}">
        <caption class="sr-only">Riwayat keputusan administratif sesuai filter aktif</caption>
        <thead>
          <tr class="border-b border-border bg-white text-[11px] uppercase tracking-[0.1em] text-muted">
            <th scope="col" class="w-48 px-5 py-3 font-bold lg:px-6">Waktu</th>
            <th scope="col" class="w-56 px-4 py-3 font-bold">Aktor</th>
            <th scope="col" class="w-56 px-4 py-3 font-bold">Aksi</th>
            <th scope="col" class="w-40 px-4 py-3 font-bold">Target</th>
            <th scope="col" class="px-4 py-3 pr-5 font-bold lg:pr-6">Ringkasan</th>
          </tr>
        </thead>
        <tbody id="audit-rows" class="text-[13px]">
          @foreach ($logs as $log)
            <tr class="border-b border-divider align-top transition-colors hover:bg-soft">
              <td class="num whitespace-nowrap px-5 py-3.5 text-muted lg:px-6">
                {{ $log->created_at === null ? '-' : $log->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB' }}
              </td>
              <td class="px-4 py-3.5">
                <p class="text-[13.5px] font-semibold leading-snug text-ink">{{ $log->actor_name }}</p>
                <p class="mt-0.5 break-words text-[12px] text-muted">{{ $log->actor_email }}</p>
              </td>
              <td class="px-4 py-3.5">
                <p class="text-[13px] font-medium text-ink">{{ $actionLabels[$log->action] ?? $log->action }}</p>
                <p class="mt-0.5 font-mono text-[11.5px] text-muted">{{ $log->action }}</p>
              </td>
              <td class="px-4 py-3.5 text-ink">
                @if ($log->target_type === null)
                  <span class="text-muted">-</span>
                @else
                  <span class="num">{{ $log->target_type }} #{{ $log->target_id }}</span>
                @endif
              </td>
              <td class="px-4 py-3.5 pr-5 lg:pr-6">
                @if (empty($log->meta))
                  <span class="text-[12px] text-muted">-</span>
                @else
                  <code class="block max-w-[420px] break-all rounded-lg bg-neutral px-2 py-1 text-[11.5px] leading-relaxed text-ink">{{ json_encode($log->meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @if ($logs->isEmpty())
      <div id="audit-empty" class="px-5 py-14 text-center">
        <p class="text-[15px] font-semibold text-ink">Belum Ada Catatan Audit</p>
        <p class="mx-auto mt-1.5 max-w-sm text-[13px] leading-relaxed text-muted">
          @if ($activeFilters === [])
            Belum ada keputusan administratif yang tercatat pada sistem.
          @else
            Tidak ada catatan yang cocok dengan filter yang dipilih.
          @endif
        </p>
      </div>
    @elseif ($logs->hasPages())
      <div class="border-t border-border px-5 py-3 lg:px-6">
        {{ $logs->links() }}
      </div>
    @endif
  </section>
@endsection

@push('head')
<script>
  window.IKAPI_P9 = { page: 'audit-log' };
</script>
@endpush
