<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\FundraiserAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * One screen for two jobs: a new admin sets a first password ("invites"),
 * or someone who forgot theirs chooses a new one ("users").
 */
class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('admin.auth.new-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
            'isInvite' => $this->broker($request) === 'invites',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isInvite = $this->broker($request) === 'invites';
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ], [
            'password.required' => __('Please choose a password.'),
            'password.confirmed' => __('The two passwords are not the same. Please type them again.'),
            'password.min' => __('Please use at least 12 letters or numbers.'),
            'email.*' => __('This link is not complete. Please open it from your email again.'),
        ]);

        $changed = null;

        $status = Password::broker($this->broker($request))->reset(
            [...$data, 'is_active' => true],
            function (User $user, #[\SensitiveParameter] string $password) use (&$changed) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $changed = $user;
            },
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['password' => $this->broker($request) === 'invites'
                ? __('This link is too old or was already used. Ask a super admin for a new one.')
                : __('This link is too old or was already used. Press “Forgot your password?” to get a new one.'),
            ]);
        }

        // Any other unused link for this person stops working too.
        Password::broker('invites')->deleteToken($changed);
        Password::broker('users')->deleteToken($changed);

        ActivityLog::record('staff.password_set', $changed, $changed);
        if ($isInvite) {
            FundraiserAlerts::adminActivated($changed);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('good', __('Your new password is saved. Log in to verify your email.'));
    }

    private function broker(Request $request): string
    {
        return $request->routeIs('admin.password.set*') ? 'invites' : 'users';
    }
}
