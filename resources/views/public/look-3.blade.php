@php
    $open = $campaign->registration_open;
    $days = $campaign->daysToGo();
    $schedule = $campaign->scheduleLines();
    $raised = intdiv($raisedCents, 100);
    $date = $campaign->event_date->format('l, F j, Y');
@endphp
<x-layouts.public :title="$campaign->title" :campaign="$campaign" :tabs="false" :description="__('A live dance competition on :date in Miami, to help children with cancer. Register to dance, or cheer for a dancer.', ['date' => $date])">
    <x-slot:header>
        @vite(['resources/css/look3.css', 'resources/js/look3.js'])
        <header class="l3-header">
            <div class="l3-header-inner">
                <a class="l3-brand" href="#main" aria-label="{{ __('Go to the top of the page') }}"><x-logo on="dark" class="l3-logo" /></a>
                <button class="l3-menu-toggle" type="button" aria-expanded="false" aria-controls="l3-menu" aria-label="{{ __('Open menu') }}" data-open-label="{{ __('Open menu') }}" data-close-label="{{ __('Close menu') }}" data-l3-menu-toggle>
                    <span class="l3-menu-lines" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span class="l3-menu-word" aria-hidden="true" data-l3-menu-word data-menu-word="{{ __('Menu') }}" data-close-word="{{ __('Close') }}">{{ __('Menu') }}</span>
                    <span class="l3-menu-art" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></span>
                    <span class="sr-only" data-l3-menu-label>{{ __('Open menu') }}</span>
                </button>
                @if ($open)
                    <a class="l3-header-action" href="{{ route('sign-up') }}">{{ __('Register now') }} <span aria-hidden="true">&#8599;</span></a>
                @else
                    <a class="l3-header-action" href="#dancers">{{ __('Meet the dancers') }} <span aria-hidden="true">&#8599;</span></a>
                @endif
            </div>
        </header>
        <div id="l3-menu" class="l3-menu" aria-hidden="true" hidden inert>
            <div class="l3-menu-pattern" aria-hidden="true"></div>
            <div class="l3-menu-inner l3-wrap">
                <nav class="l3-menu-links" aria-label="{{ __('Page sections') }}">
                    <a href="#event">{{ __('The event') }}</a>
                    <a href="#story">{{ __('Our story') }}</a>
                    <a href="#dancers">{{ __('Meet the dancers') }}</a>
                    <a href="#l3-join-title">{{ __('How to join') }}</a>
                    <a href="#l3-why-title">{{ __('Why we dance') }}</a>
                    <a href="#l3-faq-title">{{ __('Good to know') }}</a>
                </nav>
                <aside class="l3-menu-card" aria-label="{{ __('Support the dancers') }}">
                    <span class="l3-menu-card-mark" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
                    <h2>{{ __('Support the dancers') }}</h2>
                    @if (config('donations.enabled') && $campaign->donations_open && config('services.paypal.client_id'))
                        <p>{{ __('Choose a dancer and make a donation to help children with cancer.') }}</p>
                    @else
                        <p>{{ __('Donating opens soon') }}</p>
                    @endif
                    <a href="#dancers">{{ __('Meet the dancers') }} <span aria-hidden="true">&#8599;</span></a>
                </aside>
                <div class="l3-menu-footer">
                    @if ($open)<a href="{{ route('sign-up') }}">{{ __('Register now') }}</a>@endif
                    <a href="{{ route('privacy') }}">{{ __('Privacy') }}</a>
                </div>
            </div>
            <button class="l3-menu-close" type="button" data-l3-menu-close>{{ __('Close menu') }} <span aria-hidden="true">&times;</span></button>
        </div>
    </x-slot:header>

    <div class="look3">
        <div class="l3-intro-stage">
        <div class="l3-intro-pin">
        <section class="l3-hero" aria-labelledby="l3-title">
            <div class="l3-hero-pattern" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
            <div class="l3-pointer-glow" aria-hidden="true"></div>
            <div class="l3-hero-content l3-wrap">
                <p class="l3-kicker l3-kicker-light">{{ __('48th Miami Lebanese Festival') }}</p>
                <h1 id="l3-title" aria-label="{{ $campaign->title }}"><span>{{ __('We believe') }}</span><span class="l3-word-frame"><em>@if (str_starts_with($campaign->title, 'Dance'))<span class="l3-dance-d" data-l3-photo-origin><svg viewBox="0 0 776 708" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><defs><clipPath id="l3-d-counter"><path transform="translate(0 708) scale(1 -1)" d="M342 690Q296 690 282 673Q268 656 268 604L268 104Q268 52 282.5 35Q297 18 343 18Q427 18 475.5 57.5Q524 97 545 173Q566 249 566 358Q566 470 543.5 543.5Q521 617 472 653.5Q423 690 342 690Z"/></clipPath></defs><image href="{{ asset('images/festival-dance-small.webp') }}" x="268" y="18" width="298" height="672" preserveAspectRatio="xMidYMid slice" clip-path="url(#l3-d-counter)"/><path transform="translate(0 708) scale(1 -1)" fill="currentColor" fill-rule="evenodd" d="M343 708Q540 708 636 618.5Q732 529 732 362Q732 253 685 171.5Q638 90 548.5 45Q459 0 334 0Q318 0 292 1Q266 2 238 2.5Q210 3 188 3Q144 3 101.5 2.5Q59 2 34 0L34 20Q66 22 82 28Q98 34 103.5 52Q109 70 109 106L109 602Q109 639 103.5 656.5Q98 674 81.5 680.5Q65 687 34 688L34 708Q59 707 101.5 705.5Q144 704 186 705Q222 706 267.5 707Q313 708 343 708ZM342 690Q296 690 282 673Q268 656 268 604L268 104Q268 52 282.5 35Q297 18 343 18Q427 18 475.5 57.5Q524 97 545 173Q566 249 566 358Q566 470 543.5 543.5Q521 617 472 653.5Q423 690 342 690Z"/></svg></span>{{ mb_substr($campaign->title, 1) }}@else{{ $campaign->title }}@endif</em></span><span>{{ __('can make a difference.') }}</span></h1>
                <p class="l3-hero-intro">{{ __('Join a live dance competition and help children with cancer. Come alone or bring your team.') }}</p>
                <a class="l3-hero-down" href="#l3-photo" data-l3-scroll-cue>{{ __('Scroll to explore') }} <span aria-hidden="true">&#8595;</span></a>
            </div>
        </section>

        <div id="l3-photo" class="l3-photo-scene">
            <div class="l3-photo-banner">
                <img src="{{ asset('images/festival-dance-wide.webp') }}" srcset="{{ asset('images/festival-dance-small.webp') }} 480w, {{ asset('images/festival-dance.webp') }} 720w, {{ asset('images/festival-dance-wide.webp') }} 1536w" sizes="100vw" width="1536" height="864" fetchpriority="high" alt="{{ __('Children in traditional dress dance hand in hand at a festival') }}">
            </div>
            <div class="l3-photo-overlay">
                <div class="l3-photo-caption l3-wrap"><p>{{ $campaign->tagline ?: __('Dance together. Give together.') }}</p><span>{{ $date }}</span></div>
                @if ($days >= 0)
                    <p class="l3-photo-count">@if ($days === 0)<strong>{{ __('Today') }}</strong>@else<strong>{{ $days }}</strong> <span>{{ trans_choice('day to go|days to go', $days) }}</span>@endif</p>
                @endif
            </div>
        </div>
        </div>
        </div>

        <section class="l3-feature" aria-label="{{ __('Support the dancers') }}"><div class="l3-wrap l3-feature-inner"><div><p class="l3-kicker">{{ __('Join the movement') }}</p><h2>{{ __('You can make a difference.') }}</h2><p>{{ __('Choose a dancer to cheer on, or join the dance yourself.') }}</p></div><div class="l3-feature-actions"><a class="l3-button l3-button-navy" href="#dancers">{{ __('Meet the dancers') }} <span aria-hidden="true">&#8599;</span></a>@if ($open)<a class="l3-text-link" href="{{ route('sign-up') }}">{{ __('Register now') }} <span aria-hidden="true">&#8599;</span></a>@else<p>{{ __('Registration is not open right now') }}</p>@endif</div></div></section>

        <section id="event" class="l3-event l3-section" aria-labelledby="l3-event-title">
            <div class="l3-wrap l3-event-grid">
                <div>
                    <p class="l3-kicker">{{ __('Join us in Miami') }}</p>
                    <h2 id="l3-event-title">{{ __('A day to dance. A cause to come together for.') }}</h2>
                    <p class="l3-lead">{{ $date }}@if ($campaign->event_time) <span aria-hidden="true">&middot;</span> {{ $campaign->event_time }}@endif</p>
                    @if ($days >= 0)<p class="l3-countdown">{{ $days === 0 ? __('It is today!') : trans_choice('1 day to go|:count days to go', $days) }}</p>@endif
                </div>
                <div class="l3-event-facts">
                    <div><span>{{ __('Day') }}</span><strong>{{ $date }}</strong></div>
                    @if ($campaign->event_time)<div><span>{{ __('Time') }}</span><strong>{{ $campaign->event_time }}</strong></div>@endif
                    @if ($campaign->venue_address)
                        <div><span>{{ __('Place') }}</span><strong>{{ $campaign->venue_name }}<br>{{ $campaign->venue_address }}</strong><a href="{{ $campaign->mapUrl() }}" target="_blank" rel="noopener">{{ __('Open the map') }} &#8599;</a></div>
                    @endif
                    @if ($campaign->ticket_text)<div><span>{{ __('Festival tickets') }}</span><strong>{{ $campaign->ticket_text }}</strong></div>@endif
                    @unless ($campaign->details_final)<p class="l3-note">{{ __('These details are not final yet. Please check again before the event.') }}</p>@endunless
                </div>
            </div>
        </section>

        <section class="l3-join l3-section" aria-labelledby="l3-join-title">
            <div class="l3-wrap">
                <p class="l3-kicker">{{ __('Everyone has a part to play') }}</p>
                <h2 id="l3-join-title">{{ __('How to join') }}</h2>
                <ol class="l3-steps">
                    @foreach ([
                        [__('Register'), __('Tell us your name and add a photo. Dance alone or with a team.')],
                        [__('Get your own page'), __('We check your registration. Then we email you a link to your page.')],
                        [__('Share it and dance'), __('Send your page to family and friends. Then come and dance on the day.')],
                    ] as $i => [$step, $words])
                        <li><span class="l3-step-number">0{{ $i + 1 }}</span><h3>{{ $step }}</h3><p>{{ $words }}</p></li>
                    @endforeach
                </ol>
                @if ($open)<a class="l3-button l3-button-navy" href="{{ route('sign-up') }}">{{ __('Register now') }} <span aria-hidden="true">&#8599;</span></a>@endif
            </div>
        </section>

        <section id="story" class="l3-story" aria-labelledby="l3-story-title">
            <div class="l3-story-image"><img src="{{ asset('images/festival-kitchen.webp') }}" width="640" height="640" loading="lazy" alt="{{ __('Four volunteers in red aprons smile in the festival kitchen') }}"></div>
            <div class="l3-story-copy">
                <p class="l3-kicker l3-kicker-light">{{ __('The festival') }}</p>
                <h2 id="l3-story-title">{{ __('Food, music and dancing') }}</h2>
                <div class="l3-story-words">{{ $campaign->story }}</div>
            </div>
        </section>

        @if ($schedule)
            <section class="l3-schedule l3-section" aria-labelledby="l3-schedule-title">
                <div class="l3-wrap l3-schedule-grid">
                    <div><p class="l3-kicker">{{ __('On the day') }}</p><h2 id="l3-schedule-title">{{ __('Plan for the day') }}</h2><p>{{ __('Music, food and dancing, all in one place.') }}</p></div>
                    <div><ol>@foreach ($schedule as [$time, $what])<li><strong>{{ $time }}</strong><span>{{ $what }}</span></li>@endforeach</ol>@unless ($campaign->details_final)<p class="l3-note">{{ __('These times can change.') }}</p>@endunless</div>
                </div>
            </section>
        @endif

        <section id="dancers" class="l3-dancers l3-section" aria-labelledby="l3-dancers-title">
            <div class="l3-wrap" x-data="{ find: '', match(words) { return words.includes(this.find.trim().toLowerCase()) } }">
                <div class="l3-dancers-heading"><div><p class="l3-kicker">{{ __('The people making it happen') }}</p><h2 id="l3-dancers-title">{{ __('Meet the dancers') }}</h2></div>@if ($raised > 0)<p><strong>${{ number_format($raised) }}</strong> {{ __('raised so far') }}</p>@endif</div>
                @if ($dancers->isEmpty())
                    <x-empty-list class="mt-8" :title="__('No dancers yet')">{{ $open ? __('Be the first one to register!') : __('Please come back soon.') }}</x-empty-list>
                @else
                    @if ($dancers->count() > 6)<div class="l3-search" x-cloak><label for="l3-find">{{ __('Find by name or number') }}</label><input id="l3-find" type="search" x-model="find" autocomplete="off" enterkeyhint="search"></div>@endif
                    <ul class="l3-dancer-grid">@foreach ($dancers as $dancer)<li data-words="{{ mb_strtolower("{$dancer->number} {$dancer->display_name}") }}" x-show="match($el.dataset.words)"><x-dancer-card :dancer="$dancer" :show-votes="$campaign->voting_enabled && $campaign->donations_open" /></li>@endforeach</ul>
                    <p x-cloak x-show="find && ! [...$root.querySelectorAll('[data-words]')].some((el) => match(el.dataset.words))" class="l3-no-results">{{ __('We did not find that dancer. Try a different name or number.') }}</p>
                @endif
            </div>
        </section>

        <section class="l3-why l3-section" aria-labelledby="l3-why-title">
            <div class="l3-wrap l3-why-grid"><div><p class="l3-kicker">{{ __('Why we dance') }}</p><h2 id="l3-why-title">{{ __('Every child deserves a chance to get better.') }}</h2><p>{{ __('The Children’s Cancer Center of Lebanon (CCCL) opened in Beirut in 2002. It gives free cancer treatment to children. It depends on donations.') }}</p></div><dl><div><dd>5,900+</dd><dt>{{ __('patients treated so far') }}</dt></div><div><dd>2002</dd><dt>{{ __('the year it opened') }}</dt></div><div><dd>{{ __('Free') }}</dd><dt>{{ __('treatment for children') }}</dt></div></dl></div>
        </section>

        <section class="l3-faq l3-section" aria-labelledby="l3-faq-title"><div class="l3-wrap l3-faq-grid"><div><p class="l3-kicker">{{ __('Good to know') }}</p><h2 id="l3-faq-title">{{ __('Your questions, answered.') }}</h2></div><div class="l3-questions">
            @foreach (array_filter([
                [__('Can I dance with a team?'), __('Yes. Choose “A team” when you register. One person is the captain and fills in the form for everyone.')],
                [__('Can children join?'), __('Yes. A parent or guardian must agree and give their name on the form.')],
                [__('When will I see my page?'), __('We check every registration first. We will send you an email when your page is ready.')],
                $campaign->voting_enabled ? [__('How do votes work?'), trans_choice('{1} Every $1 that people donate gives the dancer 1 vote.|[2,*] Every $1 that people donate gives the dancer :count votes.', $campaign->votes_per_dollar)] : null,
                [__('I made a mistake in my registration. What can I do?'), __('Please call or email us. The phone number and email are at the bottom of this page.')],
            ]) as [$question, $answer])<details><summary>{{ $question }} <span aria-hidden="true">+</span></summary><p>{{ $answer }}</p></details>@endforeach
        </div></div></section>

        @if ($open)<section class="l3-last"><div class="l3-wrap"><p class="l3-kicker l3-kicker-light">{{ __('Join the dance') }}</p><h2>{{ __('Ready to dance?') }}</h2><p>{{ __('It takes a few minutes. Have one photo ready.') }}</p><a class="l3-button l3-button-yellow" href="{{ route('sign-up') }}">{{ __('Register now') }} <span aria-hidden="true">&#8599;</span></a></div></section>@endif
    </div>
</x-layouts.public>
