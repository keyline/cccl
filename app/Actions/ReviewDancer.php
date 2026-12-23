<?php

namespace App\Actions;

use App\Enums\ParticipantStatus as Status;
use App\Models\ActivityLog;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\DancerDeclined;
use App\Notifications\DancerIsLive;
use App\Support\FundraiserAlerts;
use Illuminate\Support\Facades\DB;

/** Approve, decline, hide or show again. The only place a dancer's status changes. */
class ReviewDancer
{
    /**
     * Returns false when nothing changed, for example because another admin was faster.
     */
    public function handle(Participant $dancer, Status $to, User $by, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($dancer, $to, $by, $reason) {
            $from = Participant::lockForUpdate()->findOrFail($dancer->id)->status;

            $allowed = match ($to) {
                Status::Approved => [Status::Waiting, Status::Declined, Status::Hidden],
                Status::Declined => [Status::Waiting],
                Status::Hidden => [Status::Approved],
                Status::Waiting => [],
            };

            $dancer->refresh();

            if (! in_array($from, $allowed, true)) {
                return false;
            }

            $dancer->status = $to;
            $dancer->decline_reason = $to === Status::Declined ? $reason : null;
            $dancer->reviewer()->associate($by);
            $dancer->reviewed_at = now();
            $dancer->save();

            $action = $to === Status::Approved && $from === Status::Hidden ? 'shown' : $to->value;
            ActivityLog::record("dancer.{$action}", $by, $dancer, ['name' => $dancer->display_name, 'number' => $dancer->number]);

            // A dancer who was hidden for a while already has the link.
            if ($action === 'approved') {
                $dancer->notify((new DancerIsLive)->afterCommit());
                FundraiserAlerts::dancerApproved($dancer);
            } elseif ($action === 'declined') {
                $dancer->notify((new DancerDeclined)->afterCommit());
            }

            return true;
        });
    }
}
