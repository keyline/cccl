<?php

namespace App\Http\Controllers\Admin;

use App\Actions\InviteStaff;
use App\Actions\SwitchStaffAccess;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff.index', ['staff' => User::orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.staff.create');
    }

    public function store(Request $request, InviteStaff $invite): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ], [
            'name.required' => __('Please type the name.'),
            'name.*' => __('This is too long. Please make it shorter.'),
            'email.unique' => __('Someone already has a login with this email.'),
            'email.*' => __('Please type an email, like name@example.com'),
        ]);

        $invite->handle($data['name'], $data['email'], UserRole::Admin, $request->user());

        return redirect()->route('admin.staff.index')
            ->with('good', __('We are sending :name an email with a link to set a password.', ['name' => $data['name']]));
    }

    public function sendLink(Request $request, User $person, InviteStaff $invite): RedirectResponse
    {
        if (! $person->is_active || ! $person->hasNotStarted()) {
            return back()->with('problem', __('This person does not need a new link.'));
        }

        $invite->sendLink($person);
        ActivityLog::record('staff.link_sent', $request->user(), $person, ['name' => $person->name]);

        return back()->with('good', __('We are sending :name a new link. The old link does not work now.', ['name' => $person->name]));
    }

    public function turnOff(Request $request, User $person, SwitchStaffAccess $access): RedirectResponse
    {
        $problem = $access->handle($person, false, $request->user());

        return $problem
            ? back()->with('problem', $problem)
            : back()->with('good', __(':name cannot log in now.', ['name' => $person->name]));
    }

    public function turnOn(Request $request, User $person, SwitchStaffAccess $access): RedirectResponse
    {
        $problem = $access->handle($person, true, $request->user());

        return $problem
            ? back()->with('problem', $problem)
            : back()->with('good', __(':name can log in again.', ['name' => $person->name]));
    }
}
