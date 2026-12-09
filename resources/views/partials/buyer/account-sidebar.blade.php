{{--
  Shared buyer account sidebar. Same markup, links and active state as the
  prototype account pages. Pages include it with $active set.
--}}
@php
    $active = $active ?? '';
    $viewer = \App\Support\Presentation\ViewerIdentity::current();
    $links = fn (string $name, array $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
    $itemClass = 'nav-item flex items-center gap-3 px-3.5 py-2.5 rounded-2xl transition-colors';
    $idle = 'text-ink-muted hover:text-ink-body hover:bg-surface-neutral font-medium';
    $on = 'bg-surface-soft text-primary font-bold shadow-xs';
@endphp

<div class="lg:sticky lg:top-36 bg-white rounded-3xl border border-border-subtle shadow-sm p-6 flex flex-col gap-6">
  <div class="flex items-center gap-3.5 pb-5 border-b border-border-subtle">
    <div class="w-12 h-12 rounded-full bg-primary text-white font-bold text-[18px] flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
      <span>{{ $viewer['initials'] !== '' ? $viewer['initials'] : 'AH' }}</span>
    </div>
    <div class="flex flex-col min-w-0">
      <span class="font-bold text-[15px] text-ink-body truncate">{{ $viewer['name'] !== '' ? $viewer['name'] : 'Ahmad Hidayat' }}</span>
      <span class="text-[12px] text-ink-muted truncate">{{ $viewer['email'] !== '' ? $viewer['email'] : 'ahmad.hidayat@literasi.id' }}</span>
    </div>
  </div>

  <nav class="flex flex-col gap-1.5 text-[14px]">
    <a href="{{ $links('profile.show') }}" class="{{ $itemClass }} {{ $active === 'profile' ? $on : $idle }}">
      <span class="material-symbols-outlined text-[20px]">person</span>
      <span>Profil Saya</span>
    </a>
    <a href="{{ $links('orders') }}" class="{{ $itemClass }} {{ $active === 'orders' ? $on : $idle }}">
      <span class="material-symbols-outlined text-[20px]">receipt_long</span>
      <span>Riwayat Pesanan</span>
    </a>
    <a href="{{ $links('library') }}" class="{{ $itemClass }} {{ $active === 'library' ? $on : $idle }}">
      <span class="material-symbols-outlined text-[20px]">local_library</span>
      <span>Perpustakaan Saya</span>
    </a>
    <a href="{{ $links('reviews') }}" class="{{ $itemClass }} {{ $active === 'reviews' ? $on : $idle }}">
      <span class="material-symbols-outlined text-[20px]">rate_review</span>
      <span>Riwayat Ulasan</span>
    </a>
    <a href="{{ $links('profile.settings') }}" class="{{ $itemClass }} {{ $active === 'settings' ? $on : $idle }}">
      <span class="material-symbols-outlined text-[20px]">settings</span>
      <span>Pengaturan Akun</span>
    </a>
    <a href="{{ $links('help') }}" class="{{ $itemClass }} {{ $active === 'help' ? $on : $idle }}">
      <span class="material-symbols-outlined text-[20px]">help</span>
      <span>Bantuan</span>
    </a>

    <div class="h-px bg-border-subtle my-2"></div>

    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-red-600 hover:bg-red-50 transition-colors font-semibold text-left">
        <span class="material-symbols-outlined text-[20px]">logout</span>
        <span>Keluar Akun</span>
      </button>
    </form>
  </nav>
</div>
