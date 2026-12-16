@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'help' => null,
    'optional' => false,
    'liveLabel' => null,  // Alpine expression, when the label depends on an earlier answer
    'dollars' => false,   // whole-dollar amount with a $ in front
])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);   // amounts[0] becomes amounts.0
    $id = str_replace('.', '-', $key);
    $error = $errors->first($key);
    $describedBy = trim(($help ? "{$id}-help " : '').($error ? "{$id}-error" : ''));
    $isPassword = $type === 'password';
@endphp
<div @if ($isPassword) x-data="{ show: false }" @endif>
    <label for="{{ $id }}" class="mb-2 block font-bold">
        <span @if ($liveLabel) x-text="{{ $liveLabel }}" @endif>{{ $label }}</span>
        @if ($optional)
            <span class="font-normal text-text-soft">({{ __('optional') }})</span>
        @endif
    </label>

    @if ($help)
        <p id="{{ $id }}-help" class="mb-2 text-base text-text-soft">{{ $help }}</p>
    @endif

    <div class="relative">
    @if ($dollars)
        <span aria-hidden="true" class="absolute inset-y-0 left-4 flex items-center font-bold">$</span>
    @endif
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($isPassword) x-bind:type="show ? 'text' : 'password'" @else value="{{ old($key, $value) }}" @endif
        @if ($dollars) inputmode="numeric" pattern="[0-9]*" autocomplete="off" @endif
        @if ($type === 'email') inputmode="email" autocapitalize="none" spellcheck="false" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        @required(! $optional)
        {{ $attributes->class([
            'block min-h-13 w-full rounded-control border-2 bg-white px-4 py-2 text-[1.125rem]',
            'pl-9' => $dollars,
            'border-bad' => $error,
            'border-field' => ! $error,
        ]) }}
    >
    </div>

    @if ($error)
        <x-field-error :id="$id" :message="$error" />
    @endif

    @if ($isPassword)
        <label x-cloak class="mt-1 flex min-h-12 w-fit items-center gap-3 text-base">
            <input type="checkbox" x-model="show" class="size-6 accent-navy">
            {{ __('Show password') }}
        </label>
    @endif
</div>
