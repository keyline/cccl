<x-layouts.admin :title="__('Overview')">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <p class="text-sm text-text-soft">{{ __('Monitor the Miami fundraiser and review new dancers.') }}</p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.dancers.index') }}" class="inline-flex min-h-10 items-center rounded-[6px] border border-line bg-white px-4 text-sm font-semibold hover:border-field">{{ __('All dancers') }}</a>
            <a href="{{ route('admin.donations.export') }}" class="inline-flex min-h-10 items-center rounded-[6px] bg-navy px-4 text-sm font-semibold text-white">{{ __('Export report') }}</a>
        </div>
    </div>

    <section aria-label="{{ __('Campaign figures') }}" class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-[6px] border border-line bg-white p-3"><p class="text-sm text-text-soft">{{ __('Confirmed raised') }}</p><p class="mt-1 text-[1.65rem] font-bold leading-none tabular-nums">${{ number_format($raisedCents / 100, 2) }}</p><p class="mt-2 text-sm text-good">{{ __('After refunds') }}</p></div>
        <div class="rounded-[6px] border border-line bg-white p-3"><p class="text-sm text-text-soft">{{ __('Confirmed donations') }}</p><p class="mt-1 text-[1.65rem] font-bold leading-none tabular-nums">{{ number_format($donations) }}</p><p class="mt-2 text-sm text-text-soft">{{ __('Paid gifts only') }}</p></div>
        <div class="rounded-[6px] border border-line bg-white p-3"><p class="text-sm text-text-soft">{{ __('Active dancers') }}</p><p class="mt-1 text-[1.65rem] font-bold leading-none tabular-nums">{{ number_format($dancers) }}</p><p class="mt-2 text-sm text-good">{{ __('Visible on the site') }}</p></div>
        <div class="rounded-[6px] border border-line bg-white p-3"><p class="text-sm text-text-soft">{{ __('Pending approvals') }}</p><p class="mt-1 text-[1.65rem] font-bold leading-none tabular-nums">{{ number_format($waiting) }}</p><p class="mt-2 text-sm {{ $waiting ? 'text-wait' : 'text-good' }}">{{ $waiting ? __('Requires attention') : __('All caught up') }}</p></div>
    </section>

    <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(300px,1fr)]">
        <section aria-labelledby="activity-title" class="rounded-[6px] border border-line bg-white p-4 sm:p-5">
            <h2 id="activity-title" class="text-[1.125rem]">{{ __('Donation activity') }}</h2>
            <p class="text-sm text-text-soft">{{ __('Confirmed money received by month') }}</p>
            @if (array_sum($monthlyRaised) > 0)
                <div class="mt-5" role="img" aria-label="{{ __('Monthly confirmed fundraising from :first to :last', ['first' => $months->first()->format('M Y'), 'last' => $months->last()->format('M Y')]) }}">
                    <svg viewBox="0 0 420 160" class="h-40 w-full" preserveAspectRatio="none" aria-hidden="true">
                        <defs><linearGradient id="funding-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#d8eae4"/><stop offset="100%" stop-color="#f7faf9"/></linearGradient></defs>
                        <path d="M12 20H407 M12 75H407 M12 130H407" fill="none" stroke="#e1e4ec" stroke-width="1"/>
                        <polygon points="12,130 {{ $chartPoints }} 407,130" fill="url(#funding-fill)"/>
                        <polyline points="{{ $chartPoints }}" fill="none" stroke="#17624e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <div class="grid grid-cols-6 gap-1 text-center text-sm text-text-soft">@foreach ($months as $month)<span>{{ $month->format('M') }}</span>@endforeach</div>
                </div>
            @else
                <div class="mt-5 grid h-40 place-items-center border-y border-line bg-page px-4 text-center text-sm text-text-soft">{{ __('No confirmed donations in the last six months.') }}</div>
                <div class="mt-2 grid grid-cols-6 gap-1 text-center text-sm text-text-soft">@foreach ($months as $month)<span>{{ $month->format('M') }}</span>@endforeach</div>
            @endif
        </section>

        @php
            $totalParticipants = (int) $statusCounts->sum();
            $approved = (int) ($statusCounts['approved'] ?? 0);
            $pending = (int) ($statusCounts['waiting'] ?? 0);
            $approvedEnd = $totalParticipants ? 100 * $approved / $totalParticipants : 0;
            $pendingEnd = $totalParticipants ? 100 * ($approved + $pending) / $totalParticipants : 0;
        @endphp
        <section aria-labelledby="distribution-title" class="rounded-[6px] border border-line bg-white p-4 sm:p-5">
            <h2 id="distribution-title" class="text-[1.125rem]">{{ __('Dancer status') }}</h2>
            <p class="text-sm text-text-soft">{{ __('All registrations') }}</p>
            <div class="mt-5 flex justify-center">
                <div class="grid size-36 place-items-center rounded-full" style="background: conic-gradient(#17624e 0% {{ $approvedEnd }}%, #d49a2f {{ $approvedEnd }}% {{ $pendingEnd }}%, #dfe4e8 {{ $pendingEnd }}% 100%)">
                    <div class="grid size-24 place-content-center rounded-full bg-white text-center"><strong class="text-[1.5rem] leading-none tabular-nums">{{ $totalParticipants }}</strong><span class="text-sm text-text-soft">{{ __('Dancers') }}</span></div>
                </div>
            </div>
            <dl class="mt-5 grid gap-2 text-sm">
                <div class="flex items-center justify-between gap-2"><dt class="flex items-center gap-2"><span class="size-3 rounded-sm bg-[#17624e]"></span>{{ __('Live') }}</dt><dd class="font-bold tabular-nums">{{ $approved }}</dd></div>
                <div class="flex items-center justify-between gap-2"><dt class="flex items-center gap-2"><span class="size-3 rounded-sm bg-[#d49a2f]"></span>{{ __('Waiting') }}</dt><dd class="font-bold tabular-nums">{{ $pending }}</dd></div>
                <div class="flex items-center justify-between gap-2"><dt class="flex items-center gap-2"><span class="size-3 rounded-sm bg-[#dfe4e8]"></span>{{ __('Other') }}</dt><dd class="font-bold tabular-nums">{{ $totalParticipants - $approved - $pending }}</dd></div>
            </dl>
        </section>
    </div>

    <section aria-labelledby="submissions-title" class="mt-4 overflow-hidden rounded-[6px] border border-line bg-white">
        <div class="flex items-center justify-between gap-4 px-4 py-4 sm:px-5"><h2 id="submissions-title" class="text-[1.125rem]">{{ __('Recent submissions') }}</h2><a href="{{ route('admin.dancers.index') }}" class="link text-sm">{{ __('View all') }}</a></div>
        @if ($recentSubmissions->isEmpty())
            <p class="border-t border-line px-5 py-8 text-sm text-text-soft">{{ __('No dancers have been registered yet.') }}</p>
        @else
            <div class="overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm">
                <thead class="bg-page text-text-soft"><tr><th scope="col" class="px-5 py-3 font-bold">{{ __('Name') }}</th><th scope="col" class="px-5 py-3 font-bold">{{ __('Type') }}</th><th scope="col" class="px-5 py-3 font-bold">{{ __('Submitted') }}</th><th scope="col" class="px-5 py-3 font-bold">{{ __('Status') }}</th><th scope="col" class="px-5 py-3 font-bold">{{ __('Action') }}</th></tr></thead>
                <tbody class="divide-y divide-line">@foreach ($recentSubmissions as $dancer)<tr><td class="px-5 py-3 font-bold">{{ $dancer->display_name }}</td><td class="px-5 py-3">{{ $dancer->isTeam() ? __('Team') : __('Individual') }}</td><td class="px-5 py-3 whitespace-nowrap">{{ $dancer->created_at->timezone(config('app.display_timezone'))->format('M j, Y') }}</td><td class="px-5 py-3"><span class="inline-flex items-center gap-2"><span @class(['size-2.5 rounded-full', 'bg-good' => $dancer->status->value === 'approved', 'bg-[#d49a2f]' => $dancer->status->value === 'waiting', 'bg-text-soft' => ! in_array($dancer->status->value, ['approved', 'waiting'])])></span>{{ __($dancer->status->label()) }}</span></td><td class="px-5 py-3"><a href="{{ route('admin.dancers.show', $dancer) }}" class="link">{{ __('Open') }}</a></td></tr>@endforeach</tbody>
            </table></div>
        @endif
    </section>
</x-layouts.admin>
