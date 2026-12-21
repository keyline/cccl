<x-layouts.auth :title="__('Verify your login')">
    @if ($localCode)
        <div class="mb-5 rounded-[6px] border border-teal-dark/20 bg-teal-pale px-4 py-3">
            <p class="text-xs font-semibold text-teal-dark">{{ __('Your local verification code') }}</p>
            <p class="mt-1 text-2xl font-bold tracking-[0.3em] tabular-nums" aria-label="{{ __('Verification code: :code', ['code' => $localCode]) }}">{{ $localCode }}</p>
            <p class="mt-1 text-xs text-text-soft">{{ __('This code expires two minutes after it was created.') }}</p>
        </div>
    @else
        <p class="mb-5 text-sm text-text-soft">{{ __('Enter the six-digit code sent to your email. It expires in two minutes.') }}</p>
    @endif
    <form method="POST" action="{{ route('admin.otp.store') }}" class="grid gap-4">
        @csrf
        <x-field name="code" type="text" :label="__('Verification code')" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" class="text-center tracking-[0.4em] tabular-nums" required />
        <x-button class="sm:w-full">{{ __('Verify') }}</x-button>
    </form>
    <form method="POST" action="{{ route('admin.otp.resend') }}" class="mt-3">
        @csrf
        <x-button type="submit" kind="second" class="sm:w-full" id="resend-code" :disabled="$secondsUntilResend > 0">{{ __('Resend code') }} <span id="resend-countdown"></span></x-button>
    </form>
    <a href="{{ route('admin.login') }}" class="link mt-4 block text-center text-sm">{{ __('Start over') }}</a>
    <script nonce="{{ Vite::cspNonce() }}">
        const button = document.getElementById('resend-code');
        const countdown = document.getElementById('resend-countdown');
        let seconds = {{ $secondsUntilResend }};
        function tick() {
            button.disabled = seconds > 0;
            countdown.textContent = seconds > 0 ? ` (${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')})` : '';
            seconds = Math.max(0, seconds - 1);
        }
        tick();
        setInterval(tick, 1000);
    </script>
</x-layouts.auth>
