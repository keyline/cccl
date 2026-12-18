@php
    use App\Enums\ParticipantStatus;
    $filters = [[null, __('All'), $counts->sum()]];
    foreach (ParticipantStatus::cases() as $case) {
        $filters[] = [$case, __($case->label()), $counts[$case->value] ?? 0];
    }
@endphp
<x-layouts.admin :title="__('Dancers')">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.dancers.index') }}" role="search" class="flex w-full max-w-[420px] gap-2">
            @if ($status)
                <input type="hidden" name="show" value="{{ $status->value }}">
            @endif
            <label for="find" class="sr-only">{{ __('Find by name or number') }}</label>
            <input id="find" type="search" name="find" value="{{ $words }}" placeholder="{{ __('Find by name or number') }}" enterkeyhint="search" class="h-10 w-full min-w-0 flex-1 rounded-[6px] border border-line bg-white px-3 text-sm placeholder:text-text-soft">
            <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-[6px] border border-line bg-white px-3 text-sm font-semibold hover:bg-page"><x-icon name="search" class="size-4" />{{ __('Find') }}</button>
        </form>
        <a href="{{ route('admin.dancers.create') }}" class="inline-flex h-10 items-center justify-center gap-2 rounded-[6px] bg-navy px-4 text-sm font-semibold text-white hover:bg-navy/90"><x-icon name="plus" class="size-4" />{{ __('Add a dancer') }}</a>
    </div>

    <nav aria-label="{{ __('Show') }}" class="mb-4 flex flex-wrap gap-1.5">
        @foreach ($filters as [$case, $word, $total])
            <a href="{{ route('admin.dancers.index', array_filter(['show' => $case?->value, 'find' => $words])) }}" @if ($status === $case) aria-current="true" @endif
                @class(['inline-flex min-h-9 items-center rounded-[6px] border px-3 text-sm font-medium', 'border-teal-dark bg-teal-pale text-teal-dark' => $status === $case, 'border-line bg-white text-text-soft hover:bg-page' => $status !== $case])>{{ $word }} <span class="ml-1 tabular-nums">{{ $total }}</span></a>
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
        <div class="overflow-hidden rounded-[8px] border border-line bg-white">
            <div class="hidden grid-cols-[minmax(0,1fr)_100px_130px_80px] gap-4 border-b border-line bg-page px-4 py-2 text-xs font-semibold text-text-soft sm:grid">
                <span>{{ __('Dancer') }}</span><span>{{ __('Number') }}</span><span>{{ __('Status') }}</span><span class="text-right">{{ __('Action') }}</span>
            </div>
            <ul class="divide-y divide-line">
                @foreach ($dancers as $dancer)
                    <li>
                        <a href="{{ route('admin.dancers.show', $dancer) }}" class="flex min-h-16 items-center gap-3 px-4 py-2 hover:bg-page sm:grid sm:grid-cols-[minmax(0,1fr)_100px_130px_80px] sm:gap-4">
                            <span class="flex min-w-0 items-center gap-3">
                                <x-dancer-photo :dancer="$dancer" class="w-10 shrink-0 rounded-[6px] [&>span]:!text-base" />
                                <span class="min-w-0 truncate text-sm font-semibold">{{ $dancer->display_name }}</span>
                            </span>
                            <span class="hidden text-sm tabular-nums text-text-soft sm:block">{{ $dancer->number }}@if ($dancer->isTeam()) · {{ __('Team') }}@endif</span>
                            <span @class(['ml-auto inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-medium sm:ml-0', 'bg-good-pale text-good' => $dancer->status->tone() === 'good', 'bg-wait-pale text-wait' => $dancer->status->tone() === 'wait', 'bg-bad-pale text-bad' => $dancer->status->tone() === 'bad', 'bg-line text-text-soft' => $dancer->status->tone() === 'neutral'])>{{ __($dancer->status->label()) }}</span>
                            <span class="hidden text-right text-sm font-medium text-teal-dark sm:block">{{ $dancer->status === ParticipantStatus::Waiting ? __('Check') : __('Open') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        {{ $dancers->links() }}
    @endif
</x-layouts.admin>
