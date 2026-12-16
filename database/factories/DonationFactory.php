<?php

namespace Database\Factories;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'participant_id' => Participant::factory(),
            'campaign_id' => fn (array $attributes) => Participant::findOrFail($attributes['participant_id'])->campaign_id,
            'amount_cents' => fake()->randomElement([1000, 2000, 5000]),
            'status' => DonationStatus::Created,
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => DonationStatus::Completed, 'completed_at' => now()]);
    }
}
