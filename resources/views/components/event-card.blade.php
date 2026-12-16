@props(['icon', 'color', 'label', 'big' => true])
{{-- One fact about the event. It opens upward in its turn, then a soft light moves from card to card. --}}
<div {{ $attributes->class(["glow-card appear {$color} grid grid-cols-[3.25rem_1fr] content-start gap-x-4 rounded-card p-4 lg:block lg:p-5"]) }}>
    {{-- Overlapping squares in the style of the logo, never the real logo. --}}
    <svg viewBox="0 0 200 200" aria-hidden="true" class="glow-squares" fill="#fff">
        <rect x="52" y="14" width="84" height="84" opacity="0.2" />
        <rect x="104" y="52" width="74" height="74" opacity="0.26" />
        <rect x="18" y="72" width="74" height="74" opacity="0.26" />
        <rect x="66" y="100" width="84" height="84" opacity="0.2" />
        <rect x="4" y="4" width="192" height="192" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-dasharray="0.1 11" opacity="0.75" />
    </svg>
    <span class="glow-icon row-span-2 grid size-13 place-items-center self-center rounded-control border-2 border-navy lg:size-15"><x-icon :name="$icon" class="size-7! lg:size-8!" /></span>
    <dt class="glow-text lg:mt-5">{{ $label }}</dt>
    <dd @class(['glow-text', 'text-[1.25rem] leading-tight font-bold' => $big, 'leading-snug' => ! $big])>{{ $slot }}</dd>
</div>
