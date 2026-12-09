{{--
  Cart line list - owner: Falih. Extracted verbatim from buyer/checkout/cart.blade.php (B9 Task H).
  Two prototype articles keep their ids/data-* attributes and Tailwind classes unchanged; the cart
  module reads them and this list is rendered from the server cart ($cart from CartPageController, C-07).
--}}
        <!-- LEFT COLUMN: Book List (8 Cols) -->
        <div class="lg:col-span-8 flex flex-col gap-4">
          <h2 class="text-[18px] font-bold text-ink-body">
            Buku di Keranjang
          </h2>

          @foreach ($cart['items'] as $line)
          <!-- BOOK ITEM (server cart line) -->
          <article class="cart-item bg-white rounded-3xl p-5 border border-border-subtle shadow-xs hover:border-[#673de666] transition-all flex flex-col sm:flex-row gap-5 items-start sm:items-center {{ $line['available'] ? '' : 'opacity-70' }}" id="cart-item-{{ $line['book_id'] }}" data-id="{{ $line['book_id'] }}" data-price="{{ $line['available'] ? $line['price'] : 0 }}" data-title="{{ $line['title'] }}" data-cover="{{ $line['cover_path'] }}" @unless ($line['available']) data-unavailable="true" @endunless>
            <div class="w-20 sm:w-24 aspect-[2/3] rounded-2xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
              <img src="{{ asset('assets/ikapi/'.$line['cover_path']) }}" alt="Sampul {{ $line['title'] }}" class="w-full h-full object-cover">
            </div>
            <div class="flex-1 min-w-0 flex flex-col justify-between py-1 w-full sm:w-auto">
              <div>
                <h3 class="text-[16px] font-bold text-ink-body leading-snug truncate">
                  {{ $line['title'] }}
                </h3>
                <p class="text-[13px] text-ink-muted mt-0.5">
                  {{ $line['author_name'] }} • E-Book
                </p>
                @unless ($line['available'])
                <p class="text-[12px] font-semibold text-red-600 mt-1">Tidak tersedia saat ini</p>
                @endunless
              </div>
              <div class="mt-4 pt-2.5 border-t border-border-subtle flex items-center justify-between">
                <span class="text-[18px] font-bold text-ink-body font-sans">
                  Rp {{ number_format($line['price'], 0, ',', '.') }}
                </span>
                <div class="flex items-center gap-2">
                  <button type="button" aria-label="Hapus dari Keranjang" class="h-9 px-3 rounded-xl text-red-600 hover:bg-red-50 text-[13px] font-semibold flex items-center gap-1 transition-colors cursor-pointer" onclick="removeCartItem({{ $line['book_id'] }})">
                    <span class="material-symbols-outlined text-[17px]">delete</span>
                    <span>Hapus</span>
                  </button>
                </div>
              </div>
            </div>
          </article>
          @endforeach

        </div>
