{{--
  Accessible 1-5 star radio group. Real radio inputs keep native keyboard support;
  resources/js/ikapi/orders/show.js paints hover/selected state.
--}}
@php
    $group = $group ?? 'rating';
    $selected = (int) ($selected ?? 0);
    $labels = [1 => 'Sangat Buruk', 2 => 'Kurang Baik', 3 => 'Cukup Baik', 4 => 'Baik', 5 => 'Sangat Baik'];
@endphp

<div class="flex items-center gap-1" role="radiogroup" aria-label="Penilaian bintang 1 sampai 5" data-star-group>
  @foreach ($labels as $star => $label)
    <label class="cursor-pointer p-1" title="{{ $star }} bintang — {{ $label }}">
      <input type="radio" name="{{ $group }}" value="{{ $star }}" class="sr-only review-rating-input" @checked($selected === $star) required aria-label="{{ $star }} bintang — {{ $label }}">
      <span class="material-symbols-outlined text-[32px] leading-none {{ $selected >= $star ? 'text-amber-400' : 'text-[#d1d5db]' }} star-icon">star</span>
    </label>
  @endforeach
</div>
