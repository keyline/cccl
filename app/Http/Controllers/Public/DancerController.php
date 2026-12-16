<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DancerController extends Controller
{
    /** The address is /dancers/12-maya-haddad. Only the number is used to find the dancer. */
    public function show(string $address): View|RedirectResponse
    {
        $campaign = Campaign::current();

        /** @var Participant $dancer */
        $dancer = $campaign->participants()->live()->where('number', (int) $address)->firstOrFail();

        // An old or shortened link still works after a name change.
        if ($address !== $dancer->address()) {
            return redirect()->to($dancer->publicUrl());
        }

        return view('public.dancer', [
            'campaign' => $campaign,
            'dancer' => $dancer,
            'votes' => (int) $dancer->votes()->sum('quantity'),
            'raisedCents' => Donation::totalCents($dancer->donations()),
        ]);
    }
}
