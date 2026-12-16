@props(['name', 'label', 'options', 'value' => null, 'help' => null])
{{-- Two or three large buttons to choose from. Pass x-model to react to the choice. --}}
@php
    $error = $errors->first($name);
    $chosen = (string) old($name, $value);
@endphp
<fieldset @if ($error) aria-describedby="{{ $name }}-error" @endif>
    <legend class="mb-2 font-bold">{{ $label }}</legend>
    @if ($help)
        <p class="mb-2 text-base text-text-soft">{{ $help }}</p>
    @endif
    <div class="grid grid-cols-2 gap-3">
        @foreach ($options as $key => $word)
            <label class="tap flex min-h-15 cursor-pointer items-center gap-3 rounded-control border-2 border-field bg-white px-4 py-2 font-bold has-checked:border-teal-dark has-checked:bg-teal-pale has-focus-visible:outline-3 has-focus-visible:outline-offset-3 has-focus-visible:outline-navy">
                <input type="radio" name="{{ $name }}" value="{{ $key }}" @checked($chosen === (string) $key) required {{ $attributes->class('size-6 shrink-0 accent-teal-dark') }}>
                {{ $word }}
            </label>
        @endforeach
    </div>
    @if ($error)
        <x-field-error :id="$name" :message="$error" />
    @endif
</fieldset>
