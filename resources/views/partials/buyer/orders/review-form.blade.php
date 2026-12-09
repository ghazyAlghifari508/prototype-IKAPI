{{--
  One review form per purchased book. Posted to reviews.store; eligibility is
  re-validated server-side against the finalized paid order.
--}}
@php
    $formatRupiah = static fn (int $n): string => 'Rp '.number_format($n, 0, ',', '.');
    $cover = $item['cover_path'] !== '' ? asset('assets/ikapi/'.$item['cover_path']) : asset('assets/ikapi/covers/B01.jpg');
    $group = 'rating-'.$item['order_item_id'];
@endphp

<form method="POST" action="{{ route('reviews.store', $order['order_id']) }}" class="space-y-4" data-review-form>
  @csrf
  <input type="hidden" name="order_item_id" value="{{ $item['order_item_id'] }}">

  <div class="flex items-start gap-4">
    <div class="w-16 sm:w-20 aspect-[2/3] rounded-xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
      <img src="{{ $cover }}" alt="Sampul {{ $item['book_title'] }}" class="w-full h-full object-cover">
    </div>
    <div class="flex flex-col gap-1 min-w-0 pt-1">
      <span class="text-[15px] font-bold text-ink-body leading-snug">{{ $item['book_title'] }}</span>
      @if ($item['book_author'] !== '')
        <span class="text-[13px] text-ink-muted">{{ $item['book_author'] }}</span>
      @endif
      <span class="text-[12px] font-semibold text-amber-600">Belum diulas</span>
      <span class="text-[13px] text-ink-muted">{{ $formatRupiah($item['subtotal']) }}</span>
    </div>
  </div>

  <div class="space-y-2">
    <span class="block text-[13px] font-bold text-ink-body">Penilaian Buku</span>
    @include('partials.buyer.orders.star-rating', ['group' => $group])
  </div>

  <div class="space-y-1.5">
    <label for="comment-{{ $item['order_item_id'] }}" class="block text-[13px] font-bold text-ink-body">Tulis Ulasan (Opsional)</label>
    <textarea id="comment-{{ $item['order_item_id'] }}" name="comment" rows="3" maxlength="2000"
              class="w-full p-3.5 rounded-xl bg-surface-neutral border border-border-subtle text-ink-body text-[14px] placeholder:text-ink-muted focus:outline-none focus:border-primary focus:bg-white focus:ring-2 focus:ring-[#673de633] transition-all resize-y"
              placeholder="Ceritakan pengalaman dan kesanmu setelah membaca buku ini..."></textarea>
  </div>

  <div class="flex flex-wrap items-center gap-3">
    <button type="submit" data-review-submit disabled
            class="h-10 px-5 rounded-xl bg-primary hover:bg-primary-hover disabled:opacity-50 disabled:cursor-not-allowed text-white text-[13px] font-bold transition-all shadow-xs cursor-pointer">
      Kirim Ulasan
    </button>
    <p class="text-[13px] text-red-600 hidden" data-review-error role="alert"></p>
    <p class="text-[13px] text-emerald-700 hidden" data-review-success role="status">Ulasan berhasil dikirim.</p>
  </div>
</form>
