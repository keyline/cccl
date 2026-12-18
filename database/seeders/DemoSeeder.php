<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Test logins and sample dancers for a developer's computer only. */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'dance-miami-2027';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('DemoSeeder creates logins with a known password. It must not run on a public server.');
        }

        if (User::where('email', 'alolika@keylines.in')->exists()) {
            return;
        }

        User::factory()->superAdmin()->create([
            'name' => 'Sam Super', 'email' => 'alolika@keylines.in', 'password' => self::PASSWORD,
        ]);
        User::factory()->create([
            'name' => 'Ana Admin', 'email' => 'admin@example.com', 'password' => self::PASSWORD,
        ]);

        $campaign = Campaign::where('slug', 'miami-dance')->firstOrFail();
        $campaign->update(['registration_open' => true]);

        Participant::factory()->for($campaign)->count(6)->create();
        Participant::factory()->for($campaign)->team()->count(2)->create();
        Participant::factory()->for($campaign)->minor()->create();
        Participant::factory()->for($campaign)->waiting()->count(3)->create();
    }
}
