@props(['name', 'label'])
@php($error = $errors->first($name))
<div>
    <label class="flex min-h-12 items-start gap-3 py-2">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name)) required @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif class="mt-0.5 size-6 shrink-0 accent-navy">
        <span>{{ $label }}</span>
    </label>
    @if ($error)
        <x-field-error :id="$name" :message="$error" />
    @endif
</div>
