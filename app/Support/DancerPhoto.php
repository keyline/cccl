<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Saves a dancer photo as two square WebP files. Drawing the picture again
 * removes hidden data, such as where it was taken, and anything harmful.
 */
class DancerPhoto
{
    public const SIZES = ['large' => 1000, 'small' => 400];

    /** @return string the path to keep in participants.photo_path */
    public static function store(UploadedFile $file): string
    {
        // A 10 MB photo can need far more memory than usual while it is open.
        ini_set('memory_limit', '512M');

        try {
            $image = ImageManager::usingDriver(Driver::class)->decodePath($file->getRealPath())->orient();

            // Cut a square. On tall photos keep more of the top, where the face usually is.
            $side = min($image->width(), $image->height());
            $image->crop($side, $side, intdiv($image->width() - $side, 2), (int) (($image->height() - $side) * 0.2));

            $path = 'dancers/'.Str::lower(Str::random(40));
            $files = [];
            foreach (self::SIZES as $size => $pixels) {
                $files["{$path}-{$size}.webp"] = (string) $image->scaleDown($pixels)->encode(new WebpEncoder(quality: 80, strip: true));
            }
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages(['photo' => __('We could not open that photo. Please choose a different one.')]);
        }

        foreach ($files as $name => $contents) {
            Storage::disk('public')->put($name, $contents);
        }

        return $path;
    }

    public static function url(string $path, string $size): string
    {
        return Storage::disk('public')->url("{$path}-{$size}.webp");
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete(array_map(fn ($size) => "{$path}-{$size}.webp", array_keys(self::SIZES)));
        }
    }
}
