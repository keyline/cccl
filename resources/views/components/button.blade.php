@props([
    'kind' => 'main',   // join (Donate and Register now), main, second, danger, light (on navy)
    'href' => null,
    'type' => 'submit',
    'wait' => __('Please wait…'),
])
@php
    $look = match ($kind) {
        'donate', 'join' => 'min-h-15 bg-yellow text-navy border-yellow',
        'main' => 'min-h-13 bg-navy text-white border-navy',
        'second' => 'min-h-13 bg-white text-navy border-navy',
        'light' => 'min-h-13 bg-navy text-white border-white',
        'danger' => 'min-h-13 bg-white text-bad border-bad',
    };
    $classes = "tap inline-flex w-full items-center justify-center gap-2 rounded-control border-2 px-6 py-2 text-center text-[1.25rem] leading-tight font-bold sm:w-auto {$look}";
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @if ($type === 'submit') data-wait="{{ $wait }}" @endif {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
