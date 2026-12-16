@props(['tone' => 'neutral', 'icon' => null])   {{-- good, wait, bad, neutral --}}
@php
    [$look, $usual] = match ($tone) {
        'good' => ['bg-good-pale text-good', 'circle-check'],
        'wait' => ['bg-wait-pale text-wait', 'clock'],
        'bad' => ['bg-bad-pale text-bad', 'circle-alert'],
        'neutral' => ['bg-line text-text-soft', 'eye-off'],
    };
@endphp
<span {{ $attributes->class("inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-base font-bold whitespace-nowrap {$look}") }}>
    <x-icon :name="$icon ?? $usual" class="size-5" />{{ $slot }}
</span>
