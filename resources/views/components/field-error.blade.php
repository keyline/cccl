@props(['id', 'message'])
<p id="{{ $id }}-error" class="mt-2 flex items-start gap-2 font-bold text-bad">
    <x-icon name="circle-alert" />
    <span>{{ $message }}</span>
</p>
