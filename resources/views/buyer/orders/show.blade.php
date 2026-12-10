{{--
  Rincian Pesanan. Dedicated page (replaces the order-detail modal).
  All numbers and statuses come from BuyerOrderQuery; prices are order snapshots.
--}}
@php
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
    $formatRupiah = static fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');
    $totalItems = count($order['items']);
    $singleItem = $totalItems === 1;

    $orderStatusLabel = match ($order['status']) {
        'paid' => 'Selesai',
        'awaiting_payment' => 'Menunggu Pembayaran',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
        default => ucfirst(str_replace('_', ' ', $order['status'])),
    };
    $paymentStatusLabel = match ($order['payment']['payment_status'] ?? null) {
        'paid' => 'Berhasil',
        'pending' => 'Menunggu',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
        default => 'Belum ada pembayaran',
    };
    $paymentStatusClass = match ($order['payment']['payment_status'] ?? null) {
        'paid' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'pending' => 'bg-amber-50 text-amber-700 border border-amber-200',
        'failed' => 'bg-red-50 text-red-700 border border-red-200',
        default => 'bg-gray-100 text-gray-700 border border-border-subtle',
    };
    $paymentMethod = $order['payment']['payment_method_label'] ?? 'Belum dipilih';
    $dateLabel = static function (?string $iso): string {
        if ($iso === null || $iso === '') {
            return '';
        }

        return \Carbon\CarbonImmutable::parse($iso)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB';
    };
    $reviewed = $order['review_progress']['reviewed'];
    $reviewTotal = $order['review_progress']['total'];
    $firstBookSlug = '';
    foreach ($order['items'] as $candidate) {
        if ($candidate['book_slug'] !== '') {
            $firstBookSlug = $candidate['book_slug'];
            break;
        }
    }
@endphp

@extends('layouts.public')

@push('head')
<style>
@layer utilities {
:root {
      --color-primary: #673de6;
      --color-primary-hover: #5025d1;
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
}
</style>
@endpush

@section('title', 'Rincian Pesanan '.$order['reference'].' — IKAPI Store Jawa Barat')
@section('header_z', 'z-40')
@section('account', 'member')
@section('search_placeholder', 'Cari judul buku, penulis, atau topik...')
@section('identity_ids', '1')
@section('main_pt', 'pt-28')
@section('main_class', 'min-h-[calc(100vh-16rem)]')

@section('content')
  <div class="flex flex-col w-full">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 w-full flex flex-col gap-6">

      @include('partials.buyer.account-mobile-menu', ['label' => 'Menu Akun: Rincian Pesanan'])

      <div class="pb-2 border-b border-border-subtle">
        <a href="{{ route('orders') }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-ink-muted hover:text-primary transition-colors">
          <span class="material-symbols-outlined text-[18px]">arrow_back</span>
          <span>Kembali ke Riwayat Pesanan</span>
        </a>
        <h1 class="mt-3 text-[30px] md:text-[34px] font-bold text-ink-body tracking-tight leading-tight">Rincian Pesanan</h1>
        <p class="text-[15px] text-ink-muted mt-1">Lihat rincian pembelian e-book kamu.</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <aside class="hidden lg:block lg:col-span-4 xl:col-span-3">
          @include('partials.buyer.account-sidebar', ['active' => 'orders'])
        </aside>

        <section class="lg:col-span-8 xl:col-span-9 flex flex-col gap-6">

          @if (session('status'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-semibold text-emerald-800" role="status">
              {{ session('status') }}
            </div>
          @endif

          <!-- Order information -->
          <div class="bg-white rounded-3xl border border-border-subtle p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-border-subtle">
              <div>
                <span class="text-[12px] font-bold text-ink-muted uppercase tracking-wider block mb-1">Nomor Pesanan</span>
                <span class="text-[17px] font-bold text-ink-body font-mono">{{ $order['reference'] }}</span>
                <p class="text-[13px] text-ink-muted mt-1">{{ $order['paid_at'] ? 'Dibayar '.$dateLabel($order['paid_at']) : $dateLabel($order['created_at']) }}</p>
              </div>
              <div class="text-right">
                <span class="block text-[11px] font-bold text-ink-muted uppercase tracking-wider mb-1">Status Pembayaran</span>
                <div class="flex items-center justify-end gap-2">
                  @if ($order['is_simulated'])
                    <span class="px-2 py-0.5 rounded-full bg-surface-soft text-primary border border-[#673de633] text-[10px] font-bold">Mode Simulasi</span>
                  @endif
                  <span class="px-3 py-1 rounded-full text-[12px] font-bold {{ $paymentStatusClass }}">{{ $paymentStatusLabel }}</span>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[13px]">
              <div>
                <span class="text-ink-muted block text-[11px] font-bold uppercase tracking-wider mb-1">Tanggal Pembelian</span>
                <span class="font-semibold text-ink-body">{{ $dateLabel($order['created_at']) }}</span>
              </div>
              <div>
                <span class="text-ink-muted block text-[11px] font-bold uppercase tracking-wider mb-1">Status Pesanan</span>
                <span class="font-semibold text-ink-body">{{ $orderStatusLabel }}</span>
              </div>
              <div>
                <span class="text-ink-muted block text-[11px] font-bold uppercase tracking-wider mb-1">Metode Pembayaran</span>
                <span class="font-semibold text-ink-body">{{ $paymentMethod }}</span>
              </div>
              <div>
                <span class="text-ink-muted block text-[11px] font-bold uppercase tracking-wider mb-1">Format Pembelian</span>
                <span class="font-semibold text-ink-body">E-Book Digital (Web Reader)</span>
              </div>
              @if ($order['status'] === 'awaiting_payment' && $order['payment_expires_at'])
                <div>
                  <span class="text-ink-muted block text-[11px] font-bold uppercase tracking-wider mb-1">Batas Pembayaran</span>
                  <span class="font-semibold text-ink-body">{{ $dateLabel($order['payment_expires_at']) }}</span>
                </div>
              @endif
              @if ($order['paid_at'])
                <div>
                  <span class="text-ink-muted block text-[11px] font-bold uppercase tracking-wider mb-1">Waktu Pembayaran</span>
                  <span class="font-semibold text-ink-body">{{ $dateLabel($order['paid_at']) }}</span>
                </div>
              @endif
            </div>
          </div>

          <!-- Purchased books -->
          <div class="bg-white rounded-3xl border border-border-subtle p-5 sm:p-6 shadow-xs space-y-4">
            <h2 class="text-[18px] font-bold text-ink-body tracking-tight">Buku yang Dibeli</h2>
            @forelse ($order['items'] as $item)
              @php($cover = $item['cover_path'] !== '' ? asset('assets/ikapi/'.$item['cover_path']) : asset('assets/ikapi/covers/B01.jpg'))
              <div class="flex items-start gap-4 py-4 {{ ! $loop->first ? 'border-t border-border-subtle' : '' }}">
                <div class="w-16 sm:w-20 aspect-[2/3] rounded-xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
                  <img src="{{ $cover }}" alt="Sampul {{ $item['book_title'] }}" class="w-full h-full object-cover">
                </div>
                <div class="flex flex-col gap-1 min-w-0 flex-1">
                  <span class="text-[15px] font-bold text-ink-body leading-snug">{{ $item['book_title'] }}</span>
                  @if ($item['book_author'] !== '')
                    <span class="text-[13px] text-ink-muted">Penulis: {{ $item['book_author'] }}</span>
                  @endif
                  <span class="text-[12px] text-ink-muted">{{ $item['quantity'] }}&times; {{ $formatRupiah($item['unit_price']) }}</span>
                  @if ($item['discount_amount'] > 0)
                    <span class="text-[12px] text-emerald-700 font-semibold">Diskon {{ $formatRupiah($item['discount_amount']) }}</span>
                  @endif
                </div>
                <div class="text-right shrink-0 flex flex-col items-end gap-2">
                  <div>
                    <span class="text-[11px] text-ink-muted uppercase tracking-wider block">Subtotal</span>
                    <span class="text-[15px] font-bold text-ink-body">{{ $formatRupiah($item['subtotal']) }}</span>
                  </div>
                  @if ($order['status'] === 'paid' && $item['can_read'] && $item['read_url'])
                    <a href="{{ $item['read_url'] }}" class="h-9 px-4 rounded-xl border border-border-subtle bg-white hover:bg-surface-neutral text-ink-body text-[13px] font-semibold flex items-center gap-1.5 transition-colors">
                      <span class="material-symbols-outlined text-[16px] text-primary">menu_book</span>
                      <span>Baca E-Book</span>
                    </a>
                  @endif
                </div>
              </div>
            @empty
              <p class="text-[14px] text-ink-muted">Pesanan ini tidak memiliki buku.</p>
            @endforelse
          </div>

          <!-- Payment summary -->
          <div class="bg-white rounded-3xl border border-border-subtle p-5 sm:p-6 shadow-xs space-y-2 text-[14px]">
            <h2 class="text-[18px] font-bold text-ink-body tracking-tight mb-3">Ringkasan Pembayaran</h2>
            <div class="flex justify-between text-ink-muted">
              <span>Subtotal Buku</span>
              <span class="text-ink-body font-medium">{{ $formatRupiah($order['subtotal']) }}</span>
            </div>
            @if ($order['discount_total'] > 0)
              <div class="flex justify-between text-ink-muted">
                <span>Diskon</span>
                <span class="text-emerald-700 font-medium">-{{ $formatRupiah($order['discount_total']) }}</span>
              </div>
            @endif
            <div class="flex justify-between text-ink-muted">
              <span>Biaya Layanan &amp; Transaksi</span>
              @if ($order['service_fee'] > 0)
                <span class="text-ink-body font-medium">{{ $formatRupiah($order['service_fee']) }}</span>
              @else
                <span class="text-emerald-700 font-medium">Gratis</span>
              @endif
            </div>
            <div class="flex justify-between text-ink-body font-bold text-[16px] pt-2 border-t border-border-subtle">
              <span>Total Pembayaran</span>
              <span class="text-primary font-bold">{{ $formatRupiah($order['total']) }}</span>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex flex-wrap items-center gap-3">
            @if ($order['status'] === 'paid')
              <a href="{{ $links('library') }}" class="h-11 px-5 rounded-xl bg-primary hover:bg-primary-hover text-white text-[13px] font-bold flex items-center gap-2 transition-colors shadow-xs">
                <span class="material-symbols-outlined text-[18px]">local_library</span>
                <span>Buka Perpustakaan Saya</span>
              </a>
              @if ($firstBookSlug !== '')
                <a href="{{ $links('reader', ['book' => $firstBookSlug]) }}" class="h-11 px-5 rounded-xl border border-border-subtle bg-white hover:bg-surface-neutral text-ink-body text-[13px] font-semibold flex items-center gap-2 transition-colors">
                  <span class="material-symbols-outlined text-[18px]">menu_book</span>
                  <span>Baca E-Book</span>
                </a>
              @endif
            @elseif ($order['actions']['can_resume_payment'] && $order['payment'])
              <a href="{{ $links('cart') }}?payment={{ $order['payment']['payment_id'] }}" class="h-11 px-5 rounded-xl bg-primary hover:bg-primary-hover text-white text-[13px] font-bold flex items-center gap-2 transition-colors shadow-xs">
                <span class="material-symbols-outlined text-[18px]">payments</span>
                <span>Lanjutkan Pembayaran</span>
              </a>
            @endif
            <a href="{{ route('orders') }}" class="h-11 px-5 rounded-xl border border-border-subtle bg-white hover:bg-surface-neutral text-ink-body text-[13px] font-semibold flex items-center gap-2 transition-colors">
              Kembali ke Riwayat
            </a>
          </div>

          <!-- Review section -->
          @if ($order['review_eligible'])
            <div id="ulasan-pembelian" class="bg-white rounded-3xl border border-border-subtle p-5 sm:p-6 shadow-xs space-y-5">
              <div class="space-y-1 pb-4 border-b border-border-subtle">
                <h2 class="text-[18px] font-bold text-ink-body tracking-tight">Ulasan Pembelian</h2>
                <p class="text-[14px] text-ink-muted">Bagikan pengalaman membaca buku yang telah kamu beli.</p>
                @if ($reviewTotal > 1)
                  <p class="text-[13px] font-semibold text-primary">{{ $reviewed }} dari {{ $reviewTotal }} buku telah diulas</p>
                @endif
              </div>

              @foreach ($order['items'] as $item)
                @php($cover = $item['cover_path'] !== '' ? asset('assets/ikapi/'.$item['cover_path']) : asset('assets/ikapi/covers/B01.jpg'))
                <div class="py-4 {{ ! $loop->first ? 'border-t border-border-subtle' : '' }}" data-review-item>
                  @if ($item['review'])
                    <div class="flex items-start gap-4">
                      <div class="w-16 sm:w-20 aspect-[2/3] rounded-xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
                        <img src="{{ $cover }}" alt="Sampul {{ $item['book_title'] }}" class="w-full h-full object-cover">
                      </div>
                      <div class="flex flex-col gap-1.5 min-w-0">
                        <span class="text-[15px] font-bold text-ink-body leading-snug">{{ $item['book_title'] }}</span>
                        @if ($item['book_author'] !== '')
                          <span class="text-[13px] text-ink-muted">{{ $item['book_author'] }}</span>
                        @endif
                        <span class="text-[12px] font-semibold text-emerald-700">Sudah diulas</span>
                        <span class="flex items-center gap-0.5" aria-label="{{ $item['review']['rating'] }} dari 5 bintang">
                          @for ($star = 1; $star <= 5; $star++)
                            <span class="material-symbols-outlined text-[18px] {{ $star <= $item['review']['rating'] ? 'text-amber-400' : 'text-[#d1d5db]' }}">star</span>
                          @endfor
                        </span>
                        @if ($item['review']['comment'])
                          <p class="text-[14px] text-ink-body leading-relaxed">{{ $item['review']['comment'] }}</p>
                        @endif
                        <span class="text-[12px] text-ink-muted">Diulas pada {{ $item['review']['published_at'] ? \Carbon\CarbonImmutable::parse($item['review']['published_at'])->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') : '' }}</span>
                      </div>
                    </div>
                  @elseif ($singleItem)
                    @include('partials.buyer.orders.review-form', ['item' => $item, 'order' => $order])
                  @else
                    <div class="flex items-start justify-between gap-4">
                      <div class="flex items-start gap-4 min-w-0">
                        <div class="w-14 aspect-[2/3] rounded-lg overflow-hidden bg-surface-neutral border border-border-subtle shrink-0">
                          <img src="{{ $cover }}" alt="Sampul {{ $item['book_title'] }}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex flex-col gap-0.5 min-w-0">
                          <span class="text-[14px] font-bold text-ink-body">{{ $item['book_title'] }}</span>
                          <span class="text-[12px] text-ink-muted">{{ $item['book_author'] }}</span>
                          <span class="text-[12px] font-semibold text-amber-600">Belum diulas</span>
                        </div>
                      </div>
                      <button type="button" data-review-toggle class="h-9 px-4 rounded-xl border border-primary text-primary hover:bg-surface-soft text-[13px] font-semibold transition-colors shrink-0">
                        Beri Ulasan
                      </button>
                    </div>
                    <div class="hidden mt-4" data-review-panel>
                      @include('partials.buyer.orders.review-form', ['item' => $item, 'order' => $order])
                    </div>
                  @endif
                </div>
              @endforeach
            </div>
          @endif

        </section>
      </div>
    </div>
  </div>
@endsection

@push('overlays')
  <x-ikapi.toast />
@endpush
