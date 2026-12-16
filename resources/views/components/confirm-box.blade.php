@props([
    'action',
    'method' => 'POST',
    'question',
    'detail' => null,
    'yes',
    'open',             // words on the button that opens the box
    'kind' => 'danger',
])
{{-- "Are you sure?" Only for decline, hide, turn off and closing donations. --}}
<div x-data>
    <x-button type="button" :kind="$kind" {{ $attributes }} x-on:click="$refs.box.showModal()">{{ $open }}</x-button>

    <dialog x-ref="box" aria-label="{{ $question }}" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-sheet bg-white p-6 text-navy">
        <h2>{{ $question }}</h2>
        @if ($detail)
            <p class="mt-2 text-text-soft">{{ $detail }}</p>
        @endif

        <form method="POST" action="{{ $action }}" class="mt-6 grid gap-3">
            @csrf
            @method($method)
            {{ $slot }}
            <x-button :kind="$kind" class="sm:w-full">{{ $yes }}</x-button>
            <x-button type="button" kind="second" autofocus class="sm:w-full" x-on:click="$refs.box.close()">{{ __('No, go back') }}</x-button>
        </form>
    </dialog>
</div>
