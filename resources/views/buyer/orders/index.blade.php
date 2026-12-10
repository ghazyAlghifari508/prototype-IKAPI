{{--
  Riwayat Pesanan. Same IKAPI navbar, account sidebar, tabs and order cards;
  rows come from the authenticated buyer's persisted orders (BuyerOrderHistory).
  Lihat Rincian opens the dedicated /akun/pesanan/{order} page.
--}}

@php
    $counts = $counts ?? ['all' => 0, 'success' => 0, 'pending' => 0, 'failed' => 0, 'expired' => 0];
    $filter = $filter ?? 'all';
    $formatRupiah = static fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');
    $tabClass = static fn (string $key): string => 'tab-filter-btn px-4 py-2 rounded-xl transition-all '.($filter === $key
        ? 'bg-primary text-white shadow-xs'
        : 'bg-surface-neutral text-ink-muted hover:text-ink-body hover:bg-surface-soft');
    $tabUrl = static fn (string $key): string => $key === 'all' ? route('orders') : route('orders', ['status' => $key]);
    $badgeClass = static fn (string $status): string => match ($status) {
        'success' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'pending' => 'bg-amber-50 text-amber-700 border border-amber-200',
        'failed' => 'bg-red-50 text-red-700 border border-red-200',
        default => 'bg-gray-100 text-gray-700 border border-gray-200',
    };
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
      html, body { margin: 0; padding: 0; background-color: #ffffff; color: #222225; font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
      body { overflow-x: clip; }
      main > :first-child { margin-top: 0 !important; }
      main > :last-child { margin-bottom: 0 !important; }
    }
    .scrollbar-none::-webkit-scrollbar { display: none; }
    .scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }
}
</style>
@endpush

@section('title', 'Riwayat Pesanan — IKAPI Store Jawa Barat')
@section('header_z', 'z-40')
@section('account', 'member')
@section('search_placeholder', 'Cari judul buku, penulis, atau topik...')
@section('identity_ids', '1')
@section('main_pt', 'pt-28')
@section('main_class', 'min-h-[calc(100vh-16rem)]')

@section('content')
  <div class="flex flex-col w-full">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 w-full flex flex-col gap-6">

      @include('partials.buyer.account-mobile-menu', ['label' => 'Menu Akun: Riwayat Pesanan'])

      <!-- Page Header -->
      <div class="pb-2 border-b border-border-subtle">
        <h1 class="text-[30px] md:text-[34px] font-bold text-ink-body tracking-tight leading-tight">Riwayat Pesanan</h1>
        <p class="text-[15px] text-ink-muted mt-1">Lihat status dan rincian pembelian e-book kamu.</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <aside class="hidden lg:block lg:col-span-4 xl:col-span-3">
          @include('partials.buyer.account-sidebar', ['active' => 'orders'])
        </aside>

        <section class="lg:col-span-8 xl:col-span-9 flex flex-col gap-6">

          <!-- Status tabs -->
          <div class="flex items-center gap-2 overflow-x-auto scrollbar-none pb-1 border-b border-border-subtle text-[13px] font-semibold">
            <a id="tab-filter-all" href="{{ $tabUrl('all') }}" class="{{ $tabClass('all') }}">Semua ({{ $counts['all'] }})</a>
            <a id="tab-filter-success" href="{{ $tabUrl('success') }}" class="{{ $tabClass('success') }}">Berhasil ({{ $counts['success'] }})</a>
            <a id="tab-filter-pending" href="{{ $tabUrl('pending') }}" class="{{ $tabClass('pending') }}">Menunggu ({{ $counts['pending'] }})</a>
            <a id="tab-filter-failed" href="{{ $tabUrl('failed') }}" class="{{ $tabClass('failed') }}">Gagal ({{ $counts['failed'] }})</a>
            <a id="tab-filter-expired" href="{{ $tabUrl('expired') }}" class="{{ $tabClass('expired') }}">Kedaluwarsa ({{ $counts['expired'] }})</a>
          </div>

          <!-- Order cards -->
          <div id="orders-container" class="flex flex-col gap-4">
            @forelse ($orders as $order)
              @php
                  $mainBook = $order['books'][0] ?? null;
                  $otherCount = max(count($order['books']) - 1, 0);
                  $cover = $mainBook && $mainBook['cover'] !== ''
                      ? asset('assets/ikapi/'.$mainBook['cover'])
                      : asset('assets/ikapi/covers/B01.jpg');
                  $isSuccess = $order['status'] === 'success';
              @endphp
              <article class="order-card bg-white rounded-3xl border border-border-subtle p-5 sm:p-6 shadow-xs hover:border-primary/40 transition-all flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-border-subtle text-[13px]">
                  <div class="flex items-center gap-3">
                    <span class="font-bold text-ink-body font-mono">{{ $order['id'] }}</span>
                    <span class="text-ink-muted">{{ $order['date'] }}</span>
                  </div>
                  <div class="flex items-center gap-2">
                    @if ($order['is_simulated'])
                      <span class="px-2 py-0.5 rounded-full bg-surface-soft text-primary border border-[#673de633] text-[10px] font-bold">Mode Simulasi</span>
                    @endif
                    <span class="px-3 py-1 rounded-full text-[12px] font-bold {{ $badgeClass($order['status']) }}">{{ $order['statusLabel'] }}</span>
                  </div>
                </div>

                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                  <div class="flex items-center gap-4">
                    <div class="w-16 sm:w-20 aspect-[2/3] rounded-xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
                      <img src="{{ $cover }}" alt="{{ $mainBook ? 'Sampul '.$mainBook['title'] : 'Sampul buku' }}" class="w-full h-full object-cover">
                    </div>
                    <div class="flex flex-col gap-1 min-w-0">
                      <h3 class="text-[16px] font-bold text-ink-body leading-snug">{{ $mainBook['title'] ?? 'Pesanan tanpa buku' }}</h3>
                      @if ($mainBook && $mainBook['author'] !== '')
                        <p class="text-[13px] text-ink-muted">Penulis: {{ $mainBook['author'] }}</p>
                      @endif
                      @if ($otherCount > 0)
                        <p class="text-[12px] text-primary font-semibold">+{{ $otherCount }} buku lainnya</p>
                      @endif
                      @if ($isSuccess)
                        <p class="text-[12px] text-ink-muted">{{ $order['review_progress'] }}</p>
                      @endif
                    </div>
                  </div>

                  <div class="flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-border-subtle">
                    <div class="text-left sm:text-right">
                      <span class="text-[11px] text-ink-muted block uppercase tracking-wider">Total Pesanan</span>
                      <span class="text-[17px] font-bold text-ink-body font-sans">{{ $formatRupiah($order['total']) }}</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2 mt-1">
                      <a href="{{ $order['detail_url'] }}" class="h-9 px-4 rounded-xl border border-border-subtle bg-white hover:bg-surface-neutral text-ink-body text-[13px] font-semibold flex items-center transition-colors">
                        Lihat Rincian
                      </a>
                      @if ($isSuccess && $order['can_review'])
                        <a href="{{ $order['review_url'] }}" class="h-9 px-4 rounded-xl border border-primary text-primary hover:bg-surface-soft text-[13px] font-semibold flex items-center transition-colors">
                          Beri Ulasan
                        </a>
                      @elseif ($isSuccess && $order['all_reviewed'])
                        <a href="{{ $order['review_url'] }}" class="h-9 px-4 rounded-xl border border-border-subtle bg-white hover:bg-surface-neutral text-ink-body text-[13px] font-semibold flex items-center transition-colors">
                          Lihat Ulasan
                        </a>
                      @endif
                      @if ($order['status'] === 'pending' && $order['can_continue_payment'] && $order['continue_url'])
                        <a href="{{ $order['continue_url'] }}" class="h-9 px-4 rounded-xl bg-primary hover:bg-primary-hover text-white text-[13px] font-bold flex items-center gap-1 transition-colors shadow-xs">
                          <span>Lanjutkan Pembayaran</span>
                          <span class="material-symbols-outlined text-[16px]">payments</span>
                        </a>
                      @endif
                      @if ($isSuccess)
                        <a href="{{ route('library') }}" class="h-9 px-4 rounded-xl bg-primary hover:bg-primary-hover text-white text-[13px] font-bold flex items-center gap-1 transition-colors shadow-xs">
                          <span>Baca E-Book</span>
                          <span class="material-symbols-outlined text-[16px]">menu_book</span>
                        </a>
                      @endif
                    </div>
                  </div>
                </div>
              </article>
            @empty
              <div class="p-8 sm:p-14 rounded-3xl bg-white border border-border-subtle shadow-sm text-center flex flex-col items-center justify-center gap-3">
                <div class="w-36 sm:w-44 aspect-square flex items-center justify-center mb-1">
                  <img src="{{ asset('assets/ikapi/ilustration/cart_empty_state.svg') }}" alt="Belum Ada Pesanan" class="w-full h-full object-contain">
                </div>
                <h3 class="text-[20px] font-bold text-ink-body tracking-tight">Belum Ada Pesanan</h3>
                <p class="text-[14px] text-ink-muted max-w-sm">Kamu belum melakukan pembelian e-book dengan kriteria status ini.</p>
                <a href="{{ route('books.index') }}" class="mt-2 h-11 px-6 rounded-xl bg-primary hover:bg-primary-hover text-white text-[14px] font-bold flex items-center gap-2 transition-colors shadow-xs">
                  <span>Jelajahi Katalog Buku</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
              </div>
            @endforelse
          </div>

        </section>
      </div>
    </div>
  </div>
@endsection
