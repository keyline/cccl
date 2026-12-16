<?php

namespace Database\Seeders;

use App\Models\Campaign;
use Illuminate\Database\Seeder;

/** The real Miami campaign. Safe to run on the live server, and safe to run again. */
class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        Campaign::firstOrCreate(['slug' => 'miami-dance'], [
            'title' => 'Dance for the children',
            'tagline' => 'Show up. Give back.',
            'story' => <<<'TEXT'
                Bring your best moves or back your favorite dancer at the 48th Miami Lebanese Festival! Join us for a live dance competition on Sunday, January 31, 2027, the final day of the festival at Our Lady of Lebanon Maronite Catholic Church in Miami.

                Ready to hit the dance floor? Register to get your personal fundraising link and rally your friends and family.

                Cheering from the sidelines? Pick a dancer below and donate through their page, even before the first beat drops.

                Every donation supports the Children’s Cancer Center of Lebanon through CCCL USA. Donations are powered by Blinders Vision Foundation.
                TEXT,
            'event_date' => '2027-01-31',

            // PLACEHOLDERS until the client confirms. The time and tickets are from the
            // church's 2026 poster, and the plan for the day is only an example.
            'event_time' => '12 pm to 10 pm',
            'ticket_text' => '$10 adults, $5 kids (12 and under)',
            'schedule' => <<<'TEXT'
                12:00 pm - Festival opens, with food and music
                3:00 pm - Dancers check in
                4:00 pm - Dance competition starts
                6:00 pm - Last votes
                6:30 pm - Winners on stage
                TEXT,
            'details_final' => false,

            // From the church website.
            'venue_name' => 'Our Lady of Lebanon Maronite Catholic Church',
            'venue_address' => '2055 Coral Way, Miami, FL 33145',
            'contact_phone' => '305-856-7449',
            'contact_email' => 'info@ololmiami.org',

            'preset_amounts_cents' => [1000, 2000, 5000, 10000, 50000, 100000],
            'min_amount_cents' => 100,
            'max_amount_cents' => 1_000_000,
            'votes_per_dollar' => 1,
            'voting_enabled' => true,
            // Both stay closed until launch.
            'registration_open' => false,
            'donations_open' => false,
        ]);
    }
}
