{{--
  Ulasan Pembaca: public review summary and list only. Review submission moved to
  the dedicated Rincian Pesanan page; this section stays readable for guests.
--}}
@php
    $reviews = $reviews ?? collect();
    $ratingSummary = $ratingSummary ?? ['average' => null, 'count' => 0];
    $verifiedStatus = $verifiedOrderStatus ?? 'paid';
    $average = $ratingSummary['average'] !== null ? round((float) $ratingSummary['average'], 1) : null;
    $reviewCount = (int) $ratingSummary['count'];
    $filledStars = $average !== null ? (int) round($average) : 0;
@endphp

<section id="section-rating" class="w-full py-12 bg-white border-t border-border-subtle">
  <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

    <div class="flex flex-wrap items-end justify-between gap-3 pb-1">
      <div class="space-y-1">
        <h2 class="text-[22px] md:text-[24px] font-bold text-ink-body tracking-tight">Ulasan Pembaca</h2>
        @if ($average !== null)
          <div class="flex items-center gap-2 text-[13px] text-ink-muted">
            <span class="text-[16px] font-bold text-ink-body">{{ number_format($average, 1, ',', '.') }} / 5</span>
            <span class="flex items-center" aria-label="Rata-rata {{ number_format($average, 1, ',', '.') }} dari 5 bintang">
              @for ($star = 1; $star <= 5; $star++)
                <span class="material-symbols-outlined text-[17px] {{ $star <= $filledStars ? 'text-amber-400' : 'text-[#d1d5db]' }}">star</span>
              @endfor
            </span>
          </div>
        @endif
      </div>
      <span id="review-count-badge" class="text-[14px] text-ink-muted font-medium">{{ $reviewCount }} ulasan</span>
    </div>

    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-border-subtle shadow-sm divide-y divide-border-subtle" id="reviews-list-container">
      @forelse ($reviews as $review)
        @php
            $verified = $review->order_item_id !== null
                && $review->orderItem?->order?->status->value === $verifiedStatus;
            $date = $review->published_at ?? $review->created_at;
        @endphp
        <article class="review-item py-4 first:pt-0 last:pb-0 flex flex-col gap-2" data-comment-id="review-{{ $review->id }}">
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
              @php($reviewerName = $review->user?->name ?? 'Pembeli')
              <span class="w-9 h-9 rounded-full bg-primary text-white font-bold text-[13px] flex items-center justify-center shrink-0" aria-hidden="true">{{ \App\Support\Presentation\ViewerIdentity::initials($reviewerName) }}</span>
              <div class="flex min-w-0 flex-col gap-0.5">
              <div class="flex flex-wrap items-center gap-2">
                <span class="review-author text-[14px] font-bold text-ink-body">{{ $reviewerName }}</span>
                @if ($verified)
                  <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Pembelian Terverifikasi</span>
                @endif
              </div>
              <time class="text-[12px] text-ink-muted" datetime="{{ $date?->toDateString() }}">
                {{ $date?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}
              </time>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <span class="flex items-center gap-0.5" aria-label="{{ $review->rating }} dari 5 bintang">
                @for ($star = 1; $star <= 5; $star++)
                  <span class="material-symbols-outlined text-[16px] {{ $star <= $review->rating ? 'text-amber-400' : 'text-[#d1d5db]' }}">star</span>
                @endfor
              </span>
              <button type="button" class="comment-menu-btn -mr-1 grid h-8 w-8 shrink-0 place-items-center rounded-lg text-ink-muted transition-colors hover:bg-surface-neutral hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#673de666]" aria-label="Aksi untuk komentar {{ $review->user?->name ?? 'Pembeli' }}" aria-haspopup="menu" aria-expanded="false">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">more_horiz</span>
              </button>
            </div>
          </div>
          @if (filled($review->comment))
            <p class="review-body text-[14px] text-ink-body leading-relaxed">{{ $review->comment }}</p>
          @endif
          @if ($review->reply)
            <div class="mt-1 rounded-2xl bg-surface-neutral border border-border-subtle px-4 py-3">
              <span class="block text-[12px] font-bold text-ink-body">Balasan Penerbit</span>
              <p class="text-[13px] text-ink-muted leading-relaxed">{{ $review->reply->body }}</p>
            </div>
          @endif
          <span class="review-reaction hidden items-center gap-1 text-[12px] font-semibold text-primary" role="status">
            <span class="material-symbols-outlined text-[15px]" data-reaction-icon aria-hidden="true">thumb_up</span>
            <span data-reaction-label>Suka</span>
          </span>
        </article>
      @empty
        <p class="py-4 text-[14px] text-ink-muted">Belum ada ulasan untuk buku ini.</p>
      @endforelse
    </div>

  </div>
</section>
