<?php

namespace App\Listeners;

use App\Events\DonationConfirmed;
use App\Models\Vote;
use App\Support\VoteCalculator;

class AwardVotes
{
    public function __construct(private VoteCalculator $calculator) {}

    public function handle(DonationConfirmed $event): void
    {
        $donation = $event->donation->loadMissing('campaign');

        if (! $donation->campaign->voting_enabled || Vote::where('donation_id', $donation->id)->exists()) {
            return;
        }

        $vote = $this->calculator->for($donation);

        (new Vote)->forceFill([
            'campaign_id' => $donation->campaign_id,
            'participant_id' => $donation->participant_id,
            'donation_id' => $donation->id,
            ...$vote,
        ])->save();
    }
}
