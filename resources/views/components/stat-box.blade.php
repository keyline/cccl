@props(['number', 'label'])
<div {{ $attributes->class('rounded-card bg-white p-5 shadow-card') }}>
    <p class="text-[2rem] leading-tight font-bold tabular-nums">{{ $number }}</p>
    <p class="text-text-soft">{{ $label }}</p>
</div>
