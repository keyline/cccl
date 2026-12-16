<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReviewDancer;
use App\Enums\ParticipantStatus as Status;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DancerReviewController extends Controller
{
    public function __construct(private readonly ReviewDancer $review) {}

    public function approve(Request $request, Participant $dancer): RedirectResponse
    {
        return $this->change($request, $dancer, Status::Approved, __(':name is now on the site.', ['name' => $dancer->display_name]));
    }

    public function decline(Request $request, Participant $dancer): RedirectResponse
    {
        $data = $request->validate(
            ['reason' => ['nullable', 'string', 'max:200']],
            ['reason.*' => __('The reason is too long. Please make it shorter.')],
        );

        return $this->change($request, $dancer, Status::Declined, __(':name was declined.', ['name' => $dancer->display_name]), $data['reason'] ?? null);
    }

    public function hide(Request $request, Participant $dancer): RedirectResponse
    {
        return $this->change($request, $dancer, Status::Hidden, __(':name is hidden now.', ['name' => $dancer->display_name]));
    }

    private function change(Request $request, Participant $dancer, Status $to, string $done, ?string $reason = null): RedirectResponse
    {
        $wasWaiting = $dancer->status === Status::Waiting;

        if (! $this->review->handle($dancer, $to, $request->user(), $reason)) {
            return redirect()->route('admin.dancers.show', $dancer)
                ->with('problem', __('Someone already changed this dancer. Here is how it looks now.'));
        }

        // While checking sign-ups, go straight to the next person who is waiting.
        $next = $wasWaiting ? Participant::where('status', Status::Waiting)->orderBy('number')->first() : null;

        if ($next) {
            return redirect()->route('admin.dancers.show', $next)->with('good', $done.' '.__('Here is the next one.'));
        }

        return redirect()->route('admin.dancers.show', $dancer)
            ->with('good', $wasWaiting ? $done.' '.__('Nobody else is waiting.') : $done);
    }
}
