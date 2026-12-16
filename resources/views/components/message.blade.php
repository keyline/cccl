@props(['tone' => 'good'])   {{-- good, wait, bad --}}
@php
    [$look, $icon] = match ($tone) {
        'good' => ['bg-good-pale text-good', 'circle-check'],
        'wait' => ['bg-wait-pale text-wait', 'clock'],
        'bad' => ['bg-bad-pale text-bad', 'circle-alert'],
    };
@endphp
<div x-data="{ open: true }" x-show="open" role="{{ $tone === 'bad' ? 'alert' : 'status' }}" {{ $attributes->class("flex items-start gap-3 rounded-card p-4 font-bold {$look}") }}>
    <x-icon :name="$icon" class="mt-0.5" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
    <button type="button" x-cloak x-on:click="open = false" class="-my-2.5 -mr-2 min-h-12 min-w-12 px-2 text-base underline underline-offset-4">{{ __('Close') }}</button>
</div>
