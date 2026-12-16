@props(['dancer', 'size' => 'small'])
{{-- The photo, or the first letter on a logo color when there is no photo. --}}
@php($color = ['bg-teal', 'bg-yellow', 'bg-orange', 'bg-lime'][($dancer->number ?? 0) % 4])
<div {{ $attributes->class("relative grid aspect-square place-items-center overflow-hidden {$color}") }}>
    <span aria-hidden="true" class="font-bold {{ $size === 'large' ? 'text-[6rem]' : 'text-[2rem]' }}">{{ mb_strtoupper(mb_substr($dancer->display_name, 0, 1)) }}</span>
    @if ($dancer->photoUrl($size))
        <img src="{{ $dancer->photoUrl($size) }}" alt="{{ __('Photo of :name', ['name' => $dancer->display_name]) }}" loading="lazy" onerror="this.remove()" class="absolute inset-0 size-full object-cover">
    @endif
</div>
