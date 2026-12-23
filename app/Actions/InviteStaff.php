<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\SetPasswordLink;
use App\Support\FundraiserAlerts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Creates a staff login and emails a link so the person can set their own password. */
class InviteStaff
{
    /** @return array{User, string} the new user and their link */
    public function handle(string $name, string $email, UserRole $role, ?User $invitedBy = null): array
    {
        return DB::transaction(function () use ($name, $email, $role, $invitedBy) {
            $user = new User(['name' => $name, 'email' => Str::lower($email), 'password' => Str::password(40)]);
            $user->role = $role;
            $user->invited_by = $invitedBy?->id;
            $user->save();

            ActivityLog::record('staff.invited', $invitedBy, $user, ['name' => $name, 'role' => $role->value]);
            FundraiserAlerts::adminCreated($user);

            return [$user, $this->sendLink($user)];
        });
    }

    /** A new link. Any older link for this person stops working. */
    public function sendLink(User $user): string
    {
        $token = Password::broker('invites')->createToken($user);
        $user->notify((new SetPasswordLink($token))->afterCommit());

        return SetPasswordLink::url($user, $token);
    }
}
