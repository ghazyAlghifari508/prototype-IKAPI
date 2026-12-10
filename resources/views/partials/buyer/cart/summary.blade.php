{{--
  Cart summary. Amounts are server-computed by CartService (browser data-price is presentation only).
--}}
@php
    $formatRupiah = static fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');
    $subtotal = (int) ($cart['subtotal'] ?? 0);
    $serviceFee = (int) ($cart['service_fee'] ?? 0);
    $discountTotal = (int) ($cart['discount_total'] ?? 0);
    $total = (int) ($cart['total'] ?? 0);
@endphp
        <!-- RIGHT COLUMN: Order Summary (4 Cols, Sticky on Desktop) -->
        <aside class="lg:col-span-4 lg:sticky lg:top-36 w-full">
          <div class="bg-white rounded-3xl p-6 border border-border-subtle shadow-sm flex flex-col gap-5">
            <h2 class="text-[18px] font-bold text-ink-body pb-3 border-b border-border-subtle">
              Ringkasan Pesanan
            </h2>

            <div class="flex flex-col gap-3 text-[14px]">
              <div class="flex items-center justify-between">
                <span class="text-ink-muted">Subtotal</span>
                <span id="summary-subtotal" class="font-bold text-ink-body font-sans" data-cart-subtotal>{{ $formatRupiah($subtotal) }}</span>
              </div>
              @if ($discountTotal > 0)
                <div class="flex items-center justify-between">
                  <span class="text-ink-muted">Diskon</span>
                  <span id="summary-discount" class="font-bold text-emerald-700 font-sans">-{{ $formatRupiah($discountTotal) }}</span>
                </div>
              @endif
              <div class="flex items-center justify-between text-ink-muted">
                <span>Biaya Layanan &amp; Lisensi</span>
                @if ($serviceFee > 0)
                  <span id="summary-service-fee" class="font-bold text-ink-body font-sans">{{ $formatRupiah($serviceFee) }}</span>
                @else
                  <span id="summary-service-fee" class="text-emerald-700 font-bold">Gratis</span>
                @endif
              </div>
            </div>

            <div class="pt-3 border-t border-border-subtle flex items-baseline justify-between">
              <span class="text-[15px] font-bold text-ink-body">Total Pembayaran</span>
              <span id="summary-total" class="text-[24px] font-bold text-primary font-sans leading-none" data-cart-total>
                {{ $formatRupiah($total) }}
              </span>
            </div>

            <button id="btn-checkout" type="button" class="w-full h-12 rounded-xl bg-primary hover:bg-primary-hover text-white text-[15px] font-bold flex items-center justify-center gap-2 transition-all shadow-xs active:scale-[0.99] cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed" onclick="triggerDirectPaymentModal()">
              <span>Lanjut ke Pembayaran</span>
              <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
          </div>
        </aside>
