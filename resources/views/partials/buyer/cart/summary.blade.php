{{--
  Checkout summary + CTA - owner: Ghazy. Extracted verbatim from buyer/checkout/cart.blade.php.
  `triggerDirectPaymentModal()` is still the prototype inline handler; B9 binds it in
  resources/js/ikapi/checkout/checkout.js and routes it through the cart handoff.
--}}
        <!-- RIGHT COLUMN: Order Summary (4 Cols, Sticky on Desktop) -->
        <aside class="lg:col-span-4 lg:sticky lg:top-36 w-full">
          <div class="bg-white rounded-3xl p-6 border border-border-subtle shadow-sm flex flex-col gap-5">
            <h2 class="text-[18px] font-bold text-ink-body pb-3 border-b border-border-subtle">
              Ringkasan Pesanan
            </h2>

            <div class="flex flex-col gap-3 text-[14px]">
              <div class="flex items-center justify-between">
                <span class="text-ink-muted">Subtotal</span>
                <span id="summary-subtotal" class="font-bold text-ink-body font-sans">Rp {{ number_format($cartTotal ?? 103000, 0, ',', '.') }}</span>
              </div>
              <div class="flex items-center justify-between text-ink-muted">
                <span>Biaya Layanan &amp; Lisensi</span>
                <span class="text-emerald-700 font-bold">Gratis</span>
              </div>
            </div>

            <div class="pt-3 border-t border-border-subtle flex items-baseline justify-between">
              <span class="text-[15px] font-bold text-ink-body">Total Pembayaran</span>
              <span id="summary-total" class="text-[24px] font-bold text-primary font-sans leading-none">
                Rp {{ number_format($cartTotal ?? 103000, 0, ',', '.') }}
              </span>
            </div>

            <!-- Directly opens Custom Midtrans Snap Modal (Redundant confirmation modal eliminated!) -->
            <button id="btn-checkout" type="button" class="w-full h-12 rounded-xl bg-primary hover:bg-primary-hover text-white text-[15px] font-bold flex items-center justify-center gap-2 transition-all shadow-xs active:scale-[0.99] cursor-pointer" onclick="triggerDirectPaymentModal()">
              <span>Lanjut ke Pembayaran</span>
              <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
          </div>
        </aside>
