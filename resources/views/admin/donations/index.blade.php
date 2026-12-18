<x-layouts.admin :title="__('Donations')">
    <div class="admin-detail">
    <div class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-box :number="number_format($summary->donation_count)" :label="__('Records shown')" />
        <x-stat-box :number="'$'.number_format($summary->confirmed_cents / 100, 2)" :label="__('Confirmed raised')" />
        <x-stat-box :number="'$'.number_format($summary->refunded_cents / 100, 2)" :label="__('Returned')" />
        <x-stat-box :number="'$'.number_format($summary->fee_cents / 100, 2)" :label="__('PayPal fees')" />
    </div>

    <form method="GET" action="{{ route('admin.donations.index') }}" class="mb-4 rounded-[8px] border border-line bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="sm:col-span-2">
                <span class="mb-1 block font-bold">{{ __('Find donor or PayPal number') }}</span>
                <input type="search" name="find" value="{{ $filters['find'] }}" placeholder="{{ __('Name, email or reference') }}" class="min-h-13 w-full rounded-control border-2 border-field px-4">
            </label>
            <label>
                <span class="mb-1 block font-bold">{{ __('Dancer') }}</span>
                <select name="dancer" class="min-h-13 w-full rounded-control border-2 border-field bg-white px-3">
                    <option value="">{{ __('All dancers') }}</option>
                    @foreach ($dancers as $dancer)
                        <option value="{{ $dancer->id }}" @selected($filters['dancer'] === $dancer->id)>{{ __('No. :number', ['number' => $dancer->number]) }} — {{ $dancer->display_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block font-bold">{{ __('Payment status') }}</span>
                <select name="status" class="min-h-13 w-full rounded-control border-2 border-field bg-white px-3">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ __($status->label()) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block font-bold">{{ __('From date') }}</span>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="min-h-13 w-full rounded-control border-2 border-field px-3">
            </label>
            <label>
                <span class="mb-1 block font-bold">{{ __('To date') }}</span>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="min-h-13 w-full rounded-control border-2 border-field px-3">
            </label>
            <label>
                <span class="mb-1 block font-bold">{{ __('Minimum amount') }}</span>
                <span class="flex min-h-13 items-center rounded-control border-2 border-field px-3"><span>$</span><input type="number" name="min" value="{{ $filters['min'] }}" min="0" step="0.01" class="min-h-12 w-full px-2 outline-none"></span>
            </label>
            <label>
                <span class="mb-1 block font-bold">{{ __('Maximum amount') }}</span>
                <span class="flex min-h-13 items-center rounded-control border-2 border-field px-3"><span>$</span><input type="number" name="max" value="{{ $filters['max'] }}" min="0" step="0.01" class="min-h-12 w-full px-2 outline-none"></span>
            </label>
        </div>
        <div class="mt-4 flex flex-col gap-2 border-t border-line pt-4 sm:flex-row sm:flex-wrap">
            <x-button><x-icon name="search" />{{ __('Show report') }}</x-button>
            <x-button kind="second" :href="route('admin.donations.index')">{{ __('Clear filters') }}</x-button>
            <x-button kind="second" :href="route('admin.donations.export', request()->except('page'))" class="sm:ml-auto"><x-icon name="arrow-left" class="-rotate-90" />{{ __('Download list (opens in Excel)') }}</x-button>
        </div>
    </form>

    @if ($donations->isEmpty())
        <x-empty-list :title="__('No donations match these filters')">{{ __('Try clearing one or more filters.') }}</x-empty-list>
    @else
        <p class="mb-3 text-text-soft">{{ __('Newest first. Times are Miami time.') }}</p>

        <div class="grid gap-3 md:hidden">
            @foreach ($donations as $donation)
                <article class="rounded-card bg-white p-4 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[1.25rem] font-bold">${{ number_format($donation->amount_cents / 100, 2) }}</p>
                            <p class="font-bold">{{ $donation->donor_name ?: __('Name not supplied') }}</p>
                            @if ($donation->donor_email)<p class="text-base break-all text-text-soft">{{ $donation->donor_email }}</p>@endif
                        </div>
                        <x-status-label :tone="$donation->status->tone()">{{ __($donation->status->label()) }}</x-status-label>
                    </div>
                    <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-3 gap-y-2 border-t border-line pt-3 text-base">
                        <dt class="text-text-soft">{{ __('For') }}</dt><dd class="font-bold">{{ __('No. :number', ['number' => $donation->participant->number]) }} — {{ $donation->participant->display_name }}</dd>
                        <dt class="text-text-soft">{{ __('Paid') }}</dt><dd>{{ $donation->completed_at ? $donation->completed_at->timezone(config('app.display_timezone'))->format('M j, Y, g:i a') : __('Not confirmed') }}</dd>
                        <dt class="text-text-soft">{{ __('PayPal') }}</dt><dd class="break-all">{{ $donation->paypal_capture_id ?: $donation->paypal_order_id ?: '—' }}</dd>
                        <dt class="text-text-soft">{{ __('Reference') }}</dt><dd class="break-all">{{ $donation->reference }}</dd>
                    </dl>
                </article>
            @endforeach
        </div>

        <div class="hidden overflow-x-auto rounded-[8px] border border-line bg-white md:block">
            <table class="w-full text-left">
                <thead class="border-b-2 border-line bg-page text-base">
                    <tr>
                        <th class="p-4">{{ __('Paid') }}</th>
                        <th class="p-4">{{ __('Donor') }}</th>
                        <th class="p-4">{{ __('Dancer') }}</th>
                        <th class="p-4 text-right">{{ __('Amount') }}</th>
                        <th class="p-4">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($donations as $donation)
                        <tr class="align-top">
                            <td class="p-4 whitespace-nowrap">
                                @if ($donation->completed_at)
                                    <span class="block font-bold">{{ $donation->completed_at->timezone(config('app.display_timezone'))->format('M j, Y') }}</span>
                                    <span class="text-base text-text-soft">{{ $donation->completed_at->timezone(config('app.display_timezone'))->format('g:i a') }}</span>
                                @else
                                    <span class="text-text-soft">{{ __('Not confirmed') }}</span>
                                @endif
                            </td>
                            <td class="max-w-60 p-4">
                                <span class="block font-bold">{{ $donation->donor_name ?: __('Name not supplied') }}</span>
                                @if ($donation->donor_email)<span class="block text-base break-all text-text-soft">{{ $donation->donor_email }}</span>@endif
                                <span class="block text-base break-all text-text-soft">{{ $donation->paypal_capture_id ?: $donation->paypal_order_id ?: $donation->reference }}</span>
                            </td>
                            <td class="p-4"><span class="block font-bold">{{ $donation->participant->display_name }}</span><span class="text-base text-text-soft">{{ __('No. :number', ['number' => $donation->participant->number]) }}</span></td>
                            <td class="p-4 text-right whitespace-nowrap"><span class="font-bold">${{ number_format($donation->amount_cents / 100, 2) }}</span>@if ($donation->refunded_cents)<span class="block text-base text-bad">−${{ number_format($donation->refunded_cents / 100, 2) }} {{ __('returned') }}</span>@endif</td>
                            <td class="p-4"><x-status-label :tone="$donation->status->tone()">{{ __($donation->status->label()) }}</x-status-label></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $donations->links() }}
    @endif
    </div>
</x-layouts.admin>
