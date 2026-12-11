{{--
  Dashboard penerbit: KPI, grafik 30 hari, transaksi terbaru.
  Source: docs/design/prototype-copy/penerbit/dashboard_penerbit_desktop.html (workspace markup verbatim; shell from layouts.publisher).
  Routing/handlers: resources/js/ikapi/p8/dashboard.js
--}}

@extends('layouts.publisher')

@section('title', 'Dashboard Penerbit — IKAPI Jawa Barat')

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
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
  }
  ::-webkit-scrollbar { width: 10px; height: 10px; }
  ::-webkit-scrollbar-thumb { background: #DCDCE2; border-radius: 9999px; }
}
</style>
@endpush

@section('content')
  <!-- Page heading + actions -->
  <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
    <div class="min-w-0">
      <h1 class="text-[26px] font-bold leading-tight tracking-tight text-ink lg:text-[30px]">Dashboard Penerbit</h1>
      <p class="mt-1 text-[14px] text-muted">Ringkasan aktivitas penerbitan buku, performa penjualan, dan saldo pencairan.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <a href="{{ route('publisher.payouts') }}" data-path="laporan-penjualan" class="focus-ring inline-flex h-10 items-center gap-2 rounded-xl border border-border px-4 text-[14px] font-semibold text-ink transition-colors hover:bg-neutral">
        <span class="material-symbols-outlined text-[18px]">summarize</span>
        <span>Laporan Penjualan</span>
      </a>
      <a href="{{ route('publisher.books') }}" data-path="tambah-buku" class="focus-ring inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-[14px] font-semibold text-white transition-colors hover:bg-primary-hover">
        <span class="material-symbols-outlined text-[20px]">add</span>
        <span>Tambah Buku Baru</span>
      </a>
    </div>
  </div>

  <!-- ========== MAIN DATA VIEW ========== -->
  <div id="view-data">

    <!-- KPI CARDS -->
    <div id="kpi-container" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <div class="rounded-2xl border border-border bg-white p-5">
        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted">Buku Aktif</p>
        <p class="num mt-3 text-[30px] font-bold leading-none tracking-tight text-ink" id="kpi-books-val">4</p>
        <p class="mt-3 text-[13px] leading-snug text-muted" id="kpi-books-sub">4 judul terbit dari 5 judul di katalog</p>
      </div>
      <div class="rounded-2xl border border-border bg-white p-5">
        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted">Buku Terjual</p>
        <p class="num mt-3 text-[30px] font-bold leading-none tracking-tight text-ink" id="kpi-sold-val">103</p>
        <p class="mt-3 text-[13px] leading-snug text-muted" id="kpi-sold-sub">103 eksemplar terjual pada katalog</p>
      </div>
      <div class="rounded-2xl border border-border bg-white p-5">
        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted">Pendapatan Bersih</p>
        <p class="num mt-3 whitespace-nowrap text-[26px] font-bold leading-none tracking-tight text-ink" id="kpi-rev-val">Rp 1.485.000</p>
        <p class="mt-3 text-[13px] leading-snug text-muted" id="kpi-rev-sub">Akumulasi neto setelah bagi hasil platform</p>
      </div>
      <div class="rounded-2xl border border-border bg-white p-5">
        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-muted">Saldo Tersedia</p>
        <p class="num mt-3 whitespace-nowrap text-[26px] font-bold leading-none tracking-tight text-ink" id="kpi-bal-val">Rp 840.000</p>
        <p class="mt-3 text-[13px] leading-snug text-muted" id="kpi-bal-sub">Dapat diajukan untuk pencairan</p>
      </div>
    </div>

    <!-- ANALYTICS -->
    <div id="analytics-container" class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">

      <!-- Sales trend -->
      <section aria-labelledby="chart-title" id="chart-panel" class="rounded-2xl border border-border bg-white p-5 lg:col-span-2 lg:p-6">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
          <div>
            <h2 id="chart-title" class="text-[17px] font-bold tracking-tight text-ink">Tren Penjualan E-Book</h2>
            <p class="mt-0.5 text-[13px] text-muted">Jumlah eksemplar digital terjual per hari</p>
          </div>
          <div role="group" aria-label="Pilih periode grafik" class="flex shrink-0 items-center gap-1 rounded-xl border border-border bg-neutral p-1">
            <button type="button" data-period="7" disabled="" aria-disabled="true" title="Data tersedia untuk 30 hari terakhir" class="period-btn focus-ring cursor-not-allowed rounded-lg px-3 py-1.5 text-[12px] font-semibold text-muted/60">7 Hari</button>
            <button type="button" data-period="30" aria-pressed="true" class="period-btn focus-ring rounded-lg bg-white px-3 py-1.5 text-[12px] font-bold text-primary shadow-sm">30 Hari</button>
            <button type="button" data-period="90" disabled="" aria-disabled="true" title="Data tersedia untuk 30 hari terakhir" class="period-btn focus-ring cursor-not-allowed rounded-lg px-3 py-1.5 text-[12px] font-semibold text-muted/60">90 Hari</button>
          </div>
        </div>

        <!-- Chart: empty (State A) -->
        <div id="chart-state-a" class="flex min-h-[240px] flex-col justify-center rounded-xl border border-dashed border-border px-4 py-10 text-center">
          <p class="text-[14px] font-semibold text-ink">Belum ada data penjualan pada periode ini</p>
          <p class="mx-auto mt-1.5 max-w-sm text-[13px] leading-relaxed text-muted">Penjualan akan tercatat otomatis setelah pembeli menyelesaikan pembayaran e-book.</p>
        </div>

        <!-- Chart: loaded (State B) -->
        <div id="chart-state-b" class="hidden">
          <div class="relative">
            <svg id="sales-chart" viewBox="0 0 680 220" class="h-[240px] w-full" role="img" aria-labelledby="chart-title chart-desc">
              <desc id="chart-desc">Grafik garis penjualan harian 30 hari.</desc>
            </svg>
          </div>
          <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-divider pt-3">
            <span class="flex items-center gap-1.5 text-[12px] text-muted">
              <span class="h-2 w-2.5 rounded-full bg-primary"></span>
              <span>Penjualan harian (eksemplar)</span>
            </span>
            <span class="text-[12px] text-muted"></span>
          </div>
        </div>
      </section>

      <!-- Buyer evaluation -->
      <section aria-labelledby="eval-title" id="eval-panel" class="rounded-2xl border border-border bg-white p-5 lg:p-6">
        <div class="mb-4">
          <h2 id="eval-title" class="text-[17px] font-bold tracking-tight text-ink">Aktivitas Ulasan Pembeli</h2>
          <p class="mt-0.5 text-[13px] leading-snug text-muted">Ringkasan ulasan yang masuk pada katalog penerbit</p>
        </div>

        <!-- Review activity derived from Ulasan Pembeli -->
        <div id="eval-state-a" class="rounded-xl border border-dashed border-border px-4 py-10 text-center">
          <p class="text-[14px] font-semibold text-ink">Belum ada ulasan</p>
          <p class="mx-auto mt-1.5 max-w-[15rem] text-[13px] leading-relaxed text-muted">Ulasan muncul setelah pembeli menyelesaikan bacaan.</p>
        </div>

        <div id="eval-state-b" class="hidden">
          <div id="eval-body" class="space-y-3"></div>
          <a href="{{ route('publisher.reviews') }}" class="focus-ring mt-4 inline-flex items-center gap-1 rounded text-[13px] font-semibold text-primary hover:text-primary-hover">
            <span>Lihat Ulasan Pembeli</span>
            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
          </a>
        </div>
      </section>

      </div>

    <!-- TRANSACTIONS -->
    <section aria-labelledby="table-title" id="table-container" class="rounded-2xl border border-border bg-white">
      <div class="flex flex-col gap-2 border-b border-divider p-5 sm:flex-row sm:items-center sm:justify-between lg:px-6">
        <div>
          <h2 id="table-title" class="text-[17px] font-bold tracking-tight text-ink">Transaksi Penjualan Terbaru</h2>
        </div>
        <a href="{{ route('publisher.orders') }}" data-path="lihat-semua-pesanan" class="focus-ring inline-flex items-center gap-1 rounded-lg text-[13px] font-semibold text-primary hover:text-primary-hover">
          <span>Lihat Semua Pesanan</span>
          <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
        </a>
      </div>

      <!-- Empty -->
      <div id="table-state-a" class="px-5 py-12 text-center lg:px-6">
        <p class="text-[15px] font-semibold text-ink">Belum Ada Transaksi Penjualan</p>
        <p class="mx-auto mt-1.5 max-w-md text-[13px] leading-relaxed text-muted">Transaksi penjualan akan muncul di sini setelah pembayaran terkonfirmasi.</p>
      </div>

      <!-- Filled -->
      <div id="table-state-b" class="hidden overflow-x-auto">
        <table class="w-full min-w-[820px] border-collapse text-left">
          <caption class="sr-only">Transaksi penjualan terbaru pada katalog penerbit</caption>
          <thead>
            <tr class="border-b border-border bg-neutral text-[11px] uppercase tracking-[0.1em] text-muted">
              <th scope="col" class="whitespace-nowrap px-5 py-3 font-bold lg:px-6">No. Pesanan</th>
              <th scope="col" class="whitespace-nowrap px-4 py-3 font-bold">Tanggal &amp; Waktu</th>
              <th scope="col" class="px-4 py-3 font-bold">Judul Buku</th>
              <th scope="col" class="whitespace-nowrap px-4 py-3 font-bold">Format</th>
              <th scope="col" class="whitespace-nowrap px-4 py-3 text-right font-bold">Pendapatan Neto</th>
              <th scope="col" class="whitespace-nowrap px-4 py-3 pr-5 text-right font-bold lg:pr-6">Status Transaksi</th>
            </tr>
          </thead>
          <tbody class="text-[13px]"></tbody>
        </table>
      </div>
    </section>

  </div>
@endsection

@push('head')
<script>
  window.IKAPI_P8 = { page: 'dashboard' };
  window.IKAPI_P8_DATA = @json($portal);
</script>
@endpush
