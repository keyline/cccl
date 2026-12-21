<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        return view('public.landing', $this->details());
    }

    /** A second idea for this page. Only on a developer's computer, until one of the two is chosen. */
    public function lookTwo(): View
    {
        return view('public.look-2', $this->details());
    }

    /** A third, editorial design for local client review. */
    public function lookThree(): View
    {
        return view('public.look-3', $this->details());
    }

    /** @return array<string, mixed> */
    private function details(): array
    {
        $campaign = Campaign::current();

        return [
            'campaign' => $campaign,
            'dancers' => $campaign->participants()->live()->withSum('votes as votes_total', 'quantity')->orderBy('number')->get(),
            'raisedCents' => Donation::totalCents($campaign->donations()),
        ];
    }
}
