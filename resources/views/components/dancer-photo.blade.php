@props(['dancer', 'size' => 'small'])
{{-- The photo. Without one: the first letter on a logo color, over a soft shape of a dancer (three for a team). --}}
@php($color = ['bg-teal', 'bg-yellow', 'bg-orange', 'bg-lime'][($dancer->number ?? 0) % 4])
@php($shape = $dancer->isTeam() ? 'team' : ['twirl', 'kick', 'leap'][($dancer->number ?? 0) % 3])
<div {{ $attributes->class("relative grid aspect-square place-items-center overflow-hidden {$color}") }}>
    <img src="{{ asset("images/dancer-{$shape}.svg") }}" alt="" class="absolute inset-0 size-full p-[4%] opacity-20">
    <span aria-hidden="true" class="relative font-bold {{ $size === 'large' ? 'text-[4rem]' : 'text-[2rem]' }}">{{ mb_strtoupper(mb_substr($dancer->display_name, 0, 1)) }}</span>
    @if ($dancer->photoUrl($size))
        <img src="{{ $dancer->photoUrl($size) }}" alt="{{ __('Photo of :name', ['name' => $dancer->display_name]) }}" loading="lazy" onerror="this.remove()" class="absolute inset-0 size-full object-cover">
    @endif
</div>
