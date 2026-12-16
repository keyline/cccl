@php
    use App\Enums\ParticipantStatus;
    $filters = [[null, __('All'), $counts->sum()]];
    foreach (ParticipantStatus::cases() as $case) {
        $filters[] = [$case, __($case->label()), $counts[$case->value] ?? 0];
    }
@endphp
<x-layouts.admin :title="__('Dancers')">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.dancers.index') }}" role="search" class="flex w-full max-w-[560px] gap-2">
            @if ($status)
                <input type="hidden" name="show" value="{{ $status->value }}">
            @endif
            <label for="find" class="sr-only">{{ __('Find by name or number') }}</label>
            <input id="find" type="search" name="find" value="{{ $words }}" placeholder="{{ __('Find by name or number') }}" enterkeyhint="search" class="min-h-13 w-full min-w-0 flex-1 rounded-control border-2 border-field bg-white px-4 placeholder:text-text-soft">
            <button type="submit" class="tap inline-flex min-h-13 items-center gap-2 rounded-control border-2 border-navy bg-white px-4 font-bold"><x-icon name="search" />{{ __('Find') }}</button>
        </form>
        <x-button :href="route('admin.dancers.create')"><x-icon name="plus" />{{ __('Add a dancer') }}</x-button>
    </div>

    <nav aria-label="{{ __('Show') }}" class="mb-6 flex flex-wrap gap-2">
        @foreach ($filters as [$case, $word, $total])
            <a href="{{ route('admin.dancers.index', array_filter(['show' => $case?->value, 'find' => $words])) }}" @if ($status === $case) aria-current="true" @endif
                @class(['tap inline-flex min-h-12 items-center rounded-full border-2 px-4 font-bold', 'border-teal-dark bg-teal-pale' => $status === $case, 'border-line bg-white' => $status !== $case])>{{ $word }} ({{ $total }})</a>
        @endforeach
    </nav>

    @if ($dancers->isEmpty())
        @if ($words !== '')
            <x-empty-list :title="__('We did not find “:words”', ['words' => $words])"><a href="{{ route('admin.dancers.index') }}" class="link inline-flex min-h-12 items-center">{{ __('See all dancers') }}</a></x-empty-list>
        @elseif ($status === ParticipantStatus::Waiting)
            <x-empty-list :title="__('Nobody is waiting')">{{ __('You checked everyone.') }}</x-empty-list>
        @elseif ($status)
            <x-empty-list :title="__('Nobody here')" />
        @else
            <x-empty-list :title="__('No dancers yet')">{{ __('Add your first dancer.') }}</x-empty-list>
        @endif
    @else
        <ul class="grid gap-3">
            @foreach ($dancers as $dancer)
                <li>
                    <a href="{{ route('admin.dancers.show', $dancer) }}" class="tap flex items-center gap-4 rounded-card bg-white p-3 shadow-card sm:pr-5">
                        <x-dancer-photo :dancer="$dancer" class="w-20 shrink-0 rounded-control" />
                        <span class="min-w-0 flex-1 sm:flex sm:items-center sm:justify-between sm:gap-4">
                            <span class="block min-w-0">
                                <span class="block text-base text-text-soft">{{ __('No. :number', ['number' => $dancer->number]) }}@if ($dancer->isTeam()) · {{ __('Team') }}@endif</span>
                                <span class="block text-[1.25rem] leading-tight font-bold">{{ $dancer->display_name }}</span>
                            </span>
                            <x-status-label :tone="$dancer->status->tone()" class="mt-2 sm:mt-0">{{ __($dancer->status->label()) }}</x-status-label>
                        </span>
                        <span class="hidden font-bold text-teal-dark underline underline-offset-4 sm:block">{{ $dancer->status === ParticipantStatus::Waiting ? __('Check') : __('Open') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $dancers->links() }}
    @endif
</x-layouts.admin>
