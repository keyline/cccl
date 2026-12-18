<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ActivityLog;
use App\Services\AdminLoginOtp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OtpController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) return redirect()->route('admin.login');

        return view('admin.auth.otp', [
            'secondsUntilResend' => max(0, $user->admin_otp_sent_at?->addSeconds(AdminLoginOtp::LIFETIME)->timestamp - now()->timestamp),
            'localCode' => app()->environment('local', 'testing')
                && config('admin.otp_database_preview')
                && $request->session()->get('admin_otp_local_fallback') !== false
                && $user->admin_otp_hash
                && $user->admin_otp_attempts < AdminLoginOtp::MAX_ATTEMPTS
                && $user->admin_otp_expires_at?->isFuture()
                    ? $user->admin_otp_code
                    : null,
        ]);
    }

    public function store(Request $request, AdminLoginOtp $otp): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $id = $request->session()->get('admin_pending_user');
        if (! is_int($id)) return redirect()->route('admin.login');

        $user = $otp->verify($id, $data['code']);
        if (! $user) {
            throw ValidationException::withMessages(['code' => __('Invalid or expired code. Request a new code if needed.')]);
        }

        $remember = (bool) $request->session()->pull('admin_pending_remember', false);
        $request->session()->forget(['admin_pending_user', 'admin_otp_local_fallback']);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('staff.login', $user, $user);

        return redirect()->intended(route('admin.home'));
    }

    public function resend(Request $request, AdminLoginOtp $otp): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $id = $request->session()->get('admin_pending_user');
            if (! is_int($id)) return null;
            $user = User::query()->whereKey($id)->lockForUpdate()->first();
            if (! $user || ! $user->is_active || ! $user->admin_otp_sent_at ||
                now()->lessThan($user->admin_otp_sent_at->addSeconds(AdminLoginOtp::LIFETIME))) return null;
            return $user;
        });

        if (! $user) {
            throw ValidationException::withMessages(['code' => __('Please wait before requesting another code.')]);
        }
        if (! $otp->issue($user)) {
            throw ValidationException::withMessages(['code' => __('Email verification is unavailable. Please try again later.')]);
        }
        $request->session()->put('admin_otp_local_fallback', $otp->usedLocalFallback);

        return redirect()->route('admin.otp')->with('good', $otp->usedLocalFallback
            ? __('Email delivery is unavailable. Use the new code shown below.')
            : __('A new code has been sent to your email.'));
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('admin_pending_user');
        return is_int($id) ? User::query()->whereKey($id)->where('is_active', true)->first() : null;
    }
}
