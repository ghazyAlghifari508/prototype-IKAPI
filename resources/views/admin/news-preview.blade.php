{{--
  Pratinjau berita untuk administrator: artikel dirender dengan tipografi halaman berita publik, sehingga
  draft dapat diperiksa sebelum diterbitkan. Reached from /admin/berita/<id>/pratinjau.
--}}

@extends('layouts.admin')

@section('title', $preview['title'].' - Pratinjau Berita - Portal Administrator IKAPI Jawa Barat')

@section('content')
  <div class="mx-auto w-full max-w-[760px]">
    <!-- Heading -->
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
      <div class="min-w-0">
        <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-muted">Pratinjau Berita</p>
        <h1 class="mt-1 truncate text-[20px] font-bold leading-tight tracking-tight text-ink">{{ $preview['title'] }}</h1>
      </div>
      <a href="{{ $preview['backUrl'] }}" class="focus-ring inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl border border-border px-4 text-[13.5px] font-semibold text-ink hover:bg-neutral">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        <span>Kembali</span>
      </a>
    </div>

    @unless ($preview['isPublished'])
      <p class="mb-4 flex items-start gap-2 rounded-xl bg-[#FFF8E1] px-3 py-2.5 text-[12.5px] leading-relaxed text-[#8A6D1B]" role="status">
        <span class="material-symbols-outlined text-[18px]">visibility</span>
        <span>Artikel ini masih <span class="font-semibold">draft</span> dan belum tampil pada halaman berita publik.</span>
      </p>
    @endunless

    <article class="bg-white rounded-2xl overflow-hidden border border-border-subtle shadow-sm">
      @if ($preview['coverUrl'] !== '')
        <div class="aspect-[16/9] w-full overflow-hidden">
          <img src="{{ $preview['coverUrl'] }}" alt="Gambar utama {{ $preview['title'] }}" class="h-full w-full object-cover">
        </div>
      @endif

      <div class="p-6 sm:p-8">
        <span class="px-2.5 py-0.5 rounded-md bg-soft text-primary font-bold text-[11px] uppercase tracking-wider">{{ $preview['status'] === 'published' ? 'Terbit' : 'Draft' }}</span>
        <h2 class="text-[20px] sm:text-[24px] font-bold text-ink-body mt-2 leading-snug">{{ $preview['title'] }}</h2>
        <p class="text-[13px] text-ink-muted mt-1.5">{{ $preview['author'] }} &middot; {{ $preview['dateText'] }}</p>

        @if ($preview['excerpt'] !== '')
          <p class="mt-4 border-l-2 border-border pl-4 text-[15px] font-medium leading-relaxed text-ink-muted">{{ $preview['excerpt'] }}</p>
        @endif

        <div class="mt-5 space-y-4 text-[15px] text-ink-body leading-relaxed">
          @foreach ($preview['paragraphs'] as $paragraph)
            <p>{{ $paragraph }}</p>
          @endforeach
        </div>
      </div>
    </article>

    <div class="mt-5 flex items-center justify-between gap-3">
      <p class="text-[12.5px] text-muted">Ditinjau sebagai administrator. Perubahan hanya dapat dilakukan dari Kelola Berita.</p>
      <a href="{{ $preview['backUrl'] }}" class="focus-ring inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl bg-primary px-4 text-[13.5px] font-semibold text-white hover:bg-primary-hover">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        <span>Kembali ke Kelola Berita</span>
      </a>
    </div>
  </div>
@endsection
