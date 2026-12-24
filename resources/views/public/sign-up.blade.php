@php
    use App\Enums\ParticipantType;
    $step = match (true) {
        $errors->hasAny(['type']) => 1,
        $errors->hasAny(['display_name', 'captain_name', 'email', 'bio']) => 2,
        $errors->any() => 3,
        default => 1,
    };
    $type = old('type', '');
    $minor = old('is_minor', '');
@endphp
<x-layouts.public :title="__('Register to dance')" :campaign="$campaign" :back="route('landing')" :tabs="false" :footer="false" :description="__('Sign up to dance alone or with a team, and get your own fundraising page.')">
    <div class="min-h-[calc(100dvh-4rem)] bg-teal-pale px-4 py-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] lg:py-12">
        <form method="POST" action="{{ route('sign-up.store') }}" enctype="multipart/form-data" x-data="signUp(@js($step), @js($type), @js($minor))" x-bind:novalidate="true" x-on:submit="send($event)" x-on:input="refreshError($event)" x-on:change="refreshError($event)" class="sign-up-form mx-auto max-w-[560px]">
            @csrf

            <div x-ref="top" tabindex="-1" class="scroll-mt-24 outline-none!">
                <h1>{{ __('Register to dance') }}</h1>
                <div x-cloak class="mt-4">
                    <p role="status" class="font-bold">{{ __('Step') }} <span x-text="step"></span> {{ __('of 3') }}</p>
                    <div aria-hidden="true" class="mt-2 grid grid-cols-3 gap-2">
                        @foreach (['bg-teal', 'bg-yellow', 'bg-lime'] as $i => $color)
                            <span class="h-3 overflow-hidden bg-white"><span class="{{ $color }} block h-full origin-left transition-transform duration-300" x-bind:class="step >= {{ $i + 1 }} ? 'scale-x-100' : 'scale-x-0'"></span></span>
                        @endforeach
                    </div>
                </div>
            </div>

            @if ($errors->any())
                <x-message tone="bad" class="mt-6">{{ __('Not sent yet. Please fix the part marked in red.') }}</x-message>
            @endif

            <div class="mt-6 rounded-card bg-white p-5 shadow-card sm:p-8">
                {{-- Step 1 --}}
                <fieldset x-ref="step1" x-show="step === 1" class="step-in">
                    <legend class="mb-4 text-[1.5rem] leading-tight font-bold">{{ __('Who is dancing?') }}</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            [ParticipantType::Individual->value, 'user', 'bg-teal', __('Just me'), __('I will dance alone.')],
                            [ParticipantType::Team->value, 'users', 'bg-yellow', __('A team'), __('I am the captain. I will register my team.')],
                        ] as [$value, $icon, $color, $word, $help])
                            <label class="tap flex cursor-pointer items-center gap-4 rounded-card border-2 border-field p-4 has-checked:border-teal-dark has-checked:bg-teal-pale has-focus-visible:outline-3 has-focus-visible:outline-offset-3 has-focus-visible:outline-navy sm:flex-col sm:py-8 sm:text-center">
                                <span class="{{ $color }} grid size-16 shrink-0 place-items-center"><x-icon :name="$icon" class="size-9!" /></span>
                                <span class="flex-1"><strong class="block text-[1.25rem]">{{ $word }}</strong><span class="text-text-soft">{{ $help }}</span></span>
                                <input type="radio" name="type" value="{{ $value }}" x-model="type" @checked($type === $value) required class="size-7 shrink-0 accent-teal-dark">
                            </label>
                        @endforeach
                    </div>
                    @error('type')
                        <x-field-error id="type" :message="$message" />
                    @enderror
                </fieldset>

                {{-- Step 2 --}}
                <fieldset x-ref="step2" x-show="step === 2" class="step-in grid gap-6">
                    <legend class="mb-4 text-[1.5rem] leading-tight font-bold" x-text="type === 'team' ? @js(__('About your team')) : @js(__('About you'))">{{ __('About you or your team') }}</legend>
                    <x-field name="display_name" :label="__('Your name, or the team name')" live-label="type === 'team' ? '{{ __('Team name') }}' : '{{ __('Your name') }}'" :help="__('This name will be on the website.')" maxlength="60" autocomplete="off" />
                    <div x-show="type === 'team'">
                        <x-field name="captain_name" :label="__('Captain’s name')" :help="__('This is you. We will contact you about the team.')" maxlength="60" autocomplete="name" x-bind:disabled="type !== 'team'" />
                    </div>
                    <x-field name="email" type="email" :label="__('Email')" :help="__('We will send the link to your page here. It will not be on the website.')" autocomplete="email" />
                    <x-textarea name="bio" :label="__('About you, or the names of the team members')" live-label="type === 'team' ? '{{ __('Names of the team members') }}' : '{{ __('A few words about you') }}'" :help="__('This will be on the website. Use 300 letters or fewer.')" maxlength="300" optional />
                </fieldset>

                {{-- Step 3 --}}
                <fieldset x-ref="step3" x-show="step === 3" class="step-in grid gap-6">
                    <legend class="mb-4 text-[1.5rem] leading-tight font-bold">{{ __('Photo and permission') }}</legend>
                    <x-photo-field :label="__('Photo')" :help="__('Choose one clear, happy photo. You can move and zoom it. It will be on the website.')" />
                    <x-choices name="is_minor" :label="__('Is any dancer under 18?')" x-model="minor" :options="['0' => __('No'), '1' => __('Yes')]" />
                    <div x-show="minor === '1'">
                        <x-field name="guardian_name" :label="__('Name of the parent or guardian')" :help="__('It will not be on the website.')" maxlength="60" autocomplete="off" x-bind:disabled="minor !== '1'" />
                    </div>
                    <div>
                        <x-check name="consent" :label="__('Yes, you may show this name, photo and story on the website. If a dancer is under 18, I am the parent or guardian, or the parent or guardian agrees.')" />
                        <a href="{{ route('privacy') }}" target="_blank" class="link inline-flex min-h-12 items-center">{{ __('How we use your information') }}</a>
                    </div>
                </fieldset>

                <div aria-hidden="true" class="absolute -left-[9999px]">
                    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <div class="mt-8 grid gap-3">
                    <x-button type="button" x-cloak x-show="step < 3" x-on:click="next()" class="sm:w-full">{{ __('Next') }}<x-icon name="chevron-right" /></x-button>
                    <x-button kind="join" x-show="step === 3" class="sm:w-full" :wait="__('Sending… please wait')">{{ __('Send my registration') }}</x-button>
                    <x-button type="button" kind="second" x-cloak x-show="step > 1" x-on:click="go(step - 1)" class="sm:w-full">{{ __('Back one step') }}</x-button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.public>
