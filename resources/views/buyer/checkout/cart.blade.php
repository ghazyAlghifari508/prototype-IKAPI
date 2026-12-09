{{--
  Cart and simulated checkout (payment selector, status states, invoice drawer). No payment gateway.
  Source: docs/design/prototype-copy/user/keranjang_pembayaran_terpadu_desktop.html (910 lines). Markup, classes, ids and copy are verbatim; only links,
  asset URLs and the shell come from the app. See docs/migration/p6-buyer-flows.md.
--}}

@php
    /** Links to screens of later phases resolve to '#' until their route exists: no dead route errors, no fake pages. */
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
    $cartBooks = $cartBooks ?? null;
    $cartEmpty = is_array($cartBooks) && count($cartBooks) === 0;
    $cartCount = is_array($cartBooks) ? count($cartBooks) : 2;
    $cartTotal = is_array($cartBooks)
        ? array_sum(array_map(static fn ($book): int => (int) $book->price, $cartBooks))
        : 103000;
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

@section('title', 'Keranjang Belanja — IKAPI Store Jawa Barat')

@section('header_z', 'z-40')

@section('current_route', 'cart')

@section('cart_count', '2')

@section('search_placeholder', 'Cari judul, penulis, atau topik buku...')

@section('main_pt', 'pt-28')

@section('main_class', 'min-h-[calc(100vh-16rem)]')

@section('content')
  <div class="flex flex-col w-full">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 w-full">

      <!-- Page Header -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-border-subtle mb-8">
        <div class="flex flex-col gap-1">
          <h1 class="text-[28px] sm:text-[34px] font-bold text-ink-body tracking-tight leading-tight">
            Keranjang Belanja
          </h1>
          <p id="cart-item-count" class="text-[14px] sm:text-[15px] text-ink-muted">
            {{ $cartCount }} buku
          </p>
        </div>
      </div>

      <!-- VIEW 1: ACTIVE FILLED CART (Grid Layout) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start {{ $cartEmpty ? 'hidden' : '' }}" id="cart-filled-view">

        @include('partials.buyer.cart.items')

        @include('partials.buyer.cart.summary')


      </div>

      <!-- VIEW 2: EMPTY CART STATE (Directly on canvas, zero box/border) -->
      <div class="w-full max-w-xl mx-auto py-12 text-center flex flex-col items-center gap-4 {{ $cartEmpty ? '' : 'hidden' }}" id="cart-empty-view">
        <div class="w-44 sm:w-52 aspect-square flex items-center justify-center">
          <img src="{{ asset('assets/ikapi/ilustration/cart_empty_state.svg') }}" alt="Keranjang Belanja Kosong" class="w-full h-full object-contain">
        </div>
        <div class="space-y-1">
          <h2 class="text-[22px] sm:text-[24px] font-bold text-ink-body tracking-tight">
            Keranjang Belanja Kosong
          </h2>
          <p class="text-[14px] sm:text-[15px] text-ink-muted">
            Belum ada e-book di keranjang belanja Anda.
          </p>
        </div>
        <a href="{{ $links('books.index') }}" data-path="katalog-buku" class="mt-2 inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-primary hover:bg-primary-hover text-white text-[14px] font-bold transition-colors shadow-xs">
          <span class="material-symbols-outlined text-[18px]">explore</span>
          <span>Lihat Katalog Buku</span>
        </a>
      </div>

    </div>
  </div>
@endsection

@push('overlays')
  @include('partials.buyer.checkout.payment-modal')
@endpush
