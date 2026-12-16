@props(['url', 'text'])
@php($message = rawurlencode("{$text} {$url}"))
<div x-data="shareLink(@js($url))">
    <div class="grid grid-cols-2 gap-3">
        <x-button kind="second" class="px-3! sm:w-full" href="sms:?&body={{ $message }}"><x-icon name="message-circle" />{{ __('Text') }}</x-button>
        <x-button kind="second" class="px-3! sm:w-full" href="https://wa.me/?text={{ $message }}" target="_blank" rel="noopener">{{ __('WhatsApp') }}</x-button>
        <x-button kind="second" class="px-3! sm:w-full" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($url) }}" target="_blank" rel="noopener">{{ __('Facebook') }}</x-button>
        <x-button kind="second" class="px-3! sm:w-full" type="button" x-on:click="copy()"><x-icon name="copy" /><span x-text="copied ? @js(__('Copied')) : @js(__('Copy link'))">{{ __('Copy link') }}</span></x-button>
    </div>
    <label class="mt-3 block text-base text-text-soft">{{ __('Your link') }}
        <input x-ref="link" type="text" readonly value="{{ $url }}" class="mt-1 block min-h-12 w-full rounded-control border-2 border-line bg-page px-4 text-navy">
    </label>
    <p role="status" class="sr-only" x-text="copied ? @js(__('Link copied')) : ''"></p>
</div>
