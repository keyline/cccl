<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Campaign $campaign;

    private Participant $maya;

    private Participant $rita;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::factory()->create();
        $this->campaign = Campaign::current();
        $this->maya = Participant::factory()->for($this->campaign)->create(['display_name' => 'Maya Haddad']);
        $this->rita = Participant::factory()->for($this->campaign)->create(['display_name' => 'Rita Nassar']);

        Donation::factory()->for($this->maya, 'participant')->for($this->campaign)->completed()->create([
            'amount_cents' => 5000,
            'fee_cents' => 199,
            'donor_name' => 'Ava Donor',
            'donor_email' => 'ava@example.com',
            'paypal_order_id' => 'ORDER-AVA',
            'paypal_capture_id' => 'CAPTURE-AVA',
            'completed_at' => now()->subDay(),
        ]);
        Donation::factory()->for($this->rita, 'participant')->for($this->campaign)->create([
            'amount_cents' => 2000,
            'status' => DonationStatus::Pending,
            'donor_name' => 'Ben Waiting',
            'paypal_order_id' => 'ORDER-BEN',
        ]);
    }

    public function test_staff_can_see_who_paid_when_and_for_whom(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.donations.index'))
            ->assertOk()
            ->assertSee('Ava Donor')
            ->assertSee('ava@example.com')
            ->assertSee('Maya Haddad')
            ->assertSee('CAPTURE-AVA')
            ->assertSee('$50.00')
            ->assertSee('Ben Waiting')
            ->assertSee('Confirmed raised')
            ->assertSee('$50.00');
    }

    public function test_detailed_filters_limit_the_report(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.donations.index', [
                'find' => 'ava@example.com',
                'dancer' => $this->maya->id,
                'status' => DonationStatus::Completed->value,
                'min' => 40,
                'max' => 60,
                'from' => now()->subDays(2)->format('Y-m-d'),
                'to' => now()->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee('Ava Donor')
            ->assertDontSee('Ben Waiting');
    }

    public function test_the_csv_download_uses_filters_and_is_safe_for_excel(): void
    {
        Donation::where('donor_name', 'Ava Donor')->update(['donor_name' => '=unsafe']);

        $response = $this->actingAs($this->admin)->get(route('admin.donations.export', ['dancer' => $this->maya->id]));

        $response->assertOk()->assertDownload();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Paid at (Miami)', $csv);
        $this->assertStringContainsString("'=unsafe", $csv);
        $this->assertStringContainsString('Maya Haddad', $csv);
        $this->assertStringNotContainsString('Ben Waiting', $csv);
    }

    public function test_csv_export_blocks_formula_prefixes_after_controls_and_spaces(): void
    {
        Donation::where('donor_name', 'Ava Donor')->update(['donor_name' => "\t =1+1"]);

        $csv = $this->actingAs($this->admin)
            ->get(route('admin.donations.export', ['dancer' => $this->maya->id]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("' =1+1", $csv);
        $this->assertStringNotContainsString("\t =1+1", $csv);
    }

    public function test_public_visitors_cannot_read_or_download_donor_details(): void
    {
        $this->get(route('admin.donations.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.donations.export'))->assertRedirect(route('admin.login'));
    }
}
