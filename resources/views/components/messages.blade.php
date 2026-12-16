{{-- One place for the messages that controllers send with ->with('good', …) or ->with('problem', …). --}}
@if (session('good'))
    <x-message tone="good" class="mb-6">{{ session('good') }}</x-message>
@endif
@if (session('problem'))
    <x-message tone="bad" class="mb-6">{{ session('problem') }}</x-message>
@endif
