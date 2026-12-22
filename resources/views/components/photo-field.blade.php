@props(['name' => 'photo', 'label', 'current' => null, 'help' => null, 'optional' => false])
@php($error = $errors->first($name) ?: (session('photo_lost') ? __('Please choose the photo again.') : null))
{{-- The person crops the photo to a square, and it is made smaller on the phone before it is sent (resources/js/photo-field.js). --}}
<div x-data="photoField(@js($current), @js(__('We could not open that photo. Please choose a JPG or PNG photo.')))">
    <p id="{{ $name }}-label" class="mb-2 font-bold">
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-text-soft">({{ __('optional') }})</span>
        @endif
    </p>
    @if ($help)
        <p class="mb-2 text-base text-text-soft">{{ $help }}</p>
    @endif

    <img x-cloak x-show="preview" x-bind:src="preview" alt="{{ __('The photo you chose') }}" style="display: none" class="mb-3 aspect-square w-48 rounded-card object-cover">

    <label class="tap relative inline-flex min-h-13 w-full cursor-pointer items-center justify-center gap-2 rounded-control border-2 border-navy bg-white px-6 py-2 font-bold has-focus-visible:outline-3 has-focus-visible:outline-offset-3 has-focus-visible:outline-navy sm:w-auto">
        <x-icon name="camera" />
        <span x-text="busy ? @js(__('Getting your photo ready…')) : (preview ? @js(__('Change photo')) : @js(__('Choose a photo')))">{{ __('Choose a photo') }}</span>
        <input x-ref="input" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" aria-labelledby="{{ $name }}-label" x-on:change="pick($event.target)" @required(! $optional && ! $current) class="absolute inset-0 cursor-pointer opacity-0">
    </label>
    <x-button x-cloak x-show="picked && ! busy" type="button" kind="second" class="mt-3 sm:mt-0 sm:ml-3" style="display: none" x-on:click="adjust()">{{ __('Move or zoom') }}</x-button>

    <dialog x-ref="crop" aria-labelledby="{{ $name }}-crop-title" x-on:keydown.enter="$event.target.type === 'range' && $event.preventDefault()" class="m-auto max-h-[calc(100dvh-1rem)] w-[calc(100%-1rem)] max-w-md overflow-y-auto rounded-sheet bg-white p-4 text-navy sm:p-6">
        <h2 id="{{ $name }}-crop-title">{{ __('Move your photo') }}</h2>
        <p class="mt-1 text-text-soft">{{ __('Drag the photo to move it. People will see what is inside this square.') }}</p>

        <div class="relative mx-auto mt-4 w-full max-w-[48dvh] min-w-56">
            <canvas x-ref="view" tabindex="0" role="img" aria-label="{{ __('Your photo. Use the arrow keys to move it, and plus and minus to zoom.') }}"
                x-on:pointerdown="fingerDown($event)" x-on:pointermove="fingerMove($event)" x-on:pointerup="fingerUp($event)" x-on:pointercancel="fingerUp($event)" x-on:keydown="key($event)"
                class="block aspect-square w-full cursor-move touch-none rounded-card bg-page select-none"></canvas>
            {{-- Thin lines that help to center the face. --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3 overflow-hidden rounded-card border-2 border-navy">
                @for ($i = 0; $i < 9; $i++)
                    <span class="border-[0.5px] border-white/50"></span>
                @endfor
            </div>
        </div>

        <div x-show="mostZoom > 1" class="mt-4 flex items-center gap-3">
            <button type="button" aria-label="{{ __('Smaller') }}" x-on:click="setZoom(zoom - 0.25)" x-bind:disabled="zoom <= 1" class="tap grid size-12 shrink-0 place-items-center rounded-control border-2 border-navy disabled:border-line disabled:text-text-soft"><x-icon name="minus" /></button>
            <input type="range" min="1" x-bind:max="mostZoom" step="0.01" x-bind:value="zoom" x-on:input="setZoom($event.target.value)" aria-label="{{ __('Zoom') }}" class="h-12 w-full min-w-0 accent-teal-dark">
            <button type="button" aria-label="{{ __('Bigger') }}" x-on:click="setZoom(zoom + 0.25)" x-bind:disabled="zoom >= mostZoom" class="tap grid size-12 shrink-0 place-items-center rounded-control border-2 border-navy disabled:border-line disabled:text-text-soft"><x-icon name="plus" /></button>
        </div>

        <div class="mt-4 grid gap-3">
            <x-button type="button" class="sm:w-full" x-on:click="use()">{{ __('Use this photo') }}</x-button>
            <x-button type="button" kind="second" class="sm:w-full" x-on:click="$refs.crop.close()">{{ __('Cancel') }}</x-button>
        </div>
    </dialog>

    <p x-cloak x-show="problem" x-text="problem" role="alert" class="mt-2 font-bold text-bad"></p>
    @if ($error)
        <div x-show="! problem && ! picked"><x-field-error :id="$name" :message="$error" /></div>
    @endif
</div>
