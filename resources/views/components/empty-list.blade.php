@props(['title'])
<div {{ $attributes->class('rounded-card border-2 border-dashed border-field bg-white p-8 text-center') }}>
    <p class="text-[1.25rem] font-bold">{{ $title }}</p>
    <div class="mt-2 text-text-soft">{{ $slot }}</div>
</div>
