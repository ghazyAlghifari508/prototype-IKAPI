{{--
  Global flash alerts. Renders the session messages set by controllers after a real server outcome:
    session('status') -> success (green)   session('info') -> info (primary)   session('error') -> error (red)
  Same markup is produced client-side by resources/js/ikapi/shared/flash.js (window.IkapiFlash.show), so alerts
  raised by scripts and by the server look and behave identically. Errors stay until closed; success/info
  dismiss themselves. role="alert" for errors, role="status" otherwise.
--}}
@php
    $flashes = array_filter([
        'success' => session('status'),
        'info' => session('info'),
        'error' => session('error'),
    ], fn ($message) => is_string($message) && $message !== '');

    $styles = [
        'success' => ['box' => 'border-green-200 bg-green-50 text-green-800', 'icon' => 'check_circle'],
        'info' => ['box' => 'border-border-subtle bg-white text-ink-body', 'icon' => 'info'],
        'error' => ['box' => 'border-red-200 bg-red-50 text-red-700', 'icon' => 'error'],
    ];
@endphp
<div data-ikapi-flash-region class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6" aria-live="polite">
  @foreach ($flashes as $type => $message)
    <div data-ikapi-flash="{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}" class="pointer-events-auto flex w-full max-w-md items-start gap-2.5 rounded-xl border p-3.5 shadow-[0_12px_32px_rgba(34,34,37,0.14)] {{ $styles[$type]['box'] }}">
      <span class="material-symbols-outlined mt-0.5 shrink-0 text-[20px]" aria-hidden="true">{{ $styles[$type]['icon'] }}</span>
      <p class="flex-1 text-[13px] font-semibold leading-relaxed" data-ikapi-flash-text>{{ $message }}</p>
      <button type="button" data-ikapi-flash-close class="focus-ring shrink-0 rounded text-ink-muted hover:text-ink-body" aria-label="Tutup pesan">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
      </button>
    </div>
  @endforeach
</div>
