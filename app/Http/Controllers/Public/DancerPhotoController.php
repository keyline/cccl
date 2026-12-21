<?php

namespace App\Http\Controllers\Public;

use App\Enums\ParticipantStatus;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DancerPhotoController extends Controller
{
    public function __invoke(Request $request, Participant $dancer, string $size): BinaryFileResponse
    {
        abort_unless(in_array($size, ['small', 'large'], true), 404);
        $staff = $request->user()?->is_active === true;
        abort_unless($staff || $dancer->status === ParticipantStatus::Approved, 404);
        abort_unless($dancer->photo_path, 404);

        $disk = Storage::disk('dancer_photos');
        $path = "{$dancer->photo_path}-{$size}.webp";
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
