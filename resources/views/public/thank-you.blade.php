<x-layouts.public :title="__('Thank you')" :campaign="$donation->campaign" :tabs="false" :private="true">
    <div class="bg-page px-4 py-10 lg:py-16">
        <section class="mx-auto max-w-xl rounded-card bg-white p-6 text-center shadow-card lg:p-10">
            @if ($donation->status === \App\Enums\DonationStatus::Completed)
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-good-pale text-good"><x-icon name="check" class="h-9 w-9" /></div>
                <h1 class="mt-4">{{ __('Thank you!') }}</h1>
                <p class="mt-2 text-[1.25rem] font-bold">{{ __('Your donation worked.') }}</p>
            @elseif ($donation->status === \App\Enums\DonationStatus::Pending)
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-wait-pale text-wait"><x-icon name="clock" class="h-9 w-9" /></div>
                <h1 class="mt-4">{{ __('We are waiting for PayPal') }}</h1>
                <p class="mt-2">{{ __('You do not need to pay again. The donation will show when PayPal confirms it.') }}</p>
            @else
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-bad-pale text-bad"><x-icon name="clock" class="h-9 w-9" /></div>
                <h1 class="mt-4">{{ match ($donation->status) {
                    \App\Enums\DonationStatus::Failed => __('Payment not completed'),
                    \App\Enums\DonationStatus::PartiallyRefunded => __('Part of your donation was returned'),
                    default => __('Donation returned'),
                } }}</h1>
                <p class="mt-2">{{ $donation->status === \App\Enums\DonationStatus::Failed ? __('PayPal did not complete this payment. Please try again.') : __('The amount kept is shown in the fundraiser total.') }}</p>
            @endif

            <dl class="mt-6 grid grid-cols-2 gap-x-4 gap-y-3 border-y border-line py-5 text-left">
                <dt>{{ $donation->status === \App\Enums\DonationStatus::Completed ? __('You gave') : __('Donation amount') }}</dt><dd class="text-right font-bold">${{ number_format($donation->amount_cents / 100, 2) }}</dd>
                <dt>{{ __('Dancer') }}</dt><dd class="text-right font-bold">{{ $donation->participant->display_name }}</dd>
                @if ($donation->campaign->voting_enabled && $donation->status === \App\Enums\DonationStatus::Completed)
                    @php($addedVotes = $donation->participant->votes()->where('donation_id', $donation->id)->value('quantity'))
                    <dt>{{ ! $addedVotes ? __('Votes') : __('Votes added') }}</dt><dd class="text-right font-bold">{{ ! $addedVotes ? __('Being added') : number_format((int) $addedVotes) }}</dd>
                @endif
            </dl>

            <p class="mt-6">{{ __('You are helping children with cancer get care.') }}</p>
            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <x-button kind="donate" :href="$donation->participant->publicUrl()">{{ __('Donate again') }}</x-button>
                <x-button kind="second" :href="route('landing').'#dancers'">{{ __('See all dancers') }}</x-button>
            </div>
        </section>
    </div>
</x-layouts.public>
