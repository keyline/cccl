<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\User;
use Database\Seeders\CampaignSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CampaignSeeder::class);
        $this->actingAs(User::factory()->superAdmin()->create(['name' => 'Sam']));
    }

    private function form(array $change = []): array
    {
        $campaign = Campaign::current();

        return [...[
            'title' => $campaign->title, 'tagline' => $campaign->tagline, 'story' => $campaign->story,
            'event_date' => '2027-01-31', 'amounts' => ['10', '20', '50', '100', '500', '1000'],
            'min_amount' => '1', 'max_amount' => '10000', 'tax_text' => '', 'legal_text' => '',
        ], ...$change];
    }

    public function test_switches_turn_on_and_off(): void
    {
        $this->get('/admin/settings')->assertOk()->assertSee('Can people donate now?');

        foreach (['donations_open', 'registration_open', 'voting_enabled', 'details_final'] as $switch) {
            $this->post("/admin/settings/{$switch}/on")->assertSessionHas('good');
            $this->assertTrue(Campaign::current()->{$switch});
            $this->post("/admin/settings/{$switch}/off")->assertSessionHas('good');
            $this->assertFalse(Campaign::current()->{$switch});
        }

        $this->post('/admin/settings/next_number/on')->assertNotFound();
        $this->get('/admin/settings/donations_open/on')->assertMethodNotAllowed();
    }

    public function test_saving_without_changes_writes_no_activity(): void
    {
        $this->put('/admin/settings', $this->form())->assertSessionHasNoErrors();

        $this->assertSame(0, ActivityLog::count());
    }

    public function test_text_and_amounts_are_saved_in_cents_and_in_order(): void
    {
        $this->put('/admin/settings', $this->form([
            'title' => 'Dance for hope', 'amounts' => ['25', '5', '50', '100', '250', '2000'], 'min_amount' => '5', 'votes_per_dollar' => 99,
        ]))->assertSessionHasNoErrors();

        $campaign = Campaign::current();
        $this->assertSame([500, 2500, 5000, 10000, 25000, 200000], $campaign->preset_amounts_cents);
        $this->assertSame([500, 1000000, 1], [$campaign->min_amount_cents, $campaign->max_amount_cents, $campaign->votes_per_dollar]);
        $this->assertSame('changed the settings: title, donation amounts, smallest donation', ActivityLog::sole()->sentence());
        $this->get('/admin/activity')->assertOk()->assertSee('Sam')->assertSee('changed the settings');
        $this->get('/miami-dance')->assertSee('Dance for hope');
    }

    public function test_event_details_show_on_the_site_and_empty_ones_do_not(): void
    {
        $this->put('/admin/settings', $this->form([
            'event_time' => '1 pm to 9 pm', 'ticket_text' => '', 'schedule' => "2:00 pm - Music\n3:00 pm - Dancing",
            'venue_name' => 'The hall', 'venue_address' => '1 Main Street',
        ]))->assertSessionHasNoErrors();

        $this->get('/miami-dance')->assertSeeInOrder(['1 pm to 9 pm', 'The hall', '1 Main Street', '2:00 pm', 'Music'])
            ->assertDontSee('Festival tickets');
    }

    public function test_wrong_amounts_are_explained(): void
    {
        foreach ([
            [['amounts' => ['10', '10', '50', '100', '500', '1000']], 'amounts.0', 'Each amount can be used only once.'],
            [['amounts' => ['10.50', '20', '50', '100', '500', '1000']], 'amounts.0', 'Please type whole dollars, like 20.'],
            [['amounts' => ['', '20', '50', '100', '500', '1000']], 'amounts.0', 'Please type whole dollars, like 20.'],
            [['min_amount' => '15'], 'amounts.0', 'This is less than the smallest donation.'],
            [['max_amount' => '600'], 'amounts.5', 'This is more than the biggest donation.'],
            [['max_amount' => '60000'], 'max_amount', 'Please use $50,000 or less.'],
            [['min_amount' => '0'], 'min_amount', 'Please type whole dollars, like 20.'],
        ] as [$change, $field, $words]) {
            $this->put('/admin/settings', $this->form($change))->assertSessionHasErrors([$field => $words]);
        }
    }
}
