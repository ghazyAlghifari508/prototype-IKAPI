{{--
  Cart line list - owner: Falih. Extracted verbatim from buyer/checkout/cart.blade.php (B9 Task H).
  Two prototype articles keep their ids/data-* attributes and Tailwind classes unchanged; the cart
  module reads them and the future server-side cart implementation will render this list instead.
--}}
        <!-- LEFT COLUMN: Book List (8 Cols) -->
        <div class="lg:col-span-8 flex flex-col gap-4">
          <h2 class="text-[18px] font-bold text-ink-body">
            Buku di Keranjang
          </h2>

@if (isset($cartBooks) && $cartBooks !== null)
            @foreach ($cartBooks as $book)
              @php
                  $cover = filled($book->cover_path) ? asset('assets/ikapi/'.$book->cover_path) : asset('assets/ikapi/covers/B01.jpg');
                  $price = (int) $book->price;
              @endphp
              <article class="cart-item bg-white rounded-3xl p-5 border border-border-subtle shadow-xs hover:border-[#673de666] transition-all flex flex-col sm:flex-row gap-5 items-start sm:items-center" id="cart-item-{{ $book->id }}" data-id="{{ $book->id }}" data-slug="{{ $book->slug }}" data-price="{{ $price }}" data-title="{{ $book->title }}" data-cover="{{ $book->cover_path }}">
                <div class="w-20 sm:w-24 aspect-[2/3] rounded-2xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
                  <img src="{{ $cover }}" alt="Sampul {{ $book->title }}" class="w-full h-full object-cover">
                </div>
                <div class="flex-1 min-w-0 flex flex-col justify-between py-1 w-full sm:w-auto">
                  <div>
                    <h3 class="text-[16px] font-bold text-ink-body leading-snug truncate">{{ $book->title }}</h3>
                    <p class="text-[13px] text-ink-muted mt-0.5">{{ $book->author_name }} &bull; E-Book</p>
                  </div>
                  <div class="mt-4 pt-2.5 border-t border-border-subtle flex items-center justify-between">
                    <span class="text-[18px] font-bold text-ink-body font-sans">Rp {{ number_format($price, 0, ',', '.') }}</span>
                    <div class="flex items-center gap-2">
                      <button type="button" aria-label="Hapus dari Keranjang" class="h-9 px-3 rounded-xl text-red-600 hover:bg-red-50 text-[13px] font-semibold flex items-center gap-1 transition-colors cursor-pointer" onclick="removeCartItem({{ $book->id }})">
                        <span class="material-symbols-outlined text-[17px]">delete</span>
                        <span>Hapus</span>
                      </button>
                    </div>
                  </div>
                </div>
              </article>
            @endforeach
          @else
          <!-- BOOK ITEM 1 -->
          <article class="cart-item bg-white rounded-3xl p-5 border border-border-subtle shadow-xs hover:border-[#673de666] transition-all flex flex-col sm:flex-row gap-5 items-start sm:items-center" id="cart-item-1" data-id="1" data-price="45000" data-title="Laskar Aksara Pasundan" data-cover="../../assets/covers/laskar-aksara-pasundan.jpg">
            <div class="w-20 sm:w-24 aspect-[2/3] rounded-2xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
              <img src="{{ asset('assets/ikapi/covers/laskar-aksara-pasundan.jpg') }}" alt="Sampul Laskar Aksara Pasundan" class="w-full h-full object-cover">
            </div>
            <div class="flex-1 min-w-0 flex flex-col justify-between py-1 w-full sm:w-auto">
              <div>
                <h3 class="text-[16px] font-bold text-ink-body leading-snug truncate">
                  Laskar Aksara Pasundan
                </h3>
                <p class="text-[13px] text-ink-muted mt-0.5">
                  Ayi R. Kurnia • E-Book
                </p>
              </div>
              <div class="mt-4 pt-2.5 border-t border-border-subtle flex items-center justify-between">
                <span class="text-[18px] font-bold text-ink-body font-sans">
                  Rp 45.000
                </span>
                <div class="flex items-center gap-2">
                  <button type="button" aria-label="Hapus dari Keranjang" class="h-9 px-3 rounded-xl text-red-600 hover:bg-red-50 text-[13px] font-semibold flex items-center gap-1 transition-colors cursor-pointer" onclick="removeCartItem(1)">
                    <span class="material-symbols-outlined text-[17px]">delete</span>
                    <span>Hapus</span>
                  </button>
                </div>
              </div>
            </div>
          </article>

          <!-- BOOK ITEM 2 -->
          <article class="cart-item bg-white rounded-3xl p-5 border border-border-subtle shadow-xs hover:border-[#673de666] transition-all flex flex-col sm:flex-row gap-5 items-start sm:items-center" id="cart-item-2" data-id="2" data-price="58000" data-title="Pendidikan Karakter Sunda" data-cover="../../assets/covers/B02.jpg">
            <div class="w-20 sm:w-24 aspect-[2/3] rounded-2xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
              <img src="{{ asset('assets/ikapi/covers/B02.jpg') }}" alt="Sampul Pendidikan Karakter Sunda" class="w-full h-full object-cover">
            </div>
            <div class="flex-1 min-w-0 flex flex-col justify-between py-1 w-full sm:w-auto">
              <div>
                <h3 class="text-[16px] font-bold text-ink-body leading-snug truncate">
                  Pendidikan Karakter Sunda
                </h3>
                <p class="text-[13px] text-ink-muted mt-0.5">
                  Dr. Cecep Hidayat, M.Pd. • E-Book
                </p>
              </div>
              <div class="mt-4 pt-2.5 border-t border-border-subtle flex items-center justify-between">
                <span class="text-[18px] font-bold text-ink-body font-sans">
                  Rp 58.000
                </span>
                <div class="flex items-center gap-2">
                  <button type="button" aria-label="Hapus dari Keranjang" class="h-9 px-3 rounded-xl text-red-600 hover:bg-red-50 text-[13px] font-semibold flex items-center gap-1 transition-colors cursor-pointer" onclick="removeCartItem(2)">
                    <span class="material-symbols-outlined text-[17px]">delete</span>
                    <span>Hapus</span>
                  </button>
                </div>
              </div>
            </div>
          </article>

@endif

        </div>
