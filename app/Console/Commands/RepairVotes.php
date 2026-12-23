<?php

namespace App\Console\Commands;

use App\Enums\DonationStatus;
use App\Events\DonationConfirmed;
use App\Listeners\AwardVotes;
use App\Models\Vote;
use Illuminate\Console\Command;

class RepairVotes extends Command
{
    protected $signature = 'votes:repair';
    protected $description = 'Finish vote awards left at zero by a temporary failure';

    public function handle(AwardVotes $award): int
    {
        Vote::query()->where('quantity', 0)
            ->whereHas('donation', fn ($query) => $query
                ->where('status', DonationStatus::Completed)
                ->where('refunded_cents', 0))
            ->with('donation')
            ->chunkById(100, function ($votes) use ($award) {
                foreach ($votes as $vote) {
                    $award->handle(new DonationConfirmed($vote->donation));
                }
            });

        return self::SUCCESS;
    }
}
