<?php

namespace App\Support;

use App\Models\Donation;

class VoteCalculator
{
    /** @return array{quantity: int, rule: string} */
    public function for(Donation $donation, ?int $perDollar = null): array
    {
        $perDollar ??= $donation->campaign->votes_per_dollar;

        return [
            'quantity' => intdiv($donation->amount_cents, 100) * $perDollar,
            'rule' => "{$perDollar} per $1",
        ];
    }
}
