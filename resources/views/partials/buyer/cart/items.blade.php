{{--
  Cart line list. Rendered from the authenticated buyer's persisted cart rows
  (`CartService::summary()`), so ids, prices and eligibility all come from MySQL.
--}}
@php
    $items = $cart['items'] ?? [];
    $formatRupiah = static fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');
    $fallbackCover = asset('assets/ikapi/covers/B01.jpg');
@endphp
        <!-- LEFT COLUMN: Book List (8 Cols) -->
        <div class="lg:col-span-8 flex flex-col gap-4">
          <h2 class="text-[18px] font-bold text-ink-body">
            Buku di Keranjang
          </h2>

          @foreach ($items as $item)
            @php($cover = $item['cover_path'] !== '' ? asset('assets/ikapi/'.$item['cover_path']) : $fallbackCover)
            <article class="cart-item bg-white rounded-3xl p-5 border border-border-subtle shadow-xs hover:border-[#673de666] transition-all flex flex-col sm:flex-row gap-5 items-start sm:items-center"
                     id="cart-item-{{ $item['cart_item_id'] }}"
                     data-cart-item-id="{{ $item['cart_item_id'] }}"
                     data-book-id="{{ $item['book_id'] }}"
                     data-book-slug="{{ $item['slug'] }}"
                     data-effective-price="{{ $item['effective_unit_price'] }}"
                     data-line-total="{{ $item['line_total'] }}">
              <div class="w-20 sm:w-24 aspect-[2/3] rounded-2xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
                <img src="{{ $cover }}" alt="Sampul {{ $item['title'] }}" class="w-full h-full object-cover">
              </div>
              <div class="flex-1 min-w-0 flex flex-col justify-between py-1 w-full sm:w-auto">
                <div>
                  <h3 class="text-[16px] font-bold text-ink-body leading-snug truncate">{{ $item['title'] }}</h3>
                  <p class="text-[13px] text-ink-muted mt-0.5">{{ $item['author'] }} &bull; E-Book</p>
                </div>
                <div class="mt-4 pt-2.5 border-t border-border-subtle flex items-center justify-between">
                  <span class="text-[18px] font-bold text-ink-body font-sans">
                    @if ($item['discount_percent'] > 0)
                      <span class="text-[13px] text-ink-muted line-through mr-1.5">{{ $formatRupiah($item['unit_price']) }}</span>
                    @endif
                    {{ $formatRupiah($item['effective_unit_price']) }}
                  </span>
                  <div class="flex items-center gap-2">
                    <button type="button" aria-label="Hapus dari Keranjang" class="h-9 px-3 rounded-xl text-red-600 hover:bg-red-50 text-[13px] font-semibold flex items-center gap-1 transition-colors cursor-pointer" onclick="removeCartItem({{ $item['book_id'] }})">
                      <span class="material-symbols-outlined text-[17px]">delete</span>
                      <span>Hapus</span>
                    </button>
                  </div>
                </div>
              </div>
            </article>
          @endforeach

        </div>
