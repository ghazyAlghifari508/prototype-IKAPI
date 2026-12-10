{{--
  Identity card at the top of the buyer account sidebar (Profil, Pesanan, Perpustakaan, Ulasan, Pengaturan, Bantuan).
  Always shows the signed-in buyer: real name, email and the avatar currently in use (built-in avatar or uploaded
  photo, initials otherwise). The legacy demo sync ids are emitted only when nobody is signed in, so a demo
  localStorage profile can never overwrite the real identity.
--}}
@php
    $viewer = \App\Support\Presentation\ViewerIdentity::current();
    $real = $viewer['authenticated'];
    $sidebarName = $real ? $viewer['name'] : 'Ahmad Hidayat';
    $sidebarEmail = $real ? $viewer['email'] : 'ahmad.hidayat@literasi.id';
    $sidebarInitials = $real ? ($viewer['initials'] !== '' ? $viewer['initials'] : '?') : 'AH';
@endphp
<div class="flex items-center gap-3.5 pb-5 border-b border-border-subtle">
  <div @unless ($real) id="sidebar-avatar" @endunless data-account-avatar class="w-12 h-12 rounded-full bg-primary text-white font-bold text-[18px] flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
    @if ($real && ! empty($viewer['avatar_url']))
      <img src="{{ $viewer['avatar_url'] }}" alt="Foto profil" class="w-full h-full object-cover">
    @else
      <span @unless ($real) id="sidebar-avatar-initials" @endunless>{{ $sidebarInitials }}</span>
    @endif
  </div>
  <div class="flex flex-col min-w-0">
    <span @unless ($real) id="sidebar-user-name" @endunless class="font-bold text-[15px] text-ink-body truncate">{{ $sidebarName }}</span>
    <span @unless ($real) id="sidebar-user-email" @endunless class="text-[12px] text-ink-muted truncate">{{ $sidebarEmail }}</span>
  </div>
</div>
