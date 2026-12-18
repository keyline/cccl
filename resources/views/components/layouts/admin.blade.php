@props(['title'])
@php
    $links = [
        ['admin.home', 'house', __('Overview')],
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
    $initials = collect(explode(' ', trim(auth()->user()->name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
@endphp
<x-layouts.base :title="$title" private class="admin-shell bg-page">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-4">{{ __('Skip to page') }}</a>
    <div class="lg:grid lg:min-h-dvh lg:grid-cols-[222px_minmax(0,1fr)]">
        <header x-data="{ open: false }" x-on:keydown.escape="open = false" class="relative z-40 border-b border-line bg-white lg:sticky lg:top-0 lg:h-dvh lg:border-b-0 lg:border-r">
            <div class="flex min-h-15 items-center justify-between gap-3 px-4 lg:min-h-17 lg:px-4">
                <a href="{{ route('admin.home') }}" class="flex min-w-0 items-center gap-3" aria-label="{{ __('CCCL administration home') }}">
                    <span class="grid size-9 shrink-0 place-items-center rounded-[6px] bg-navy text-base font-bold text-white" aria-hidden="true">C</span>
                    <span class="min-w-0 leading-tight"><span class="block font-bold">CCCL USA</span><span class="block text-sm text-text-soft">{{ __('Administration') }}</span></span>
                </a>
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-expanded="false" aria-controls="menu" class="tap inline-flex min-h-12 items-center gap-2 rounded-control border border-field px-3 font-bold lg:hidden"><x-icon name="menu" /><span>{{ __('Menu') }}</span></button>
            </div>
            <nav id="menu" aria-label="{{ __('Menu') }}" x-bind:class="{ hidden: ! open }" class="hidden border-t border-line px-2 py-3 lg:flex lg:h-[calc(100dvh-4.25rem)] lg:flex-col lg:overflow-y-auto lg:border-0 lg:pt-3">
                <p class="px-3 pb-2 text-sm font-bold text-text-soft">{{ __('Workspace') }}</p>
                <ul class="grid gap-1">
                    @foreach ($links as [$route, $icon, $label])
                        @if ($loop->index === 3)<li class="px-3 pb-2 pt-6 text-sm font-bold text-text-soft">{{ __('Administration') }}</li>@endif
                        @php($here = request()->routeIs(str_replace(['.index', '.edit'], '.*', $route)))
                        <li><a href="{{ route($route) }}" @if ($here) aria-current="page" @endif @class(['flex min-h-10 items-center gap-3 rounded-[6px] px-3 text-sm font-bold', 'bg-teal-pale text-navy' => $here, 'text-text-soft hover:bg-page hover:text-navy' => ! $here])><x-icon :name="$icon" class="size-4" />{{ $label }}</a></li>
                    @endforeach
                </ul>
                <div class="mt-5 border-t border-line px-3 pt-4 lg:mt-auto">
                    <p class="text-sm font-bold">{{ auth()->user()->name }}</p>
                    <p class="text-sm text-text-soft">{{ auth()->user()->role->label() }}</p>
                    <form method="POST" action="{{ route('admin.logout') }}" class="mt-2">@csrf<button type="submit" class="flex min-h-12 w-full items-center gap-3 text-left text-sm font-bold text-text-soft hover:text-navy"><x-icon name="log-out" class="size-5" />{{ __('Log out') }}</button></form>
                </div>
            </nav>
        </header>

        <div class="min-w-0">
            <div class="flex min-h-14 items-center justify-between gap-4 border-b border-line bg-white px-4 sm:px-6 lg:px-6">
                <p class="min-w-0 truncate text-sm text-text-soft">{{ __('Workspace') }} <span class="mx-1">/</span> <span class="font-bold text-navy">{{ $title }}</span></p>
                <div class="flex items-center gap-4">
                    <form action="{{ route('admin.dancers.index') }}" method="GET" role="search" class="hidden sm:block"><label for="admin-global-search" class="sr-only">{{ __('Search dancers') }}</label><input id="admin-global-search" name="find" type="search" placeholder="{{ __('Search dancers...') }}" class="h-10 w-48 rounded-[6px] border border-line bg-page px-3 text-sm placeholder:text-text-soft lg:w-56"></form>
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-teal-pale text-sm font-bold text-teal-dark" aria-hidden="true">{{ $initials }}</span>
                    <span class="hidden max-w-32 truncate text-sm font-bold sm:block">{{ auth()->user()->name }}</span>
                </div>
            </div>
            <main id="main" class="mx-auto w-full max-w-[1320px] min-w-0 px-4 py-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] sm:px-6 lg:px-6">
                <h1 class="mb-1">{{ $title }}</h1>
                <x-messages />
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
