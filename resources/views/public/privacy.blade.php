@php($campaign = App\Models\Campaign::current())
<x-layouts.public :title="__('How we use your information')" :campaign="$campaign">
    <div class="mx-auto grid max-w-2xl gap-4 px-4 py-10">
        <h1>{{ __('How we use your information') }}</h1>
        {{-- Says only what the site really does. The client must check it before launch. --}}
        <h2 class="mt-4">{{ __('What we show on the website') }}</h2>
        <p>{{ __('We show the dancer’s name or team name, number, photo and story. We show them only after we check the registration.') }}</p>
        <h2 class="mt-4">{{ __('What we keep private') }}</h2>
        <p>{{ __('We do not show your email, the captain’s name, or the name of a parent or guardian. Only the people who run this event can see them.') }}</p>
        <h2 class="mt-4">{{ __('How we use your email') }}</h2>
        <p>{{ __('We use it to write to you about your registration and your page.') }}</p>
        <h2 class="mt-4">{{ __('Change or remove your information') }}</h2>
        <p>{{ __('Call or email us. The phone number and email are at the bottom of this page.') }}</p>
    </div>
</x-layouts.public>
