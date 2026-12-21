<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Participant;
use App\Models\Vote;
use Database\Seeders\CampaignSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_address_opens_the_campaign(): void
    {
        $this->seed(CampaignSeeder::class);

        $this->get('/')->assertRedirect('/miami-dance');
        $this->get('/miami-dance')->assertOk()->assertSee('Sunday, January 31, 2027');
    }

    public function test_seeding_twice_changes_nothing(): void
    {
        $this->seed([CampaignSeeder::class, DemoSeeder::class]);
        $counts = [Campaign::count(), Participant::count()];
        $this->seed([CampaignSeeder::class, DemoSeeder::class]);

        $this->assertSame($counts, [Campaign::count(), Participant::count()]);
    }

    public function test_demo_logins_are_never_made_on_a_live_server(): void
    {
        $this->seed(CampaignSeeder::class);
        $this->app['env'] = 'production';

        $this->expectException(\RuntimeException::class);
        (new DemoSeeder)->run();
    }

    public function test_dancer_numbers_go_up_and_cannot_repeat(): void
    {
        $campaign = Campaign::factory()->create();
        $this->assertSame([1, 2, 3], [$campaign->takeNextNumber(), $campaign->takeNextNumber(), $campaign->fresh()->takeNextNumber()]);

        $dancer = Participant::factory()->for($campaign)->create();
        $this->assertSame(4, $dancer->number);

        $this->expectException(QueryException::class);
        Participant::factory()->for($campaign)->create(['number' => 4]);
    }

    public function test_the_total_counts_only_confirmed_money_minus_refunds(): void
    {
        $dancer = Participant::factory()->create();

        foreach (DonationStatus::cases() as $status) {
            Donation::factory()->for($dancer)->create(['status' => $status, 'amount_cents' => 5000]);
        }
        Donation::where('status', DonationStatus::PartiallyRefunded)->update(['refunded_cents' => 2000]);
        Donation::where('status', DonationStatus::Reversed)->update(['refunded_cents' => 5000]);
        Donation::factory()->completed()->create(['amount_cents' => 1000]);

        $this->assertSame(5000 + 3000, Donation::totalCents($dancer->donations()));
        $this->assertSame(9000, Donation::totalCents());
        $this->assertSame(0, Donation::totalCents(Participant::factory()->create()->donations()));
    }

    public function test_a_dancer_with_donations_cannot_be_deleted(): void
    {
        $donation = Donation::factory()->completed()->create();

        $this->expectException(QueryException::class);
        $donation->participant->delete();
    }

    public function test_votes_are_separate_from_payments(): void
    {
        $dancer = Participant::factory()->create();

        $vote = new Vote;
        $vote->forceFill(['campaign_id' => $dancer->campaign_id, 'participant_id' => $dancer->id, 'quantity' => 5, 'rule' => 'manual'])->save();

        $this->assertNull($vote->fresh()->donation_id);
        $this->assertSame(0, Donation::totalCents());
    }
}
