<x-layouts.auth :title="__('Forgot your password?')">
    <p class="mb-5">{{ __('Type your email. We will send you a link to choose a new password.') }}</p>
    <form method="POST" action="{{ route('admin.password.forgot') }}" class="grid gap-5">
        @csrf
        <x-field name="email" type="email" :label="__('Email')" autocomplete="username" />
        <x-button class="sm:w-full">{{ __('Send me the link') }}</x-button>
        <a href="{{ route('admin.login') }}" class="link flex min-h-12 items-center justify-center">{{ __('Back to log in') }}</a>
    </form>
</x-layouts.auth>
