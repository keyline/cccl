@props(['title'])
<x-layouts.base :title="$title" private class="bg-page">
    <main class="mx-auto flex min-h-dvh w-full max-w-[480px] flex-col justify-center px-4 py-8">
        <x-logo class="mx-auto mb-8 h-20" />

        <div class="rounded-card bg-white p-6 shadow-card sm:p-8">
            <h1 class="mb-6">{{ $title }}</h1>
            <x-messages />
            {{ $slot }}
        </div>
    </main>
</x-layouts.base>
