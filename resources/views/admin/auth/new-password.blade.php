<x-layouts.auth :title="$isInvite ? __('Set your password') : __('Choose a new password')">
    @error('email')
        <x-message tone="bad" class="mb-6">{{ $message }}</x-message>
    @enderror
    @if ($email !== '')
        <p class="mb-5">{{ __('Your email:') }} <strong class="break-all">{{ $email }}</strong></p>
    @endif
    <form method="POST" action="{{ $isInvite ? route('admin.password.set.store') : route('admin.password.reset.store') }}" class="grid gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}" autocomplete="username">
        <x-field name="password" type="password" :label="__('New password')" :help="__('Use at least 12 letters or numbers. Three or four words together work well.')" autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" :label="__('Type it again')" autocomplete="new-password" />
        <x-button class="sm:w-full">{{ __('Save my password') }}</x-button>
        @unless ($isInvite)
            <a href="{{ route('admin.password.forgot') }}" class="link flex min-h-12 items-center justify-center">{{ __('Forgot your password?') }}</a>
        @endunless
    </form>
</x-layouts.auth>
