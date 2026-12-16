<?php

namespace Database\Factories;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'title' => 'Test campaign',
            'tagline' => 'Show up. Give back.',
            'event_date' => now()->addMonth()->toDateString(),
            'preset_amounts_cents' => [1000, 2000, 5000, 10000, 50000, 100000],
            'registration_open' => true,
            'donations_open' => true,
        ];
    }
}
