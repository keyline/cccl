<x-layouts.auth :title="__('Log in')">
    <form method="POST" action="{{ route('admin.login') }}" class="grid gap-4">
        @csrf
        <x-field name="email" type="email" :label="__('Email')" autocomplete="username" />
        <x-field name="password" type="password" :label="__('Password')" autocomplete="current-password" />
        <label class="flex min-h-10 items-center gap-2">
            <input type="checkbox" name="remember" value="1" class="size-4 accent-navy">
            {{ __('Keep me logged in on this device') }}
        </label>
        <x-button class="sm:w-full">{{ __('Log in') }}</x-button>
        <a href="{{ route('admin.password.forgot') }}" class="link flex min-h-10 items-center justify-center text-sm">{{ __('Forgot your password?') }}</a>
    </form>
</x-layouts.auth>
