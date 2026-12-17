@php
    $open = $campaign->registration_open;
    $days = $campaign->daysToGo();
    $schedule = $campaign->scheduleLines();
    $date = $campaign->event_date->format('l, F j, Y');
    $news = array_filter([
        $days > 0 ? trans_choice('1 day to go|:count days to go', $days) : null,
        $date,
        $campaign->venue_name,
        $open ? __('Registration is open') : null,
    ]);
    $why = __('The Children’s Cancer Center of Lebanon gives free cancer treatment to children. It depends on donations. So we show up. We join hands. And we dance.');
@endphp
<x-layouts.public :title="$campaign->title" :campaign="$campaign">
    <x-slot:header>
        @vite(['resources/css/look2.css', 'resources/js/look2/index.js'])
        <script>
            if (document.documentElement.classList.contains('still') || matchMedia('(prefers-reduced-motion: reduce), (max-height: 30rem)').matches) document.documentElement.classList.add('calm');
        </script>
        <header class="fixed inset-x-3 top-[calc(0.75rem+env(safe-area-inset-top))] z-40 mx-auto max-w-[680px] rounded-card border border-white/25 bg-navy p-1.5 text-white shadow-[0_12px_32px_rgb(29_27_64/0.35)]">
            <div class="flex items-center justify-between gap-3 pl-3">
                <a href="#main" class="flex min-h-12 items-center"><x-logo on="dark" class="h-9" /></a>
                <nav aria-label="{{ __('Main') }}" class="flex items-center">
                    <a href="#program" class="hidden min-h-12 items-center px-4 font-bold hover:text-yellow sm:flex">{{ __('The event') }}</a>
                    <a href="#dancers" class="hidden min-h-12 items-center px-4 font-bold hover:text-yellow sm:flex">{{ __('Dancers') }}</a>
                    @if ($open)
                        <a href="{{ route('sign-up') }}" class="tap flex min-h-12 items-center rounded-control bg-yellow px-5 font-bold text-navy">{{ __('Register now') }}</a>
                    @endif
                </nav>
            </div>
            <div aria-hidden="true" class="mt-1.5 hidden overflow-hidden rounded-[8px] bg-white py-0.5 text-base font-bold text-navy sm:block [@media(max-height:30rem)]:hidden!">
                <div class="look-ticker">
                    @for ($i = 0; $i < 4; $i++)
                        @foreach ($news as $line)
                            <span class="flex items-center gap-6 pl-6 whitespace-nowrap">{{ $line }}<span class="size-2.5 rotate-12 bg-orange"></span></span>
                        @endforeach
                    @endfor
                </div>
            </div>
        </header>
    </x-slot:header>

    {{-- 1. Rings of words turn like circles of dancers. Scrolling goes through them, into the real dance. --}}
    <section data-look="hero" class="look-hero bg-navy">
        <div class="look-pin">
            <div class="look-hero-first">
                <canvas data-look="hero-rings" aria-hidden="true" class="look-canvas"></canvas>
                <p data-look="hint" aria-hidden="true" data-start="{{ __('Press and hold') }}" data-keep="{{ __('Keep holding…') }}" data-release="{{ __('Now let go!') }}" class="look-hint rounded-full bg-white px-4 py-1 text-base font-bold whitespace-nowrap text-navy motion-reduce:hidden">{{ __('Press and hold') }}</p>

                <div data-look="panel" class="look-panel flex flex-col justify-center bg-teal-pale px-5 pt-6 pb-[calc(5.75rem+env(safe-area-inset-bottom))] lg:px-[6vw] lg:pb-6">
                    <canvas data-look="air" aria-hidden="true" class="look-air"></canvas>
                    <p class="font-bold text-teal-dark lg:text-[1.25rem]">{{ __('48th Miami Lebanese Festival') }}</p>
                    <h1 class="mt-1 font-title text-[2.5rem]! leading-[1.05]! lg:mt-3 lg:text-[clamp(3rem,5.6vw,5.5rem)]!">{{ $campaign->title }}</h1>
                    <p class="mt-3 lg:mt-5 lg:max-w-md lg:text-[1.25rem]">{{ __('Join hands, join the circle, and help children with cancer.') }}</p>
                    <p class="mt-3 flex items-center gap-2 font-bold lg:mt-5 lg:text-[1.25rem]"><x-icon name="calendar" />{{ $date }}</p>
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row lg:mt-8">
                        @if ($open)
                            <x-button kind="join" :href="route('sign-up')">{{ __('Register now') }}</x-button>
                        @else
                            <p class="font-bold">{{ __('Registration is not open right now') }}</p>
                        @endif
                        <x-button kind="second" href="#dancers" class="hidden! lg:inline-flex!">{{ __('See the dancers') }}</x-button>
                    </div>
                    <p class="mt-10 hidden items-center gap-2 lg:flex"><x-icon name="chevron-down" />{{ __('Scroll down to join the dance') }}</p>
                </div>
            </div>

            <div data-look="photo" class="look-photo">
                <picture>
                    <source media="(max-aspect-ratio: 1/1)" srcset="{{ asset('images/festival-dance-tall.webp') }}">
                    <img src="{{ asset('images/festival-dance-wide.webp') }}" width="1455" height="818" alt="{{ __('People hold hands and dance at the Miami Lebanese Festival') }}">
                </picture>
                <div class="absolute inset-0 bg-linear-to-b from-navy via-navy/60 via-30% to-transparent to-60% lg:bg-linear-to-l lg:via-navy/75 lg:via-45% lg:to-75%"></div>
                <div data-look="photo-words" class="absolute inset-x-0 top-0 px-5 pt-28 text-white lg:top-auto lg:bottom-0 lg:left-1/2 lg:pr-[4vw] lg:pb-24">
                    <h2 class="font-title text-[2.75rem]! leading-[1.05]! lg:text-[clamp(3.5rem,7vw,7.5rem)]!">{{ __('Hand in hand.') }}</h2>
                    <p class="mt-3 max-w-xl text-[1.25rem] lg:text-[1.5rem]">{{ __('One circle, all for the children.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. The program comes out of a slot, line by line. --}}
    <section id="program" data-look="program" class="scroll-mt-20 bg-teal-pale">
        <div class="mx-auto grid max-w-[1120px] gap-10 px-4 py-20 lg:grid-cols-[1fr_1.15fr] lg:gap-16 lg:px-8 lg:py-32">
            <div class="lg:sticky lg:top-44 lg:self-start">
                <h2 class="text-[2.5rem]! lg:text-[4rem]!">{{ __('Save the day.') }}</h2>
                <p class="mt-4 max-w-md text-[1.25rem]">{{ __('Food, music and a live dance competition. Bring your family and friends.') }}</p>
                @if ($days > 0)
                    <p class="mt-8 flex items-end gap-4"><span class="grid size-32 -rotate-6 place-items-center bg-yellow font-title text-[4rem] leading-none font-bold">{{ $days }}</span><span class="pb-2 text-[1.5rem] font-bold">{{ trans_choice('day to go|days to go', $days) }}</span></p>
                @endif
            </div>

            <div class="mx-auto w-full max-w-xl">
                <div aria-hidden="true" class="relative z-10 h-5 rounded-full bg-navy shadow-[0_6px_14px_rgb(29_27_64/0.35)]"></div>
                <div class="-mt-2.5 overflow-hidden px-3 pb-6">
                    <div data-look="paper" class="look-paper bg-white px-5 pt-10 sm:px-8">
                        <dl class="grid gap-5">
                            @foreach (array_filter([
                                ['calendar', __('Day'), $date],
                                $campaign->event_time ? ['clock', __('Time'), $campaign->event_time] : null,
                                $campaign->venue_address ? ['map-pin', __('Place'), "{$campaign->venue_name}, {$campaign->venue_address}"] : null,
                                $campaign->ticket_text ? ['ticket', __('Festival tickets'), $campaign->ticket_text] : null,
                            ]) as [$icon, $label, $words])
                                <div class="grid grid-cols-[2rem_1fr] gap-x-3">
                                    <x-icon :name="$icon" class="row-span-2 size-7! translate-y-1" />
                                    <dt class="text-text-soft">{{ $label }}</dt>
                                    <dd class="text-[1.25rem] leading-snug font-bold">{{ $words }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if ($campaign->venue_address)
                            <x-button kind="second" class="mt-6 sm:w-full" :href="$campaign->mapUrl()" target="_blank" rel="noopener">{{ __('Open the map') }}</x-button>
                        @endif
                        @if ($schedule)
                            <h3 class="mt-8 border-t-3 border-dotted border-navy/35 pt-6 text-[1.5rem]">{{ __('Plan for the day') }}</h3>
                            <ol class="mt-3 grid gap-3">
                                @foreach ($schedule as [$time, $what])
                                    <li class="flex items-end gap-2"><strong class="whitespace-nowrap">{{ $time }}</strong><span aria-hidden="true" class="look-dots"></span><span class="max-w-[60%] text-right">{{ $what }}</span></li>
                                @endforeach
                            </ol>
                        @endif
                        @unless ($campaign->details_final)
                            <p class="mt-6 font-bold text-wait">{{ __('These details are not final yet. Please check again before the event.') }}</p>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
        <x-squares-edge class="text-navy" />
    </section>

    {{-- 3. One dancer, then friends, then everybody. --}}
    <section data-look="steps" class="look-steps -mt-px bg-navy text-white">
        <div class="look-pin">
            <div class="mx-auto max-w-[1120px] px-5 pt-28 lg:px-8 lg:pt-40">
                <h2 class="text-[1.25rem]! text-yellow lg:text-[1.5rem]!">{{ __('How to join') }}</h2>
                <ol class="look-step-list mt-4 grid gap-8">
                    @foreach ([
                        ['bg-yellow', __('Register.'), __('Tell us your name and add a photo. Come alone or with a team.')],
                        ['bg-teal', __('Get your own page.'), __('We check your registration. Then we email you a link to your page.')],
                        ['bg-lime', __('Share it, and dance.'), __('Send your page to family and friends. Then come and dance on the day.')],
                    ] as $i => [$color, $step, $words])
                        <li data-look="step" class="look-step flex items-start gap-4 lg:gap-8">
                            <span class="look-step-number {{ $color }} grid size-14 shrink-0 place-items-center font-title text-[1.75rem] font-bold text-navy lg:size-24 lg:text-[3rem]">{{ $i + 1 }}</span>
                            <div>
                                <h3 class="text-[2rem] lg:text-[4rem]">{{ $step }}</h3>
                                <p class="mt-2 max-w-xl lg:text-[1.5rem]">{{ $words }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="look-floor"><canvas data-look="dancers" aria-hidden="true" class="look-canvas"></canvas></div>
        </div>
    </section>

    {{-- 4. Why: the words light up while scrolling. --}}
    <section class="overflow-hidden bg-white">
        <div class="mx-auto max-w-[1120px] px-5 py-24 lg:px-8 lg:py-40">
            <h2 class="font-bold text-teal-dark lg:text-[1.5rem]">{{ __('Why we dance') }}</h2>
            <p class="mt-4 font-title text-[2rem] leading-[1.25] font-bold lg:text-[3.75rem] lg:leading-[1.15]">
                @foreach (explode(' ', $why) as $word)
                    <span data-look="word" class="look-word">{{ $word }}</span>
                @endforeach
            </p>
            <dl class="mx-auto mt-20 grid max-w-[18rem] sm:max-w-none sm:grid-cols-3 lg:mt-32">
                @foreach ([
                    ['5,900+', __('patients treated so far'), 'bg-teal', '-5deg', ''],
                    ['2002', __('the year the center opened'), 'bg-yellow', '4deg', '-mt-5 sm:mt-10 sm:-ml-5'],
                    [__('Free'), __('treatment for children'), 'bg-orange', '-3deg', '-mt-5 sm:mt-0 sm:-ml-5'],
                ] as [$number, $words, $color, $tilt, $place])
                    <div data-look="fact" style="--tilt: {{ $tilt }}" class="look-fact {{ $color }} {{ $place }} flex aspect-square flex-col-reverse justify-center p-5 text-center">
                        <dt class="leading-tight lg:text-[1.25rem]">{{ $words }}</dt>
                        <dd class="font-title text-[3.5rem] leading-tight font-bold sm:text-[2.75rem] lg:text-[5rem]">{{ $number }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- 5. Dancers --}}
    <section id="dancers" class="scroll-mt-20 bg-teal-pale">
        <div class="mx-auto max-w-[1120px] px-4 pt-20 lg:px-8 lg:pt-28">
            <h2 class="text-[2.5rem]! lg:text-[4rem]!">{{ __('Meet the dancers.') }}</h2>
            @if ($dancers->isEmpty())
                <x-empty-list class="mt-8" :title="__('No dancers yet')">{{ $open ? __('Be the first one to register!') : __('Please come back soon.') }}</x-empty-list>
            @else
                <ul class="mt-8 grid gap-3 min-[350px]:grid-cols-2 sm:gap-4 lg:grid-cols-4">
                    @foreach ($dancers->take(4) as $dancer)
                        <li class="appear"><x-dancer-card :dancer="$dancer" /></li>
                    @endforeach
                </ul>
                <p class="mt-8"><x-button kind="second" :href="route('landing').'#dancers'">{{ __('See all dancers') }}</x-button></p>
            @endif
        </div>
        <x-squares-edge class="mt-16 text-navy" />
    </section>

    {{-- 6. The circle closes around the button. --}}
    <section class="relative -mt-px grid min-h-[100svh] place-items-center overflow-hidden border-b border-white/25 bg-navy px-4 text-center text-white">
        <canvas data-look="end-rings" aria-hidden="true" class="look-canvas"></canvas>
        <div class="pointer-events-none relative w-[17rem] lg:w-[27rem]">
            <h2 class="font-title text-[2.25rem]! leading-[1.1]! lg:text-[3.75rem]!">{{ $open ? __('There is a place for you.') : __('See you at the dance.') }}</h2>
            @if ($open)
                <p class="mt-3">{{ __('It takes a few minutes. Have one photo ready.') }}</p>
                <p class="mt-5"><x-button kind="join" class="pointer-events-auto" :href="route('sign-up')">{{ __('Register now') }}</x-button></p>
            @endif
        </div>
    </section>
</x-layouts.public>
