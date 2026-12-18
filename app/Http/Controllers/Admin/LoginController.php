<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminLoginOtp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_TRIES = 5;

    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request, AdminLoginOtp $otp): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.*' => __('Please type your email, like name@example.com'),
            'password.*' => __('Please type your password.'),
        ]);

        $key = 'login:'.Str::transliterate(Str::lower($data['email'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_TRIES)) {
            throw ValidationException::withMessages(['email' => __('Too many tries. Please wait one minute, then try again.')]);
        }

        $user = User::query()->where('email', $data['email'])->where('is_active', true)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            Log::warning('Admin login failed', [
                'account' => hash_hmac('sha256', Str::lower($data['email']), (string) config('app.key')),
                'source' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            ]);

            throw ValidationException::withMessages(['email' => __('That email or password is not right. Try again.')]);
        }

        RateLimiter::clear($key);
        if (! $otp->issue($user)) {
            throw ValidationException::withMessages(['email' => __('Email verification is unavailable. Please try again later.')]);
        }
        $request->session()->regenerate();
        $request->session()->put('admin_pending_user', $user->id);
        $request->session()->put('admin_pending_remember', $request->boolean('remember'));
        $request->session()->put('admin_otp_local_fallback', $otp->usedLocalFallback);

        return redirect()->route('admin.otp')->with('good', $otp->usedLocalFallback
            ? __('Email delivery is unavailable. Use the code shown below.')
            : __('A verification code has been sent to your email.'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('good', __('You are logged out.'));
    }
}
