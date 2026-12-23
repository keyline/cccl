<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\ParticipantStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Participant;
use App\Models\Vote;
use App\Notifications\FundraiserAlert;
use App\Support\VoteCalculator;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PayPalDonationTest extends TestCase
{
    use RefreshDatabase;

    private Campaign $campaign;

    private Participant $dancer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->seed();

        config([
            'donations.enabled' => true,
            'services.paypal.client_id' => 'sandbox-client',
            'services.paypal.secret' => 'sandbox-secret',
            'services.paypal.merchant_id' => 'MERCHANT-123',
            'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
        ]);

        $this->campaign = Campaign::current();
        $this->campaign->update(['donations_open' => true, 'voting_enabled' => true]);
        $this->dancer = Participant::factory()->for($this->campaign)->create(['status' => ParticipantStatus::Approved]);
    }

    public function test_paypal_confirms_money_and_voting_awards_votes_separately(): void
    {
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) {
                return Http::response(['access_token' => 'token']);
            }

            if (str_ends_with($request->url(), '/v2/checkout/orders')) {
                return Http::response(['id' => 'ORDER-123', 'status' => 'CREATED'], 201);
            }

            $donation = Donation::sole();

            return Http::response([
                'id' => 'ORDER-123',
                'status' => 'COMPLETED',
                'payer' => ['email_address' => 'donor@example.com', 'name' => ['given_name' => 'Ava', 'surname' => 'Donor']],
                'purchase_units' => [[
                    'payee' => ['merchant_id' => 'MERCHANT-123'],
                    'custom_id' => $donation->reference,
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-123',
                        'status' => 'COMPLETED',
                        'amount' => ['currency_code' => 'USD', 'value' => '50.00'],
                        'seller_receivable_breakdown' => ['paypal_fee' => ['value' => '1.99']],
                    ]]],
                ]],
            ]);
        });

        $this->postJson(route('donations.store', $this->dancer), ['amount' => 50])
            ->assertCreated()
            ->assertJson(['id' => 'ORDER-123']);

        $this->assertSame(DonationStatus::Created, Donation::sole()->status);
        $this->assertSame(0, Donation::totalCents());

        $url = $this->postJson(route('donations.capture', $this->dancer), ['order_id' => 'ORDER-123'])
            ->assertOk()
            ->assertJson(['status' => 'completed'])
            ->json('url');

        $donation = Donation::sole();
        $this->assertSame(DonationStatus::Completed, $donation->status);
        $this->assertSame(5000, Donation::totalCents());
        $this->assertSame(199, $donation->fee_cents);
        $this->assertSame(50, Vote::sole()->quantity);
        $this->get($url)->assertOk()->assertSee('Your donation worked.')->assertDontSee('CAPTURE-123');
        Notification::assertSentOnDemand(FundraiserAlert::class, fn ($alert) =>
            str_starts_with($alert->subject, 'Donation success:')
            && ! str_contains(implode(' ', $alert->lines), 'donor@example.com'));
    }

    public function test_a_verified_declined_capture_sends_one_failed_alert_and_counts_no_money(): void
    {
        $donation = Donation::factory()->for($this->dancer, 'participant')->for($this->campaign)->create([
            'amount_cents' => 5000, 'paypal_order_id' => 'ORDER-DECLINED',
        ]);

        Http::fake(function ($request) use ($donation) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) {
                return Http::response(['access_token' => 'token']);
            }

            return Http::response([
                'id' => 'ORDER-DECLINED',
                'purchase_units' => [[
                    'payee' => ['merchant_id' => 'MERCHANT-123'],
                    'custom_id' => $donation->reference,
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-DECLINED', 'status' => 'DECLINED',
                        'amount' => ['currency_code' => 'USD', 'value' => '50.00'],
                    ]]],
                ]],
            ]);
        });

        $this->postJson(route('donations.capture', $this->dancer), ['order_id' => 'ORDER-DECLINED'])
            ->assertOk()->assertJson(['status' => 'failed']);
        $this->postJson(route('donations.capture', $this->dancer), ['order_id' => 'ORDER-DECLINED'])
            ->assertOk()->assertJson(['status' => 'failed']);

        $this->assertSame(DonationStatus::Failed, $donation->fresh()->status);
        $this->assertSame(0, Donation::totalCents());
        Notification::assertSentOnDemandTimes(FundraiserAlert::class, 1);
        Notification::assertSentOnDemand(FundraiserAlert::class, fn ($alert) => str_starts_with($alert->subject, 'Donation failed:'));
        $this->get(route('donations.thank-you', $donation))->assertOk()
            ->assertSee('Payment not completed')->assertDontSee('Your donation worked.');
    }

    public function test_pending_payment_is_checked_without_capturing_again_and_then_adds_votes(): void
    {
        $donation = Donation::factory()->for($this->dancer, 'participant')->for($this->campaign)->create([
            'amount_cents' => 2000, 'status' => DonationStatus::Pending,
            'paypal_order_id' => 'ORDER-PENDING', 'paypal_capture_id' => 'CAPTURE-PENDING',
        ]);

        Http::fake(function ($request) use ($donation) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) {
                return Http::response(['access_token' => 'token']);
            }

            return Http::response([
                'id' => 'ORDER-PENDING',
                'purchase_units' => [[
                    'payee' => ['merchant_id' => 'MERCHANT-123'],
                    'custom_id' => $donation->reference,
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-PENDING', 'status' => 'COMPLETED',
                        'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
                    ]]],
                ]],
            ]);
        });

        $url = $this->postJson(route('donations.capture', $this->dancer), ['order_id' => 'ORDER-PENDING'])
            ->assertOk()->assertJson(['status' => 'completed'])->json('url');

        Http::assertSent(fn ($request) => $request->method() === 'GET' && str_ends_with($request->url(), '/v2/checkout/orders/ORDER-PENDING'));
        $this->assertSame(DonationStatus::Completed, $donation->fresh()->status);
        $this->assertSame(20, Vote::sole()->quantity);
        $this->get($url)->assertOk()->assertSee('Your donation worked.')->assertSee('Votes added');
    }

    public function test_pending_capture_is_stored_without_money_or_votes_and_has_a_waiting_page(): void
    {
        $donation = Donation::factory()->for($this->dancer, 'participant')->for($this->campaign)->create([
            'amount_cents' => 2000, 'paypal_order_id' => 'ORDER-WAITING',
        ]);
        $order = [
            'id' => 'ORDER-WAITING',
            'purchase_units' => [[
                'payee' => ['merchant_id' => 'MERCHANT-123'],
                'custom_id' => $donation->reference,
                'payments' => ['captures' => [[
                    'id' => 'CAPTURE-WAITING', 'status' => 'PENDING',
                    'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
                ]]],
            ]],
        ];

        app(\App\Actions\ConfirmDonation::class)->handle($donation, $order);

        $this->assertSame(DonationStatus::Pending, $donation->fresh()->status);
        $this->assertSame(0, Donation::totalCents());
        $this->assertSame(0, Vote::count());
        $this->get(route('donations.thank-you', $donation))->assertOk()
            ->assertSee('We are waiting for PayPal')
            ->assertSee('Donation amount')
            ->assertDontSee('Your donation worked.');
    }

    public function test_vote_failure_does_not_change_confirmed_payment_or_success_page(): void
    {
        $this->app->bind(VoteCalculator::class, fn () => new class extends VoteCalculator {
            public function for(Donation $donation, ?int $perDollar = null): array
            {
                throw new \RuntimeException('Synthetic vote failure');
            }
        });

        $donation = Donation::factory()->for($this->dancer, 'participant')->for($this->campaign)->create([
            'amount_cents' => 2000, 'paypal_order_id' => 'ORDER-VOTE-ERROR',
        ]);
        $order = [
            'id' => 'ORDER-VOTE-ERROR',
            'purchase_units' => [[
                'payee' => ['merchant_id' => 'MERCHANT-123'],
                'custom_id' => $donation->reference,
                'payments' => ['captures' => [[
                    'id' => 'CAPTURE-VOTE-ERROR', 'status' => 'COMPLETED',
                    'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
                ]]],
            ]],
        ];

        app(\App\Actions\ConfirmDonation::class)->handle($donation, $order);

        $this->assertSame(DonationStatus::Completed, $donation->fresh()->status);
        $this->assertSame(2000, Donation::totalCents());
        $this->assertSame(0, Vote::sole()->quantity);
        $this->get(route('donations.thank-you', $donation))->assertOk()
            ->assertSee('Your donation worked.')->assertSee('Being added')->assertDontSee('Votes added');

        $this->app->bind(VoteCalculator::class, fn () => new VoteCalculator);
        $this->campaign->update(['votes_per_dollar' => 2]);
        $this->artisan('votes:repair')->assertSuccessful();
        $this->assertSame(20, Vote::sole()->fresh()->quantity);
        $this->get(route('donations.thank-you', $donation))->assertOk()->assertSee('Votes added');
    }

    public function test_amount_and_campaign_rules_are_checked_before_paypal(): void
    {
        Http::fake();

        $this->postJson(route('donations.store', $this->dancer), ['amount' => 1.5])->assertUnprocessable();
        $this->postJson(route('donations.store', $this->dancer), ['amount' => 10001])->assertUnprocessable();

        $this->campaign->update(['donations_open' => false]);
        $this->postJson(route('donations.store', $this->dancer), ['amount' => 50])->assertUnprocessable();

        $this->assertSame(0, Donation::count());
        Http::assertNothingSent();
    }

    public function test_environment_switch_keeps_donation_page_and_order_creation_closed(): void
    {
        config(['donations.enabled' => false]);
        Http::fake();

        $this->get($this->dancer->publicUrl())
            ->assertOk()
            ->assertSee('Donating opens soon')
            ->assertDontSee('Choose an amount');

        $this->postJson(route('donations.store', $this->dancer), ['amount' => 50])
            ->assertUnprocessable();

        $this->assertSame(0, Donation::count());
        Http::assertNothingSent();
    }

    public function test_a_mismatched_capture_never_counts(): void
    {
        $donation = Donation::factory()->for($this->dancer, 'participant')->for($this->campaign)->create([
            'amount_cents' => 5000,
            'paypal_order_id' => 'ORDER-123',
        ]);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/v2/checkout/orders/*/capture' => Http::response([
                'id' => 'ORDER-123',
                'purchase_units' => [[
                    'custom_id' => $donation->reference,
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-123', 'status' => 'COMPLETED',
                        'amount' => ['currency_code' => 'USD', 'value' => '500.00'],
                    ]]],
                ]],
            ]),
        ]);

        $this->postJson(route('donations.capture', $this->dancer), ['order_id' => 'ORDER-123'])->assertStatus(502);

        $this->assertSame(DonationStatus::Created, $donation->fresh()->status);
        $this->assertSame(0, Donation::totalCents());
        $this->assertSame(0, Vote::count());
    }

    public function test_a_capture_for_another_merchant_never_counts(): void
    {
        $donation = Donation::factory()->for($this->dancer, 'participant')->for($this->campaign)->create([
            'amount_cents' => 5000, 'paypal_order_id' => 'ORDER-123',
        ]);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/v2/checkout/orders/*/capture' => Http::response([
                'id' => 'ORDER-123',
                'purchase_units' => [[
                    'payee' => ['merchant_id' => 'OTHER-MERCHANT'],
                    'custom_id' => $donation->reference,
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-123', 'status' => 'COMPLETED',
                        'amount' => ['currency_code' => 'USD', 'value' => '50.00'],
                    ]]],
                ]],
            ]),
        ]);
        $this->postJson(route('donations.capture', $this->dancer), ['order_id' => 'ORDER-123'])->assertStatus(502);
        $this->assertSame(DonationStatus::Created, $donation->fresh()->status);
    }

    public function test_local_demo_mode_completes_without_contacting_paypal(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->withoutMiddleware(PreventRequestForgery::class);
        config(['services.paypal.demo_mode' => true]);
        Http::fake();

        $order = $this->postJson(route('donations.store', $this->dancer), ['amount' => 20])
            ->assertCreated()
            ->json('id');

        $this->assertStringStartsWith('DEMO-', $order);
        $this->postJson(route('donations.capture', $this->dancer), ['order_id' => $order])
            ->assertOk()
            ->assertJson(['status' => 'completed']);

        $this->assertSame(2000, Donation::totalCents());
        $this->assertSame(20, Vote::sole()->quantity);
        Http::assertNothingSent();
    }

    public function test_a_refunded_capture_is_never_captured_again(): void
    {
        $donation = Donation::factory()->for($this->dancer, 'participant')->for($this->campaign)->create([
            'amount_cents' => 5000,
            'refunded_cents' => 5000,
            'status' => DonationStatus::Refunded,
            'paypal_order_id' => 'ORDER-REFUNDED',
            'paypal_capture_id' => 'CAPTURE-REFUNDED',
        ]);
        Http::fake();

        $this->postJson(route('donations.capture', $this->dancer), ['order_id' => $donation->paypal_order_id])
            ->assertOk()->assertJson(['status' => 'refunded']);
        Http::assertNothingSent();
        $this->assertSame(0, Donation::totalCents());
    }
}
