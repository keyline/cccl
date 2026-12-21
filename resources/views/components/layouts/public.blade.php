@props(['title', 'campaign', 'description' => null, 'shareImage' => null, 'back' => null, 'tabs' => true, 'footer' => true, 'private' => false])
@php
    $open = $campaign->registration_open;
    $links = [
        ['house', __('Home'), route('landing'), request()->routeIs('landing')],
        ['users', __('Dancers'), route('landing').'#dancers', request()->routeIs('dancers.*')],
        ['user-plus', __('Join'), route('sign-up'), request()->routeIs('sign-up*')],
    ];
@endphp
<x-layouts.base :title="$title" :description="$description" :share-image="$shareImage" :private="$private" @class(['public-site', 'pb-[calc(4.5rem+env(safe-area-inset-bottom))] lg:pb-0' => $tabs])>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-4">{{ __('Skip to page') }}</a>

    @isset($header)
        {{ $header }}
    @else
    <header class="sticky top-0 z-40 bg-white pt-[env(safe-area-inset-top)] shadow-card">
        <div class="mx-auto flex min-h-16 max-w-[1120px] items-center justify-between gap-4 px-4 lg:px-8">
            @if ($back)
                <a href="{{ $back }}" class="-ml-2 inline-flex min-h-12 items-center gap-2 px-2 font-bold lg:hidden"><x-icon name="arrow-left" />{{ __('Back') }}</a>
            @endif
            <a href="{{ route('landing') }}" class="flex min-h-12 items-center gap-4">
                <x-logo class="h-11 lg:h-13" />
                <span @class(['h-9 w-0.5 bg-line', 'hidden sm:block' => $back])></span>
                <img src="{{ asset('images/our-lady-of-lebanon.webp') }}" width="600" height="259" alt="{{ __('Our Lady of Lebanon, Miami') }}" @class(['h-10 w-auto lg:h-12', 'hidden sm:block' => $back])>
            </a>
            <nav aria-label="{{ __('Main') }}" class="hidden items-center gap-2 lg:flex">
                @foreach (array_slice($links, 0, 2) as [$icon, $word, $url, $here])
                    <a href="{{ $url }}" @if ($here) aria-current="page" @endif class="inline-flex min-h-12 items-center rounded-control px-4 font-bold hover:bg-teal-pale">{{ $word }}</a>
                @endforeach
                @if ($open)
                    <x-button kind="join" class="min-h-12!" :href="route('sign-up')">{{ __('Register now') }}</x-button>
                @endif
            </nav>
        </div>
    </header>
    @endisset

    <main id="main">{{ $slot }}</main>

    @if ($footer)
        <footer class="bg-navy text-white">
            <div class="mx-auto grid max-w-[1120px] gap-8 px-4 py-12 lg:grid-cols-3 lg:px-8">
                <div>
                    <x-logo on="dark" class="h-16" />
                    <p class="mt-4">{{ __('Every donation helps the Children’s Cancer Center of Lebanon, through CCCL USA.') }}</p>
                    <p class="mt-3">{{ __('Donations are powered by Blinders Vision Foundation.') }}</p>
                </div>
                <div>
                    <p class="font-bold text-yellow">{{ __('Where') }}</p>
                    <p>{{ $campaign->venue_name }}<br>{{ $campaign->venue_address }}</p>
                    <a href="https://www.ololmiami.org" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center font-bold underline underline-offset-4">{{ __('Visit the church website') }}</a>
                </div>
                <div>
                    @if ($campaign->contact_phone || $campaign->contact_email)
                        <p class="font-bold text-yellow">{{ __('Questions?') }}</p>
                        @if ($campaign->contact_phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $campaign->contact_phone) }}" class="flex min-h-12 items-center gap-2 font-bold underline underline-offset-4"><x-icon name="phone" />{{ $campaign->contact_phone }}</a>
                        @endif
                        @if ($campaign->contact_email)
                            <a href="mailto:{{ $campaign->contact_email }}" class="flex min-h-12 items-center gap-2 font-bold break-all underline underline-offset-4"><x-icon name="mail" />{{ $campaign->contact_email }}</a>
                        @endif
                    @endif
                </div>
                @foreach (array_filter([$campaign->tax_text, $campaign->legal_text]) as $words)
                    <p class="text-base whitespace-pre-line lg:col-span-3">{{ $words }}</p>
                @endforeach
                <div class="flex flex-wrap items-center gap-x-8 gap-y-2 border-t border-white/30 pt-4 text-base lg:col-span-3">
                    <a href="{{ route('privacy') }}" class="inline-flex min-h-12 items-center font-bold underline underline-offset-4">{{ __('Privacy') }}</a>
                    <x-stop-motion />
                </div>
            </div>
        </footer>
    @endif

    @if ($tabs)
        <nav aria-label="{{ __('Main') }}" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
            <ul class="mx-auto grid max-w-md grid-cols-3">
                @foreach ($links as [$icon, $word, $url, $here])
                    <li>
                        <a href="{{ $url }}" @if ($here) aria-current="page" @endif class="tap group flex min-h-18 flex-col items-center justify-center gap-0.5 text-base">
                            <span @class(['grid h-8 w-16 place-items-center rounded-full', 'bg-teal-pale' => $here])><x-icon :name="$icon" /></span>
                            <span @class(['font-bold' => $here])>{{ $word }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
</x-layouts.base>
