<?php

namespace Database\Factories;

use App\Enums\ParticipantSource;
use App\Enums\ParticipantStatus;
use App\Enums\ParticipantType;
use App\Models\Campaign;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'number' => fn (array $attributes) => Campaign::findOrFail($attributes['campaign_id'])->takeNextNumber(),
            'type' => ParticipantType::Individual,
            'display_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'bio' => 'I love to dance and I want to help.',
            'consent_at' => now(),
            'status' => ParticipantStatus::Approved,
            'source' => ParticipantSource::Public,
        ];
    }

    public function waiting(): static
    {
        return $this->state(['status' => ParticipantStatus::Waiting]);
    }

    public function team(): static
    {
        return $this->state([
            'type' => ParticipantType::Team,
            'display_name' => fake()->city().' Dancers',
            'captain_name' => fake()->name(),
            'bio' => 'Team members: '.fake()->firstName().', '.fake()->firstName().', '.fake()->firstName(),
        ]);
    }

    public function minor(): static
    {
        return $this->state(['is_minor' => true, 'guardian_name' => fake()->name()]);
    }
}
