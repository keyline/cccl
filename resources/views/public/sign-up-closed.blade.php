<x-layouts.public :title="__('Registration')" :campaign="$campaign">
    <section class="bg-teal-pale px-4 py-16">
        <div class="mx-auto max-w-[560px] rounded-card bg-white p-6 text-center shadow-card sm:p-10">
            <h1>{{ __('Registration is not open right now') }}</h1>
            <p class="mt-4">{{ __('Please come back later, or contact us. The phone number and email are at the bottom of this page.') }}</p>
            <p class="mt-8"><x-button :href="route('landing')">{{ __('Back to the first page') }}</x-button></p>
        </div>
    </section>
</x-layouts.public>
