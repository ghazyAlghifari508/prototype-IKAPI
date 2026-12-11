{{--
  Kelola berita: tabel artikel (judul, status, penulis, tanggal), filter status + pencarian, editor modal,
  konfirmasi terbit/tarik dan konfirmasi hapus permanen.
  Server-backed: rows, counts and mutations come from /admin/berita (news_articles rows).
  Shell markup/classes follow admin/users.blade.php and admin/payouts.blade.php.
--}}

@extends('layouts.admin')

@section('title', 'Kelola Berita - Portal Administrator IKAPI Jawa Barat')

@section('manual_shell', '1')

@push('head')
<style>
@layer utilities {
:root { --topbar-h: 64px; --sidebar-w: 248px; }
  html, body { margin: 0; padding: 0; }
  body { font-family: 'DM Sans', system-ui, sans-serif; background: #FFFFFF; color: #222225; }
  .shell-main { margin-left: 0; }
  @media (min-width: 1024px) { .shell-main { margin-left: var(--sidebar-w); } }
  .banner-bleed { margin-left: 0; }
  @media (min-width: 1024px) { .banner-bleed { margin-left: calc(-1 * var(--sidebar-w)); } }
  #publisher-sidebar { top: var(--topbar-h); }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
  .num { font-variant-numeric: tabular-nums; }
  .focus-ring:focus-visible { outline: 2px solid #673DE6; outline-offset: 2px; }
  .focus-ring-light:focus-visible { outline: 2px solid #FFFFFF; outline-offset: 2px; }
  .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  #publisher-sidebar { transform: translateX(-100%); transition: transform .22s ease; }
  #publisher-sidebar.is-open { transform: translateX(0); }
  @media (min-width: 1024px) { #publisher-sidebar { transform: none; transition: none; } }
  @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
  ::-webkit-scrollbar { width: 10px; height: 10px; }
  ::-webkit-scrollbar-thumb { background: #DCDCE2; border-radius: 9999px; }
}
</style>
@endpush

@section('content')
  <!-- Heading -->
  <div class="mb-4 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
    <div class="min-w-0">
      <h1 class="text-[26px] font-bold leading-tight tracking-tight text-ink lg:text-[30px]">Kelola Berita</h1>
      <p class="mt-1 text-[14px] text-muted">Tulis, sunting, dan atur publikasi berita serta artikel blog IKAPI Jawa Barat.</p>
    </div>
    <button type="button" data-add class="focus-ring inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl bg-primary px-4 text-[13.5px] font-semibold text-white hover:bg-primary-hover">
      <span class="material-symbols-outlined text-[18px]">add</span>
      <span>Tambah Berita</span>
    </button>
  </div>

  <!-- Tabs -->
  <div role="tablist" aria-label="Status publikasi berita" class="mb-3 flex w-fit items-center gap-1 rounded-xl border border-border bg-neutral p-1">
    <button type="button" role="tab" data-tab="all" aria-selected="true" class="tab-btn focus-ring rounded-lg bg-white px-3 py-1.5 text-[12.5px] font-bold text-primary shadow-sm">
      Semua Berita <span class="tab-count num ml-0.5 font-semibold text-muted">(0)</span>
    </button>
    <button type="button" role="tab" data-tab="published" aria-selected="false" class="tab-btn focus-ring rounded-lg px-3 py-1.5 text-[12.5px] font-semibold text-muted hover:text-ink">
      Terbit <span class="tab-count num ml-0.5 font-semibold">(0)</span>
    </button>
    <button type="button" role="tab" data-tab="draft" aria-selected="false" class="tab-btn focus-ring rounded-lg px-3 py-1.5 text-[12.5px] font-semibold text-muted hover:text-ink">
      Draft <span class="tab-count num ml-0.5 font-semibold">(0)</span>
    </button>
  </div>

  <!-- Toolbar -->
  <div class="mb-4 flex flex-col gap-2 lg:flex-row lg:items-center">
    <div class="relative w-full lg:max-w-[360px]">
      <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[19px] text-muted">search</span>
      <label for="news-search" class="sr-only">Cari judul, kutipan, atau penulis berita</label>
      <input id="news-search" type="search" autocomplete="off" placeholder="Cari judul, kutipan, atau penulis..." class="h-10 w-full rounded-xl border border-border bg-white pl-10 pr-9 text-[14px] text-ink outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15">
      <button type="button" id="btn-clear-search" aria-label="Bersihkan pencarian" class="focus-ring absolute right-1.5 top-1/2 hidden h-7 w-7 -translate-y-1/2 place-items-center rounded-lg text-muted hover:bg-neutral hover:text-ink">
        <span class="material-symbols-outlined text-[17px]">close</span>
      </button>
    </div>
    <label for="sort-order" class="sr-only">Urutan berita</label>
    <select id="sort-order" class="h-10 rounded-xl border border-border bg-white px-3 text-[13.5px] font-medium text-ink outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
      <option value="newest">Terbaru</option>
      <option value="oldest">Terlama</option>
      <option value="title">Judul A-Z</option>
    </select>
  </div>

  <!-- Table -->
  <div class="overflow-hidden rounded-2xl border border-border">
    <div class="overflow-x-auto">
      <table class="w-full min-w-[940px] border-collapse text-left">
        <caption class="sr-only">Daftar berita dan artikel blog</caption>
        <thead>
          <tr class="border-b border-border bg-white text-[11px] uppercase tracking-[0.1em] text-muted">
            <th scope="col" class="px-5 py-3 font-bold lg:px-6">Judul</th>
            <th scope="col" class="w-32 px-4 py-3 font-bold">Status</th>
            <th scope="col" class="w-44 px-4 py-3 font-bold">Penulis</th>
            <th scope="col" class="w-48 px-4 py-3 font-bold">Tanggal</th>
            <th scope="col" class="w-60 px-4 py-3 pr-5 text-right font-bold lg:pr-6">Aksi</th>
          </tr>
        </thead>
        <tbody id="news-rows" class="text-[13px]"></tbody>
      </table>
    </div>

    <div id="state-empty" class="hidden px-5 py-14 text-center">
      <p class="text-[15px] font-semibold text-ink">Belum Ada Berita</p>
      <p class="mx-auto mt-1.5 max-w-sm text-[13px] leading-relaxed text-muted">Berita dan artikel blog yang ditulis akan muncul di daftar ini.</p>
      <button type="button" data-add class="focus-ring mt-4 inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-[13.5px] font-semibold text-white hover:bg-primary-hover">
        <span class="material-symbols-outlined text-[18px]">add</span>
        <span>Tambah Berita</span>
      </button>
    </div>

    <div id="state-noresults" class="hidden px-5 py-12 text-center">
      <img src="{{ asset('assets/ikapi/ilustration/notfoundil.png') }}" alt="" aria-hidden="true" class="mx-auto h-28 w-auto">
      <p class="mt-3 text-[15px] font-semibold text-ink">Berita Tidak Ditemukan</p>
      <p class="mx-auto mt-1.5 max-w-sm text-[13px] leading-relaxed text-muted">Tidak ada berita yang cocok dengan pencarian atau filter ini.</p>
      <button type="button" id="btn-reset-filter" class="focus-ring mt-4 inline-flex h-10 items-center rounded-xl border border-border px-4 text-[13.5px] font-semibold text-ink hover:bg-neutral">Bersihkan Filter</button>
    </div>

    <div class="flex flex-col gap-3 border-t border-border px-5 py-3 sm:flex-row sm:items-center sm:justify-between lg:px-6">
      <p class="text-[12.5px] text-muted" id="result-summary">Menampilkan 0 dari 0 berita</p>
      <div class="flex items-center gap-1.5">
        <button type="button" id="page-prev" aria-label="Halaman sebelumnya" class="focus-ring grid h-8 w-8 place-items-center rounded-lg border border-border text-ink hover:bg-neutral disabled:cursor-not-allowed disabled:opacity-40">
          <span class="material-symbols-outlined text-[18px]">chevron_left</span>
        </button>
        <span class="num min-w-8 rounded-lg bg-primary px-2 py-1 text-center text-[12.5px] font-bold text-white" id="page-current">1</span>
        <button type="button" id="page-next" aria-label="Halaman berikutnya" class="focus-ring grid h-8 w-8 place-items-center rounded-lg border border-border text-ink hover:bg-neutral disabled:cursor-not-allowed disabled:opacity-40">
          <span class="material-symbols-outlined text-[18px]">chevron_right</span>
        </button>
      </div>
    </div>
  </div>
@endsection

@push('overlays')
  <div id="modal-editor" class="fixed inset-0 z-[80] hidden">
    <div class="absolute inset-0 bg-[#222225]/45" data-close-editor=""></div>
    <div class="relative mx-auto mt-12 max-h-[calc(100vh-4rem)] w-[calc(100%-2rem)] max-w-[680px] overflow-y-auto rounded-2xl border border-border bg-white p-5 shadow-[0_24px_60px_rgba(34,34,37,0.18)] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="editor-title">
      <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
          <h2 id="editor-title" class="text-[18px] font-bold tracking-tight text-ink">Tambah Berita</h2>
          <p class="mt-1 text-[12.5px] leading-relaxed text-muted">Artikel baru disimpan sebagai draft sampai diterbitkan.</p>
        </div>
        <button type="button" data-close-editor aria-label="Tutup editor" class="focus-ring grid h-8 w-8 shrink-0 place-items-center rounded-lg text-muted hover:bg-neutral hover:text-ink">
          <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
      </div>

      <form id="news-form" class="mt-4 space-y-4" novalidate>
        <div>
          <label for="f-title" class="block text-[12.5px] font-semibold text-ink">Judul <span class="text-red-500">*</span></label>
          <input id="f-title" name="title" type="text" maxlength="200" autocomplete="off" class="mt-1.5 h-10 w-full rounded-xl border border-border bg-white px-3 text-[13.5px] text-ink outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15">
          <p data-error="title" class="mt-1 hidden text-[12px] text-[#B42318]">Judul wajib diisi, minimal 5 karakter.</p>
        </div>

        <div>
          <label for="f-excerpt" class="block text-[12.5px] font-semibold text-ink">Kutipan <span class="font-normal text-muted">(opsional)</span></label>
          <textarea id="f-excerpt" name="excerpt" rows="2" maxlength="500" class="mt-1.5 w-full rounded-xl border border-border bg-white px-3 py-2.5 text-[13.5px] leading-relaxed text-ink outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"></textarea>
          <p class="mt-1 text-[11.5px] text-muted">Ringkasan satu-dua kalimat yang tampil pada kartu berita.</p>
        </div>

        <div>
          <label for="f-body" class="block text-[12.5px] font-semibold text-ink">Isi Berita <span class="text-red-500">*</span></label>
          <textarea id="f-body" name="body" rows="9" class="mt-1.5 w-full rounded-xl border border-border bg-white px-3 py-2.5 text-[13.5px] leading-relaxed text-ink outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"></textarea>
          <p class="mt-1 text-[11.5px] text-muted">Pisahkan paragraf dengan satu baris kosong. Minimal 40 karakter.</p>
          <p data-error="body" class="mt-1 hidden text-[12px] text-[#B42318]">Isi berita wajib diisi, minimal 40 karakter.</p>
        </div>

        <div>
          <label for="f-cover" class="block text-[12.5px] font-semibold text-ink">Gambar Utama <span class="font-normal text-muted">(opsional)</span></label>
          <div id="f-cover-current" class="mt-2 hidden items-center gap-3">
            <img id="f-cover-preview" src="" alt="Gambar utama saat ini" class="h-16 w-24 shrink-0 rounded-lg border border-border object-cover">
            <p class="min-w-0 text-[12px] leading-relaxed text-muted">Gambar utama saat ini. Pilih berkas baru untuk menggantinya.</p>
          </div>
          <input id="f-cover" name="cover" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="mt-2 block w-full cursor-pointer rounded-xl border border-border bg-white px-3 py-2 text-[12.5px] text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-soft file:px-3 file:py-1.5 file:text-[12.5px] file:font-semibold file:text-primary">
          <p class="mt-1 text-[11.5px] text-muted">Maksimal 2 MB. Format JPG, PNG, atau WebP.</p>
          <p data-error="cover" class="mt-1 hidden text-[12px] text-[#B42318]">Gambar utama tidak dapat digunakan.</p>
        </div>

        <p id="editor-error" role="alert" class="hidden rounded-xl bg-[#FEF3F2] px-3 py-2 text-[12.5px] leading-relaxed text-[#B42318]"></p>

        <div class="flex items-center justify-end gap-2 border-t border-divider pt-4">
          <button type="button" data-close-editor class="focus-ring inline-flex h-10 items-center rounded-xl border border-border px-4 text-[14px] font-semibold text-ink hover:bg-neutral">Batal</button>
          <button type="submit" id="btn-save" class="focus-ring inline-flex h-10 items-center rounded-xl bg-primary px-4 text-[14px] font-semibold text-white hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60">Simpan Draft</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-publish" class="fixed inset-0 z-[80] hidden">
    <div class="absolute inset-0 bg-[#222225]/45" data-close-publish=""></div>
    <div class="relative mx-auto mt-24 max-h-[calc(100vh-4rem)] w-[calc(100%-2rem)] max-w-[440px] overflow-y-auto rounded-2xl border border-border bg-white p-5 shadow-[0_24px_60px_rgba(34,34,37,0.18)] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="publish-title">
      <h2 id="publish-title" class="text-[18px] font-bold tracking-tight text-ink">Terbitkan Berita?</h2>
      <p id="publish-text" class="mt-1 text-[13px] leading-relaxed text-muted">Artikel akan tampil pada halaman berita publik.</p>
      <p id="publish-name" class="mt-2 text-[13px] font-semibold text-ink">-</p>
      <p id="publish-error" role="alert" class="mt-2 hidden text-[12px] leading-relaxed text-[#B42318]"></p>
      <div class="mt-5 flex items-center justify-end gap-2 border-t border-divider pt-4">
        <button type="button" data-close-publish class="focus-ring inline-flex h-10 items-center rounded-xl border border-border px-4 text-[14px] font-semibold text-ink hover:bg-neutral">Batal</button>
        <button type="button" id="btn-confirm-publish" class="focus-ring inline-flex h-10 items-center rounded-xl bg-primary px-4 text-[14px] font-semibold text-white hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60">Terbitkan</button>
      </div>
    </div>
  </div>

  <div id="modal-delete" class="fixed inset-0 z-[80] hidden">
    <div class="absolute inset-0 bg-[#222225]/45" data-close-delete=""></div>
    <div class="relative mx-auto mt-24 max-h-[calc(100vh-4rem)] w-[calc(100%-2rem)] max-w-[440px] overflow-y-auto rounded-2xl border border-border bg-white p-5 shadow-[0_24px_60px_rgba(34,34,37,0.18)] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="delete-title">
      <h2 id="delete-title" class="text-[18px] font-bold tracking-tight text-ink">Hapus Berita?</h2>
      <p class="mt-1 text-[13px] leading-relaxed text-muted">Artikel dan isinya dihapus permanen dari basis data. Tindakan ini tidak dapat dibatalkan.</p>
      <p id="delete-name" class="mt-2 text-[13px] font-semibold text-ink">-</p>
      <p id="delete-error" role="alert" class="mt-2 hidden text-[12px] leading-relaxed text-[#B42318]"></p>
      <div class="mt-5 flex items-center justify-end gap-2 border-t border-divider pt-4">
        <button type="button" data-close-delete class="focus-ring inline-flex h-10 items-center rounded-xl border border-border px-4 text-[14px] font-semibold text-ink hover:bg-neutral">Batal</button>
        <button type="button" id="btn-confirm-delete" class="focus-ring inline-flex h-10 items-center rounded-xl bg-[#B42318] px-4 text-[14px] font-semibold text-white hover:bg-[#971B13] disabled:cursor-not-allowed disabled:opacity-60">Hapus Permanen</button>
      </div>
    </div>
  </div>

  <div id="toast" role="status" class="pointer-events-none fixed bottom-6 left-1/2 z-[95] hidden -translate-x-1/2 rounded-xl border border-border bg-white px-4 py-2.5 text-[13px] font-semibold text-ink shadow-[0_12px_32px_rgba(34,34,37,0.14)]">
    <span id="toast-text"></span>
  </div>
@endpush

@push('head')
<script>
  window.IKAPI_P9 = { page: 'news' };
  window.IKAPI_P9_DATA = @json($portal);
</script>
@endpush
