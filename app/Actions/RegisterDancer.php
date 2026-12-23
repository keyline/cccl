<?php

namespace App\Actions;

use App\Enums\ParticipantSource;
use App\Enums\ParticipantStatus;
use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\DancerIsLive;
use App\Notifications\DancerSignedUp;
use App\Notifications\DancerToCheck;
use App\Support\DancerPhoto;
use App\Support\FundraiserAlerts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Adds a dancer. Staff entries go live at once; public sign-ups wait for approval. */
class RegisterDancer
{
    /** @param array<string, mixed> $data */
    public function handle(Campaign $campaign, array $data, ?UploadedFile $photo = null, ?User $addedBy = null): Participant
    {
        $path = $photo ? DancerPhoto::store($photo) : null;

        try {
            return DB::transaction(function () use ($campaign, $data, $path, $addedBy) {
                $dancer = new Participant($data);
                $dancer->campaign()->associate($campaign);
                $dancer->number = $campaign->takeNextNumber();
                $dancer->photo_path = $path;
                $dancer->consent_at = now();
                $dancer->source = $addedBy ? ParticipantSource::Admin : ParticipantSource::Public;

                if ($addedBy) {
                    $dancer->status = ParticipantStatus::Approved;
                    $dancer->reviewer()->associate($addedBy);
                    $dancer->reviewed_at = now();
                }

                $dancer->save();
                ActivityLog::record('dancer.added', $addedBy, $dancer, ['name' => $dancer->display_name, 'number' => $dancer->number]);
                FundraiserAlerts::dancerRegistered($dancer);

                // Emails wait in the queue until everything is saved.
                $dancer->notify(($addedBy ? new DancerIsLive : new DancerSignedUp)->afterCommit());
                Notification::send(
                    User::where('is_active', true)->whereNotNull('last_login_at')->when($addedBy, fn ($query) => $query->whereKeyNot($addedBy->id))->get(),
                    (new DancerToCheck($dancer))->afterCommit(),
                );

                return $dancer;
            });
        } catch (Throwable $e) {
            DancerPhoto::delete($path);

            throw $e;
        }
    }
}
