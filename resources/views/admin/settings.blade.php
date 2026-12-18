@php
    $switches = [
        ['donations_open', __('Can people donate now?'), __('Open donations'), __('Close donations'), __('Close donations?'), __('Nobody can give money until you open donations again.'), __('Yes, close')],
        ['registration_open', __('Can dancers sign up now?'), __('Open sign-up'), __('Close sign-up'), __('Close sign-up?'), __('New dancers cannot sign up on the site. You can still add dancers yourself.'), __('Yes, close')],
        ['details_final', __('Are the event details final?'), __('Yes, they are final'), __('No, they can change'), __('Can the details still change?'), __('The site will say that the event details are not final yet.'), __('Yes, they can change')],
        ['voting_enabled', __('Do donations give votes?'), __('Turn on votes'), __('Turn off votes'), __('Turn off votes?'), __('Vote numbers will not show on the site. People can still donate.'), __('Yes, turn off')],
    ];
    $dollars = fn (int $cents) => intdiv($cents, 100);
@endphp
<x-layouts.admin :title="__('Settings')">
    <div class="admin-detail">
    <div class="grid gap-3 lg:grid-cols-2">
        @foreach ($switches as [$switch, $question, $turnOn, $turnOff, $ask, $detail, $yes])
            <section class="flex flex-col justify-between gap-3 rounded-[8px] border border-line bg-white p-4">
                <div>
                    <h2>{{ $question }}</h2>
                    <x-status-label :tone="$campaign->{$switch} ? 'good' : 'neutral'" :icon="$campaign->{$switch} ? null : 'x'" class="mt-3">{{ $campaign->{$switch} ? __('Yes') : __('No') }}</x-status-label>
                </div>
                @if ($campaign->{$switch})
                    <x-confirm-box :action="route('admin.settings.switch', [$switch, 'off'])" :question="$ask" :detail="$detail" :yes="$yes" :open="$turnOff" />
                @else
                    <form method="POST" action="{{ route('admin.settings.switch', [$switch, 'on']) }}">
                        @csrf
                        <x-button kind="second">{{ $turnOn }}</x-button>
                    </form>
                @endif
            </section>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-5"
        x-data="{ title: @js(old('title', $campaign->title)), tagline: @js(old('tagline', $campaign->tagline) ?? ''), story: @js(old('story', $campaign->story)) }">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <x-message tone="bad" class="mb-6">{{ __('Not saved yet. Please fix the parts marked in red.') }}</x-message>
        @endif

        <section class="rounded-[8px] border border-line bg-white p-4">
            <h2 class="mb-6">{{ __('Words on the first page') }}</h2>
            <div class="grid gap-8 lg:grid-cols-2">
                <div class="grid content-start gap-6">
                    <x-field name="title" :label="__('Title')" :value="$campaign->title" maxlength="60" x-model="title" />
                    <x-field name="tagline" :label="__('Short line under the title')" :value="$campaign->tagline" maxlength="80" x-model="tagline" optional />
                    <x-textarea name="story" :label="__('Story')" :value="$campaign->story" rows="12" maxlength="3000" x-model="story" />
                </div>
                <div>
                    <p class="mb-2 font-bold">{{ __('How it will look') }}</p>
                    <div class="overflow-hidden rounded-card border-2 border-line" aria-hidden="true">
                        <div class="bg-navy p-6 text-center text-white">
                            <p class="font-title text-[2rem] leading-tight font-bold" x-text="title">{{ $campaign->title }}</p>
                            <p class="mt-2 font-bold text-yellow" x-text="tagline">{{ $campaign->tagline }}</p>
                        </div>
                        <p class="p-5 whitespace-pre-line" x-text="story">{{ $campaign->story }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="mt-4 rounded-[8px] border border-line bg-white p-4">
            <h2>{{ __('Event details') }}</h2>
            <p class="mt-1 mb-6 text-text-soft">{{ __('If you leave a box empty, it does not show on the site.') }}</p>
            <div class="grid gap-6 lg:grid-cols-2">
                <x-field name="event_date" type="date" :label="__('Event date')" :value="$campaign->event_date->format('Y-m-d')" />
                <x-field name="event_time" :label="__('Time')" :value="$campaign->event_time" maxlength="60" optional />
                <x-field name="venue_name" :label="__('Place')" :value="$campaign->venue_name" maxlength="100" optional />
                <x-field name="venue_address" :label="__('Address')" :value="$campaign->venue_address" maxlength="150" optional />
                <x-field name="ticket_text" :label="__('Festival tickets')" :value="$campaign->ticket_text" maxlength="100" optional />
                <x-field name="contact_phone" type="tel" :label="__('Phone for questions')" :value="$campaign->contact_phone" maxlength="30" optional />
                <x-field name="contact_email" type="email" :label="__('Email for questions')" :value="$campaign->contact_email" optional />
                <x-textarea name="schedule" :label="__('Plan for the day')" :help="__('Use a new line for each part, like this: 4:00 pm - Dancing starts')" :value="$campaign->schedule" rows="7" maxlength="1500" optional />
            </div>
        </section>

        <section class="mt-4 rounded-[8px] border border-line bg-white p-4">
            <h2>{{ __('Donation amounts') }}</h2>
            <p class="mt-1 mb-6 text-text-soft">{{ __('Whole dollars only. People can also type their own amount.') }}</p>
            <div class="grid max-w-[560px] grid-cols-2 gap-4">
                @foreach (range(0, App\Http\Requests\SettingsRequest::AMOUNT_COUNT - 1) as $i)
                    <x-field name="amounts[{{ $i }}]" :label="__('Button :number', ['number' => $i + 1])" :value="isset($campaign->preset_amounts_cents[$i]) ? $dollars($campaign->preset_amounts_cents[$i]) : null" dollars />
                @endforeach
                <x-field name="min_amount" :label="__('Smallest donation')" :value="$dollars($campaign->min_amount_cents)" dollars />
                <x-field name="max_amount" :label="__('Biggest donation')" :value="$dollars($campaign->max_amount_cents)" dollars />
            </div>
        </section>

        <section class="mt-4 rounded-[8px] border border-line bg-white p-4">
            <h2>{{ __('Tax and legal words') }}</h2>
            <p class="mt-1 mb-6 text-text-soft">{{ __('Use only words that your lawyer or accountant approved. If you leave a box empty, nothing shows on the site.') }}</p>
            <div class="grid max-w-[560px] gap-6">
                <x-textarea name="tax_text" :label="__('Tax words')" :value="$campaign->tax_text" maxlength="1000" optional />
                <x-textarea name="legal_text" :label="__('Legal words')" :value="$campaign->legal_text" maxlength="2000" optional />
            </div>
        </section>

        <div class="mt-6"><x-button>{{ __('Save settings') }}</x-button></div>
    </form>
    </div>
</x-layouts.admin>
