@props(['title'])
<x-layouts.base :title="$title" private class="admin-auth bg-page">
    <main class="mx-auto flex min-h-dvh w-full max-w-[420px] flex-col justify-center px-4 py-8">
        <div class="mb-6 flex flex-col items-center">
            <x-logo class="h-14" />
            <p class="mt-2 text-sm text-text-soft">{{ __('Administration') }}</p>
        </div>

        <div class="rounded-[8px] border border-line bg-white p-5 sm:p-6">
            <h1 class="mb-5">{{ $title }}</h1>
            <x-messages />
            {{ $slot }}
        </div>
        <p class="mt-5 text-center text-xs text-text-soft">{{ __('CCCL USA administration') }}</p>
    </main>
</x-layouts.base>
