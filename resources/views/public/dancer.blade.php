@php($name = $dancer->display_name)
<x-layouts.public :title="$name" :campaign="$campaign" :back="route('landing').'#dancers'" :share-image="$dancer->photoUrl('large')" :description="__(':name (No. :number) is dancing to help children with cancer.', ['name' => $name, 'number' => $dancer->number])">
    <div class="bg-page">
        <div class="mx-auto grid max-w-[1120px] items-start gap-6 px-4 py-6 lg:grid-cols-2 lg:gap-10 lg:px-8 lg:py-12">
            <x-dancer-photo :dancer="$dancer" size="large" class="rounded-card shadow-card" style="view-transition-name: dancer-{{ $dancer->number }}" />
            <div class="grid gap-6">
                <div>
                    <p class="text-text-soft">{{ __('No. :number', ['number' => $dancer->number]) }}@if ($dancer->isTeam()) · {{ __('Team') }}@endif</p>
                    <h1 class="text-[2rem]! lg:text-[2.75rem]!">{{ $name }}</h1>
                    @if ($campaign->donations_open || $raisedCents > 0)
                        <p class="mt-2 text-[1.25rem] font-bold">@if ($campaign->voting_enabled){{ trans_choice('{1} 1 vote|[0,*] :count votes', $votes, ['count' => number_format($votes)]) }} · @endif${{ number_format(intdiv($raisedCents, 100)) }} {{ __('raised') }}</p>
                    @endif
                    @if ($dancer->bio)
                        <p class="mt-4 whitespace-pre-line">{{ $dancer->bio }}</p>
                    @endif
                </div>

                @php($paypalDemo = app()->environment('local') && config('services.paypal.demo_mode'))
                @if (config('donations.enabled') && $campaign->donations_open && (config('services.paypal.client_id') || $paypalDemo))
                    <section
                        class="rounded-card bg-white p-5 shadow-card"
                        x-data="donateBox({
                            createUrl: @js(route('donations.store', $dancer)),
                            captureUrl: @js(route('donations.capture', $dancer)),
                            presets: @js($campaign->preset_amounts_cents),
                            min: {{ intdiv($campaign->min_amount_cents, 100) }},
                            max: {{ intdiv($campaign->max_amount_cents, 100) }},
                            votesPerDollar: {{ $campaign->votes_per_dollar }},
                            votingEnabled: @js($campaign->voting_enabled),
                            demo: @js($paypalDemo),
                        })"
                    >
                        <h2>{{ $campaign->voting_enabled ? __('Make Your Support Count') : __('Choose an amount') }}</h2>
                        @if ($paypalDemo)
                            <p class="mt-2 rounded-control bg-wait-pale p-3 font-bold text-wait">{{ __('Demo payment — no money will be charged.') }}</p>
                        @endif
                        @if ($campaign->voting_enabled)
                            <p class="text-text-soft">{{ trans_choice('{1} Every $1 Contributes 1 Vote.|[2,*] Every $1 Contributes :count Votes.', $campaign->votes_per_dollar, ['count' => $campaign->votes_per_dollar]) }}</p>
                            <p class="mt-2 text-text-soft">{{ __('Choose an amount to cast your votes and make a difference.') }}</p>
                        @endif

                        <div class="mt-4 grid grid-cols-2 gap-3">
                            @foreach ($campaign->preset_amounts_cents as $cents)
                                @php($dollars = intdiv($cents, 100))
                                <button type="button" @click="choose({{ $dollars }})" :aria-pressed="amount === {{ $dollars }}" :class="amount === {{ $dollars }} ? 'border-teal-dark bg-teal-pale' : 'border-field bg-white'" class="tap min-h-18 rounded-control border-2 px-3 py-2 text-left">
                                    @if ($campaign->voting_enabled)
                                        <span class="block text-[1.25rem] font-bold">{{ trans_choice('{1} 1 vote|[0,*] :count votes', $dollars * $campaign->votes_per_dollar, ['count' => number_format($dollars * $campaign->votes_per_dollar)]) }}</span>
                                        <span class="block text-base">${{ number_format($dollars) }}</span>
                                    @else
                                        <span class="block text-[1.25rem] font-bold">${{ number_format($dollars) }}</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        <label for="other-amount" class="mt-4 block font-bold">{{ __('Other amount') }}</label>
                        <div class="mt-1 flex min-h-13 items-center rounded-control border-2 border-field bg-white px-4 focus-within:border-navy">
                            <input id="other-amount" x-model="customAmount" @input="useCustom" type="number" inputmode="numeric" step="1" min="{{ intdiv($campaign->min_amount_cents, 100) }}" max="{{ intdiv($campaign->max_amount_cents, 100) }}" class="min-h-12 w-full text-[1.125rem] outline-none" placeholder="{{ intdiv($campaign->min_amount_cents, 100) }}">
                        </div>

                        <div x-show="selectedAmount()" x-cloak class="mt-4 rounded-control bg-teal-pale p-4">
                            <p>{{ __("You're making a difference for") }} <strong>{{ __(':name (No. :number)', ['name' => $name, 'number' => $dancer->number]) }}</strong> {{ __('with your') }} <strong x-text="'$' + Number(selectedAmount()).toLocaleString() + ' support'"></strong>.</p>
                            @if ($campaign->voting_enabled)<p class="mt-2">{{ __(':name receives', ['name' => $name]) }} <strong x-text="Number(votes()).toLocaleString() + ' more votes'"></strong> {{ __('thanks to you!') }}</p>@endif
                        </div>

                        <p x-show="error" x-text="error" x-cloak role="alert" class="mt-4 rounded-control bg-bad-pale p-3 font-bold text-bad"></p>
                        <p x-show="busy" x-cloak role="status" class="mt-4 font-bold">{{ __('Please wait…') }}</p>
                        @if ($paypalDemo)
                            <x-button type="button" kind="donate" class="mt-5 w-full!" @click="demoPay" x-bind:disabled="busy">{{ __('Complete demo donation') }}</x-button>
                        @else
                            <div x-ref="buttons" class="mt-5"></div>
                        @endif
                        <p class="mt-3 text-base text-text-soft">{{ __('PayPal handles your payment safely. Donations are powered by Blinders Vision Foundation.') }}</p>
                    </section>
                @else
                    <div class="rounded-card bg-yellow p-5">
                        <p class="text-[1.25rem] font-bold">{{ __('Donating opens soon') }}</p>
                        <p>{{ __('Soon you can donate to help children with cancer and support :name.', ['name' => $name]) }}</p>
                    </div>
                @endif

                <section class="rounded-card bg-white p-5 shadow-card">
                    <h2 class="mb-4">{{ __('Share this page') }}</h2>
                    <x-share :url="$dancer->publicUrl()" :text="__('See :name, dancing to help children with cancer:', ['name' => $name])" />
                </section>
            </div>
        </div>
    </div>
    @if (config('donations.enabled') && $campaign->donations_open && config('services.paypal.client_id') && ! $paypalDemo)
        <script src="https://www.paypal.com/sdk/js?client-id={{ urlencode(config('services.paypal.client_id')) }}&currency=USD&intent=capture&components=buttons"></script>
    @endif
</x-layouts.public>
