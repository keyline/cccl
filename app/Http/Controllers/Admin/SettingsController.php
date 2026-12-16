<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsRequest;
use App\Models\ActivityLog;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /** Yes/no settings, with the message after [turning on, turning off]. */
    public const SWITCHES = [
        'donations_open' => ['People can donate now.', 'Donations are closed.'],
        'registration_open' => ['Dancers can sign up now.', 'Sign-up is closed.'],
        'voting_enabled' => ['Votes are on.', 'Votes are off. Donations still work.'],
        'details_final' => ['The event details are final.', 'The site now says the event details are not final.'],
    ];

    public function edit(): View
    {
        return view('admin.settings', ['campaign' => Campaign::current()]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $campaign = Campaign::current()->fill($request->settings());
        $changed = array_values(array_intersect_key(SettingsRequest::names(), $campaign->getDirty()));

        if ($changed) {
            $campaign->save();
            ActivityLog::record('settings.changed', $request->user(), $campaign, ['changed' => $changed]);
        }

        return redirect()->route('admin.settings.edit')->with('good', __('Saved.'));
    }

    public function switch(Request $request, string $switch, string $to): RedirectResponse
    {
        $campaign = Campaign::current();
        $on = $to === 'on';

        if ($campaign->{$switch} !== $on) {
            $campaign->update([$switch => $on]);
            ActivityLog::record("settings.{$switch}.{$to}", $request->user(), $campaign);
        }

        return redirect()->route('admin.settings.edit')->with('good', __(self::SWITCHES[$switch][$on ? 0 : 1]));
    }
}
