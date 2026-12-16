<?php

namespace App\Http\Controllers\Public;

use App\Actions\RegisterDancer;
use App\Http\Controllers\Controller;
use App\Http\Requests\SignUpRequest;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SignUpController extends Controller
{
    public function create(): View
    {
        $campaign = Campaign::current();

        return view($campaign->registration_open ? 'public.sign-up' : 'public.sign-up-closed', ['campaign' => $campaign]);
    }

    public function store(SignUpRequest $request, RegisterDancer $register): RedirectResponse
    {
        $campaign = Campaign::current();

        if (! $campaign->registration_open) {
            return redirect()->route('sign-up');
        }

        if ($request->looksLikeSpam()) {
            return redirect()->route('landing');
        }

        $dancer = $register->handle($campaign, $request->dancer(), $request->file('photo'));

        // Kept in the visitor's session, so nobody can look up other people's sign-ups.
        $request->session()->put('signed_up', $dancer->only(['number', 'display_name', 'email']));

        return redirect()->route('sign-up.done');
    }

    public function done(Request $request): View|RedirectResponse
    {
        $dancer = $request->session()->get('signed_up');

        return $dancer
            ? view('public.sign-up-done', ['dancer' => $dancer, 'campaign' => Campaign::current()])
            : redirect()->route('sign-up');
    }
}
