<x-layouts.public :title="__('We got it!')" :campaign="$campaign" :footer="false">
    <section class="relative min-h-[calc(100dvh-9rem)] overflow-hidden bg-teal-pale px-4 py-8 lg:py-14">
        <div class="relative mx-auto max-w-[560px] rounded-card bg-white p-6 text-center shadow-card sm:p-10">
            <svg viewBox="0 0 80 80" aria-hidden="true" class="mx-auto size-24 text-good" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="40" cy="40" r="35" pathLength="1" class="draw" />
                <path d="M24 41l11 11 21-23" pathLength="1" class="draw" />
            </svg>
            <h1 class="mt-4">{{ __('We got it!') }}</h1>
            <p class="mt-2">{{ __('Thank you, :name.', ['name' => $dancer['display_name']]) }}</p>
            <p class="mt-6">{{ __('Your dancer number is') }}</p>
            <p class="mx-auto mt-2 grid size-28 place-items-center bg-yellow text-[3rem] font-bold">{{ $dancer['number'] }}</p>

            <h2 class="mt-8 text-left">{{ __('What happens next') }}</h2>
            <ol class="mt-4 grid gap-4 text-left">
                @foreach ([
                    ['bg-teal', __('We check your registration.')],
                    ['bg-lime', __('We email the link to your page to :email.', ['email' => $dancer['email']])],
                    ['bg-orange', __('You share the link with family and friends.')],
                ] as $i => [$color, $words])
                    <li class="flex items-center gap-4"><span class="{{ $color }} grid size-11 shrink-0 place-items-center font-bold">{{ $i + 1 }}</span><span class="min-w-0 break-words">{{ $words }}</span></li>
                @endforeach
            </ol>
            <div class="mt-8 grid gap-3">
                <x-button :href="route('landing')" class="sm:w-full">{{ __('Back to the first page') }}</x-button>
                <x-button kind="second" :href="route('sign-up')" class="sm:w-full">{{ __('Register another dancer') }}</x-button>
            </div>
        </div>
    </section>
</x-layouts.public>
