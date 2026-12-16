@props(['dancer', 'showVotes' => false])
<a href="{{ $dancer->publicUrl() }}" {{ $attributes->class('tap group block h-full overflow-hidden rounded-card bg-white shadow-card') }}>
    <span class="relative block">
        <x-dancer-photo :dancer="$dancer" style="view-transition-name: dancer-{{ $dancer->number }}" />
        <span class="absolute bottom-3 left-3 rounded-full bg-navy px-3 py-1 text-base font-bold text-white">{{ __('No. :number', ['number' => $dancer->number]) }}</span>
    </span>
    <span class="block p-3 sm:p-4">
        <span class="block text-[1.125rem] leading-tight font-bold break-words sm:text-[1.25rem]">{{ $dancer->display_name }}</span>
        @if ($dancer->isTeam())
            <span class="block text-base text-text-soft">{{ __('Team') }}</span>
        @endif
        @if ($showVotes)
            <span class="block text-text-soft">{{ trans_choice('{1} 1 vote|[0,*] :count votes', (int) $dancer->votes_total) }}</span>
        @endif
        <span class="mt-2 block font-bold text-teal-dark underline underline-offset-4">{{ __('See page') }}</span>
    </span>
</a>
