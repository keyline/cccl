<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Turns a staff login on or off. People are never deleted, so the activity log stays complete. */
class SwitchStaffAccess
{
    /** @return string|null words that explain why it was refused, or null when it worked */
    public function handle(User $person, bool $on, User $by): ?string
    {
        return DB::transaction(function () use ($person, $on, $by) {
            // Lock the super admins, so two of them cannot turn each other off at the same moment.
            $supers = User::superAdmins()->where('is_active', true)->lockForUpdate()->pluck('id');
            $person->refresh();

            if (! $supers->contains($by->id)) {
                return __('Your own login was turned off.');
            }

            if (! $on && $person->is($by)) {
                return __('You cannot turn off your own login. Ask another super admin.');
            }

            if (! $on && $supers->all() === [$person->id]) {
                return __('This is the only super admin. The site needs at least one.');
            }

            if ($person->is_active === $on) {
                return null;
            }

            $person->forceFill(['is_active' => $on, 'remember_token' => Str::random(60)])->save();

            if (! $on) {
                Password::broker('invites')->deleteToken($person);
                Password::broker('users')->deleteToken($person);
            }

            ActivityLog::record($on ? 'staff.on' : 'staff.off', $by, $person, ['name' => $person->name]);

            return null;
        });
    }
}
