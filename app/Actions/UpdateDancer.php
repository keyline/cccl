<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\Participant;
use App\Models\User;
use App\Support\DancerPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class UpdateDancer
{
    /** @param array<string, mixed> $data */
    public function handle(Participant $dancer, array $data, ?UploadedFile $photo, User $by): void
    {
        $old = $dancer->photo_path;
        $new = $photo ? DancerPhoto::store($photo) : null;

        try {
            DB::transaction(function () use ($dancer, $data, $new, $by) {
                $dancer->fill($data);
                if ($new) {
                    $dancer->photo_path = $new;
                }

                if ($dancer->isDirty()) {
                    $dancer->save();
                    ActivityLog::record('dancer.edited', $by, $dancer, ['name' => $dancer->display_name, 'number' => $dancer->number]);
                }
            });
        } catch (Throwable $e) {
            DancerPhoto::delete($new);

            throw $e;
        }

        if ($new) {
            DancerPhoto::delete($old);
        }
    }
}
