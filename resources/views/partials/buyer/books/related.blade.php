{{--
  Buku Terkait. Deterministic MySQL selection (same category, then same publisher, then any other
  published book) computed by BookDetailQuery. The section is hidden when there is nothing to show.
--}}
@php
    $relatedBooks = $relatedBooks ?? [];
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
@endphp

@if ($relatedBooks !== [])
  <section class="w-full py-12 bg-white border-t border-border-subtle">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-[22px] md:text-[24px] font-bold text-ink-body tracking-tight">Buku Terkait</h2>
        <a class="inline-flex items-center gap-1 text-[14px] text-primary hover:text-primary-hover font-bold group" href="{{ $links('books.index') }}">
          <span>Lihat Semua</span>
          <span class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
        </a>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-6">
        @foreach ($relatedBooks as $item)
          <x-ikapi.book-card variant="shelf" :book="$item" :href="route('books.show', $item['slug'])" />
        @endforeach
      </div>
    </div>
  </section>
@endif
