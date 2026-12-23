<?php

namespace App\Listeners;

use App\Events\DonationConfirmed;
use App\Models\Vote;
use App\Support\VoteCalculator;
use Throwable;

class AwardVotes
{
    public function __construct(private VoteCalculator $calculator) {}

    public function handle(DonationConfirmed $event): void
    {
        try {
            $donation = $event->donation->loadMissing('campaign');

            $vote = Vote::where('donation_id', $donation->id)->first();
            if (! $vote && ! $donation->campaign->voting_enabled) {
                return;
            }

            if (! $vote) {
                $perDollar = $donation->campaign->votes_per_dollar;
                $vote = (new Vote)->forceFill([
                    'campaign_id' => $donation->campaign_id,
                    'participant_id' => $donation->participant_id,
                    'donation_id' => $donation->id,
                    'quantity' => 0,
                    'rule' => "{$perDollar} per $1",
                ]);
                $vote->save();
            }

            if ($vote->quantity > 0) {
                return;
            }

            $perDollar = (int) explode(' ', $vote->rule)[0];
            $calculated = $this->calculator->for($donation, $perDollar);
            $vote->quantity = $calculated['quantity'];
            $vote->save();
        } catch (Throwable $error) {
            report($error);
        }
    }
}
