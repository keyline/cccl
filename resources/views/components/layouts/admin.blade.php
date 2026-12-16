@props(['title'])
@php
    // Show only links this person can use. The routes check permission again.
    $links = [
        ['admin.home', 'house', __('Home')],
        ['admin.dancers.index', 'users', __('Dancers')],
        ['admin.donations.index', 'ticket', __('Donations')],
    ];
    if (auth()->user()->isSuperAdmin()) {
        array_push($links,
            ['admin.staff.index', 'shield', __('Admins')],
            ['admin.settings.edit', 'settings', __('Settings')],
            ['admin.activity', 'activity', __('Activity')],
        );
    }
@endphp
<x-layouts.base :title="$title" private class="bg-page">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-4">{{ __('Skip to page') }}</a>

    <div class="lg:grid lg:min-h-dvh lg:grid-cols-[260px_1fr]">
        <header x-data="{ open: false }" x-on:keydown.escape="open = false" class="sticky top-0 z-40 bg-white pt-[env(safe-area-inset-top)] shadow-card lg:h-dvh">
            <div class="flex min-h-16 items-center justify-between px-4 lg:px-6 lg:pt-6">
                <a href="{{ route('admin.home') }}"><x-logo class="h-12 lg:h-18" /></a>

                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-expanded="false" aria-controls="menu" class="tap inline-flex min-h-12 items-center gap-2 rounded-control border-2 border-navy px-4 font-bold lg:hidden">
                    <x-icon name="menu" x-show="! open" />
                    <x-icon name="x" x-show="open" x-cloak />
                    <span x-text="open ? @js(__('Close')) : @js(__('Menu'))">{{ __('Menu') }}</span>
                </button>
            </div>

            <nav id="menu" aria-label="{{ __('Menu') }}" x-bind:class="{ hidden: ! open }" class="hidden max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-line p-4 lg:block lg:border-0 lg:pt-8">
                <ul class="grid gap-1">
                    @foreach ($links as [$route, $icon, $label])
                        @php($here = request()->routeIs(str_replace(['.index', '.edit'], '.*', $route)))
                        <li>
                            <a href="{{ route($route) }}" @if ($here) aria-current="page" @endif @class(['flex min-h-13 items-center gap-3 rounded-control px-4 font-bold', 'bg-teal-pale' => $here])>
                                <x-icon :name="$icon" />{{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 border-t border-line pt-4">
                    <p class="px-4 text-base text-text-soft">{{ auth()->user()->name }}<br>{{ auth()->user()->role->label() }}</p>
                    <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
                        @csrf
                        <button type="submit" class="flex min-h-13 w-full items-center gap-3 rounded-control px-4 text-left font-bold">
                            <x-icon name="log-out" />{{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </nav>
        </header>

        <main id="main" class="mx-auto w-full max-w-[1120px] min-w-0 px-4 py-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] lg:p-8">
            <h1 class="mb-6">{{ $title }}</h1>
            <x-messages />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
