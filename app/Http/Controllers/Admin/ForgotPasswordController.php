<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'string', 'email']],
            ['email.*' => __('Please type your email, like name@example.com')],
        );

        Password::broker('users')->sendResetLink([...$data, 'is_active' => true]);

        // The same answer every time, so nobody can find out who has a login.
        return back()->with('good', __('If that email has a login, we sent a link to it. Please check your email.'));
    }
}
