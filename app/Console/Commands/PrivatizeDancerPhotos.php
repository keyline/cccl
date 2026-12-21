<?php

namespace App\Console\Commands;

use App\Models\Participant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrivatizeDancerPhotos extends Command
{
    protected $signature = 'dancers:privatize-photos';

    protected $description = 'Move existing dancer photos from public storage into private storage';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('dancer_photos');
        $moved = 0;

        Participant::query()->whereNotNull('photo_path')->select(['id', 'photo_path'])->chunkById(100, function ($dancers) use ($public, $private, &$moved) {
            foreach ($dancers as $dancer) {
                if (! preg_match('~^dancers/[a-z0-9]{40}$~', $dancer->photo_path)) {
                    $this->warn("Skipped unexpected photo path on dancer {$dancer->id}.");
                    continue;
                }
                foreach (['small', 'large'] as $size) {
                    $path = "{$dancer->photo_path}-{$size}.webp";
                    if (! $public->exists($path)) continue;
                    if (! $private->exists($path)) {
                        $private->put($path, $public->get($path));
                    }
                    if ($private->size($path) !== $public->size($path)) {
                        throw new \RuntimeException("Private copy failed verification for dancer {$dancer->id}.");
                    }
                    $public->delete($path);
                    $moved++;
                }
            }
        });

        $this->info("Moved {$moved} public photo files to private storage.");
        return self::SUCCESS;
    }
}
