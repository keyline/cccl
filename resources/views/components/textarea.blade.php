@props(['name', 'label', 'value' => null, 'help' => null, 'optional' => false, 'liveLabel' => null, 'rows' => 4])
@php
    $error = $errors->first($name);
    $describedBy = trim(($help ? "{$name}-help " : '').($error ? "{$name}-error" : ''));
@endphp
<div>
    <label for="{{ $name }}" class="mb-2 block font-bold">
        <span @if ($liveLabel) x-text="{{ $liveLabel }}" @endif>{{ $label }}</span>
        @if ($optional)
            <span class="font-normal text-text-soft">({{ __('optional') }})</span>
        @endif
    </label>
    @if ($help)
        <p id="{{ $name }}-help" class="mb-2 text-base text-text-soft">{{ $help }}</p>
    @endif
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        @required(! $optional)
        {{ $attributes->class([
            'block w-full rounded-control border-2 bg-white px-4 py-3 text-[1.125rem]',
            'border-bad' => $error,
            'border-field' => ! $error,
        ]) }}
    >{{ old($name, $value) }}</textarea>
    @if ($error)
        <x-field-error :id="$name" :message="$error" />
    @endif
</div>
