<?php

namespace App\Console\Commands;

use App\Actions\InviteStaff;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Makes the first super admin on a new server. */
#[Signature('staff:invite-super-admin {name} {email}')]
#[Description('Create a super admin and send them a link to set their password')]
class InviteSuperAdmin extends Command
{
    public function handle(InviteStaff $invite): int
    {
        $email = Str::lower($this->argument('email'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That email does not look right.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Someone already has a login with that email.');

            return self::FAILURE;
        }

        [, $url] = $invite->handle($this->argument('name'), $email, UserRole::SuperAdmin);

        $this->info('Done. We are emailing this link, which works for 7 days:');
        $this->line($url);

        return self::SUCCESS;
    }
}
