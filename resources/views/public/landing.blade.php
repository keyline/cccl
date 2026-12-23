@php
    $open = $campaign->registration_open;
    $days = $campaign->daysToGo();
    $schedule = $campaign->scheduleLines();
    $raised = intdiv($raisedCents, 100);
    $date = $campaign->event_date->format('l, F j, Y');
@endphp
<x-layouts.public :title="$campaign->title" :campaign="$campaign" :description="__('A live dance competition on :date in Miami, to help children with cancer. Register to dance, or cheer for a dancer.', ['date' => $date])">

    {{-- First screen --}}
    <section class="relative overflow-hidden bg-navy text-white">
        <x-dancing-squares class="hidden lg:block" />
        <div class="relative mx-auto grid max-w-[1120px] items-center gap-10 px-4 pt-8 pb-16 lg:grid-cols-[1.1fr_1fr] lg:px-8 lg:py-20">
            <div class="text-center lg:text-left">
                <p class="text-[1.25rem] font-bold text-yellow">{{ __('48th Miami Lebanese Festival') }}</p>
                <h1 class="mt-3 font-title text-[2.625rem]! leading-[1.1]! lg:text-[4.25rem]!">{{ $campaign->title }}</h1>
                @if ($campaign->tagline)
                    <p class="mt-3 text-[1.5rem] font-bold">{{ $campaign->tagline }}</p>
                @endif
                <p class="mt-3 flex items-center justify-center gap-2 text-[1.25rem] font-bold lg:justify-start"><x-icon name="calendar" />{{ $date }}</p>
                <p class="mt-3 lg:text-[1.25rem]">{{ __('Join a live dance competition and help children with cancer. Come alone or bring your team.') }}</p>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center lg:justify-start">
                    @if ($open)
                        <x-button kind="join" :href="route('sign-up')">{{ __('Register now') }}</x-button>
                    @else
                        <p class="rounded-control bg-white px-6 py-4 font-bold text-navy">{{ __('Registration is not open right now') }}</p>
                    @endif
                    <x-button kind="light" href="#dancers">{{ __('See the dancers') }}</x-button>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-[340px] lg:max-w-[420px]">
                <x-dancing-squares set="photo" class="lg:hidden" />
                <img src="{{ asset('images/festival-dance.webp') }}" srcset="{{ asset('images/festival-dance-small.webp') }} 480w, {{ asset('images/festival-dance.webp') }} 720w" sizes="(min-width: 1024px) 420px, 340px" width="720" height="900" fetchpriority="high" alt="{{ __('Children in traditional dress dance hand in hand at a festival') }}" class="arch relative w-full border-4 border-white object-cover">
                @if ($days >= 0)
                    <p class="absolute -bottom-6 left-1/2 w-max -translate-x-1/2 rounded-card bg-yellow px-6 py-3 text-center leading-tight text-navy shadow-card">
                        @if ($days === 0)
                            <strong class="text-[1.5rem]">{{ __('It is today!') }}</strong>
                        @else
                            <strong class="font-title text-[2rem] leading-none">{{ $days }}</strong> <span class="font-bold">{{ trans_choice('day to go|days to go', $days) }}</span>
                        @endif
                    </p>
                @endif
            </div>
        </div>
    </section>

    {{-- When, where, time, tickets --}}
    <section class="mx-auto max-w-[1120px] px-4 py-14 lg:px-8">
        <h2 class="text-center">{{ __('The event') }}</h2>
        <dl x-data="glowCards" x-on:pointermove="follow($event)" class="glow-cards mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.35fr_1fr] lg:gap-4">
            <x-event-card icon="calendar" color="bg-teal" :label="__('Day')">{{ $date }}</x-event-card>
            @if ($campaign->event_time)
                <x-event-card icon="clock" color="bg-yellow" :label="__('Time')">{{ $campaign->event_time }}</x-event-card>
            @endif
            @if ($campaign->venue_address)
                <x-event-card icon="map-pin" color="bg-lime" :label="__('Place')" :big="false">
                    <strong>{{ $campaign->venue_name }}</strong><br>{{ $campaign->venue_address }}
                    <a href="{{ $campaign->mapUrl() }}" target="_blank" rel="noopener" class="flex min-h-12 items-center font-bold underline underline-offset-4">{{ __('Open the map') }}</a>
                </x-event-card>
            @endif
            @if ($campaign->ticket_text)
                <x-event-card icon="ticket" color="bg-orange" :label="__('Festival tickets')">{{ $campaign->ticket_text }}</x-event-card>
            @endif
        </dl>
        @unless ($campaign->details_final)
            <p class="mt-6 flex items-start justify-center gap-2 font-bold text-wait"><x-icon name="clock" />{{ __('These details are not final yet. Please check again before the event.') }}</p>
        @endunless
    </section>

    {{-- How to join --}}
    <section class="bg-teal-pale">
        <div class="mx-auto max-w-[1120px] px-4 py-14 lg:px-8">
            <h2 class="text-center">{{ __('How to join') }}</h2>
            <ol class="mt-8 grid gap-4 lg:grid-cols-3">
                @foreach ([
                    ['bg-yellow', __('Register'), __('Tell us your name and add a photo. Dance alone or with a team.')],
                    ['bg-teal', __('Get your own page'), __('We check your registration. Then we email you a link to your page.')],
                    ['bg-lime', __('Share it and dance'), __('Send your page to family and friends. Then come and dance on the day.')],
                ] as $i => [$color, $step, $words])
                    <li class="appear flex gap-4 rounded-card bg-white p-5 shadow-card lg:flex-col">
                        <span class="{{ $color }} grid size-14 shrink-0 place-items-center font-title text-[1.75rem] font-bold">{{ $i + 1 }}</span>
                        <span><strong class="block text-[1.25rem]">{{ $step }}</strong>{{ $words }}</span>
                    </li>
                @endforeach
            </ol>
            @if ($open)
                <p class="mt-8 text-center"><x-button kind="join" :href="route('sign-up')">{{ __('Register now') }}</x-button></p>
            @endif
        </div>
    </section>

    {{-- Story and plan for the day --}}
    <section class="mx-auto grid max-w-[1120px] items-center gap-10 px-4 py-14 lg:grid-cols-[1fr_1.2fr] lg:px-8">
        <img src="{{ asset('images/festival-kitchen.webp') }}" width="640" height="640" loading="lazy" alt="{{ __('Four volunteers in red aprons smile in the festival kitchen') }}" class="arch mx-auto aspect-[4/5] w-full max-w-[320px] object-cover lg:max-w-none">
        <div>
            <h2>{{ __('Food, music and dancing') }}</h2>
            <div class="mt-4 grid gap-4 whitespace-pre-line">{{ $campaign->story }}</div>
        </div>
    </section>

    @if ($schedule)
        <section class="relative overflow-hidden bg-navy text-white">
            <x-dancing-squares set="band" class="hidden sm:block" />
            <div class="relative mx-auto max-w-2xl px-4 py-14">
                <h2 class="text-center text-yellow">{{ __('Plan for the day') }}</h2>
                <ol class="mt-6 divide-y divide-white/30">
                    @foreach ($schedule as [$time, $what])
                        <li class="grid gap-x-6 py-4 sm:grid-cols-[8rem_1fr]"><strong class="text-[1.25rem]">{{ $time }}</strong><span>{{ $what }}</span></li>
                    @endforeach
                </ol>
                @unless ($campaign->details_final)
                    <p class="mt-4 text-center font-bold">{{ __('These times can change.') }}</p>
                @endunless
            </div>
        </section>
    @endif

    {{-- Dancers --}}
    <section id="dancers" class="scroll-mt-16 bg-page">
        <div x-data="{ find: '', match(words) { return words.includes(this.find.trim().toLowerCase()) } }" class="mx-auto max-w-[1120px] px-4 py-14 lg:px-8">
            <h2 class="text-center">{{ __('Meet the dancers') }}</h2>
            @if ($raised > 0)
                <p class="mt-2 text-center text-[1.25rem]"><strong>${{ number_format($raised) }}</strong> {{ __('raised so far') }}</p>
            @endif

            @if ($dancers->isEmpty())
                <x-empty-list class="mx-auto mt-8 max-w-xl" :title="__('No dancers yet')">{{ $open ? __('Be the first one to register!') : __('Please come back soon.') }}</x-empty-list>
            @else
                @if ($dancers->count() > 6)
                    <div x-cloak class="mx-auto mt-6 max-w-md">
                        <label for="find" class="mb-2 block font-bold">{{ __('Find by name or number') }}</label>
                        <input id="find" type="search" x-model="find" autocomplete="off" enterkeyhint="search" class="min-h-13 w-full rounded-control border-2 border-field bg-white px-4">
                    </div>
                @endif
                <ul class="mt-8 grid gap-3 min-[350px]:grid-cols-2 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($dancers as $dancer)
                        <li class="appear" data-words="{{ mb_strtolower("{$dancer->number} {$dancer->display_name}") }}" x-show="match($el.dataset.words)">
                            <x-dancer-card :dancer="$dancer" :show-votes="$campaign->voting_enabled && $campaign->donations_open" />
                        </li>
                    @endforeach
                </ul>
                <p x-cloak x-show="find && ! [...$root.querySelectorAll('[data-words]')].some((el) => match(el.dataset.words))" class="mt-6 text-center font-bold">{{ __('We did not find that dancer. Try a different name or number.') }}</p>
            @endif
        </div>
    </section>

    {{-- Why --}}
    <section class="relative overflow-hidden bg-white">
        <div class="mx-auto max-w-[1120px] px-4 py-14 text-center lg:px-8">
            <h2>{{ __('Why we dance') }}</h2>
            <p class="mx-auto mt-4 max-w-2xl">{{ __('The Children’s Cancer Center of Lebanon (CCCL) opened in Beirut in 2002. It gives free cancer treatment to children. It depends on donations.') }}</p>
            <dl class="mt-8 grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['5,900+', __('patients treated so far')],
                    ['2002', __('the year it opened')],
                    [__('Free'), __('treatment for children')],
                ] as [$number, $words])
                    <div class="appear flex flex-col-reverse rounded-card border-2 border-teal p-5">
                        <dt>{{ $words }}</dt>
                        <dd class="font-title text-[2.5rem] leading-tight font-bold">{{ $number }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Questions --}}
    <section class="bg-teal-pale">
        <div class="mx-auto max-w-2xl px-4 py-14">
            <h2 class="text-center">{{ __('Good to know') }}</h2>
            <div class="mt-8 grid gap-3">
                @foreach (array_filter([
                    [__('Can I dance with a team?'), __('Yes. Choose “A team” when you register. One person is the captain and fills in the form for everyone.')],
                    [__('Can children join?'), __('Yes. A parent or guardian must agree and give their name on the form.')],
                    [__('When will I see my page?'), __('We check every registration first. We will send you an email when your page is ready.')],
                    $campaign->voting_enabled ? [__('How do votes work?'), trans_choice('{1} Every $1 that people donate gives the dancer 1 vote.|[2,*] Every $1 that people donate gives the dancer :count votes.', $campaign->votes_per_dollar)] : null,
                    [__('I made a mistake in my registration. What can I do?'), __('Please call or email us. The phone number and email are at the bottom of this page.')],
                ]) as [$question, $answer])
                    <details class="group rounded-card bg-white shadow-card">
                        <summary class="flex min-h-15 list-none items-center justify-between gap-4 rounded-card p-4 font-bold [&::-webkit-details-marker]:hidden">{{ $question }}<x-icon name="chevron-down" class="transition-transform duration-200 group-open:rotate-180" /></summary>
                        <p class="px-4 pb-5">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    @if ($open)
        <section class="relative overflow-hidden bg-yellow">
            <div class="mx-auto max-w-2xl px-4 py-14 text-center">
                <h2>{{ __('Ready to dance?') }}</h2>
                <p class="mt-2">{{ __('It takes a few minutes. Have one photo ready.') }}</p>
                <p class="mt-6"><x-button :href="route('sign-up')">{{ __('Register now') }}</x-button></p>
            </div>
        </section>
    @endif
</x-layouts.public>
