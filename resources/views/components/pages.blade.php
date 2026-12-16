@if ($paginator->hasPages())
    <nav aria-label="{{ __('Pages') }}" class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="w-32"></span>
        @else
            <x-button kind="second" class="w-32! px-3!" :href="$paginator->previousPageUrl()"><x-icon name="chevron-left" />{{ __('Back') }}</x-button>
        @endif
        <p>{{ __('Page :page of :last', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</p>
        @if ($paginator->hasMorePages())
            <x-button kind="second" class="w-32! px-3!" :href="$paginator->nextPageUrl()">{{ __('Next') }}<x-icon name="chevron-right" /></x-button>
        @else
            <span class="w-32"></span>
        @endif
    </nav>
@endif
