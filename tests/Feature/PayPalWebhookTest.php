<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\ParticipantStatus;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Participant;
use App\Models\PaypalEvent;
use App\Models\Vote;
use App\Notifications\FundraiserAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PayPalWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Donation $donation;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->seed();
        config([
            'services.paypal.client_id' => 'client',
            'services.paypal.secret' => 'secret',
            'services.paypal.merchant_id' => 'MERCHANT-123',
            'services.paypal.webhook_id' => 'webhook-1',
            'services.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
        ]);
        $campaign = Campaign::current();
        $campaign->update(['voting_enabled' => true]);
        $dancer = Participant::factory()->for($campaign)->create(['status' => ParticipantStatus::Approved]);
        $this->donation = Donation::factory()->for($campaign)->for($dancer, 'participant')->create([
            'amount_cents' => 5000,
            'paypal_order_id' => 'ORDER-123',
        ]);
    }

    public function test_verified_capture_and_refund_are_idempotent(): void
    {
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) {
                return Http::response(['access_token' => 'token']);
            }
            if (str_ends_with($request->url(), '/verify-webhook-signature')) {
                return Http::response(['verification_status' => 'SUCCESS']);
            }
            return Http::response([
                'id' => 'ORDER-123',
                'purchase_units' => [[
                    'payee' => ['merchant_id' => 'MERCHANT-123'],
                    'custom_id' => $this->donation->reference,
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-123',
                        'status' => 'COMPLETED',
                        'amount' => ['currency_code' => 'USD', 'value' => '50.00'],
                    ]]],
                ]],
            ]);
        });

        $capture = [
            'id' => 'EVENT-1',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAPTURE-123',
                'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-123']],
            ],
        ];
        $this->postJson(route('paypal.webhook'), $capture, $this->headers())->assertOk();
        $this->postJson(route('paypal.webhook'), $capture, $this->headers())->assertOk();
        $this->assertSame(DonationStatus::Completed, $this->donation->fresh()->status);
        $this->assertSame(5000, Donation::totalCents());
        $this->assertSame(50, Vote::sole()->quantity);

        $refund = [
            'id' => 'EVENT-2',
            'event_type' => 'PAYMENT.CAPTURE.REFUNDED',
            'resource' => [
                'id' => 'REFUND-123',
                'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
                'supplementary_data' => ['related_ids' => ['capture_id' => 'CAPTURE-123']],
            ],
        ];
        $this->postJson(route('paypal.webhook'), $refund, $this->headers())->assertOk();
        $this->postJson(route('paypal.webhook'), $refund, $this->headers())->assertOk();
        $this->postJson(route('paypal.webhook'), [...$refund, 'id' => 'EVENT-3'], $this->headers())->assertOk();
        $this->assertSame(DonationStatus::PartiallyRefunded, $this->donation->fresh()->status);
        $this->assertSame(2000, $this->donation->fresh()->refunded_cents);
        $this->assertSame(3000, Donation::totalCents());
        $this->assertSame(30, Vote::sole()->fresh()->quantity);
        $this->assertSame(3, PaypalEvent::count());
        $this->get(route('donations.thank-you', $this->donation))->assertOk()
            ->assertSee('Part of your donation was returned')->assertDontSee('Your donation worked.');

        $this->postJson(route('paypal.webhook'), [...$capture, 'id' => 'EVENT-4'], $this->headers())->assertOk();
        $this->assertSame(DonationStatus::PartiallyRefunded, $this->donation->fresh()->status);
        $this->assertSame(3000, Donation::totalCents());
        $this->assertSame(30, Vote::sole()->fresh()->quantity);
    }

    public function test_unverified_webhook_cannot_change_money(): void
    {
        $this->assertSame('/api/paypal/webhook', route('paypal.webhook', absolute: false));
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'FAILURE']),
        ]);
        $this->postJson(route('paypal.webhook'), [
            'id' => 'EVENT-1',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => ['id' => 'CAPTURE-123'],
        ], $this->headers())->assertUnauthorized();
        $this->assertSame(DonationStatus::Created, $this->donation->fresh()->status);
        $this->assertSame(0, PaypalEvent::count());
        Notification::assertNothingSent();
    }

    public function test_verified_decline_is_idempotent_and_sends_one_failed_alert(): void
    {
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) {
                return Http::response(['access_token' => 'token']);
            }
            if (str_ends_with($request->url(), '/verify-webhook-signature')) {
                return Http::response(['verification_status' => 'SUCCESS']);
            }

            return Http::response([
                'id' => 'ORDER-123',
                'purchase_units' => [[
                    'payee' => ['merchant_id' => 'MERCHANT-123'],
                    'custom_id' => $this->donation->reference,
                    'payments' => ['captures' => [[
                        'id' => 'CAPTURE-DECLINED', 'status' => 'DECLINED',
                        'amount' => ['currency_code' => 'USD', 'value' => '50.00'],
                    ]]],
                ]],
            ]);
        });

        $event = [
            'id' => 'EVENT-DECLINED',
            'event_type' => 'PAYMENT.CAPTURE.DECLINED',
            'resource' => [
                'id' => 'CAPTURE-DECLINED',
                'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-123']],
            ],
        ];

        $this->postJson(route('paypal.webhook'), $event, $this->headers())->assertOk();
        $this->postJson(route('paypal.webhook'), $event, $this->headers())->assertOk();

        $this->assertSame(DonationStatus::Failed, $this->donation->fresh()->status);
        $this->assertSame(0, Donation::totalCents());
        Notification::assertSentOnDemandTimes(FundraiserAlert::class, 1);
    }

    public function test_verified_reversal_removes_confirmed_money(): void
    {
        $this->donation->forceFill([
            'status' => DonationStatus::Completed,
            'paypal_capture_id' => 'CAPTURE-123',
        ])->save();
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);

        $this->postJson(route('paypal.webhook'), [
            'id' => 'EVENT-REVERSAL',
            'event_type' => 'PAYMENT.CAPTURE.REVERSED',
            'resource' => [
                'id' => 'CAPTURE-123',
                'amount' => ['currency_code' => 'USD', 'value' => '50.00'],
            ],
        ], $this->headers())->assertOk();

        $this->assertSame(DonationStatus::Reversed, $this->donation->fresh()->status);
        $this->assertSame(0, Donation::totalCents());
    }

    public function test_partial_reversal_allows_later_adjustment_without_overstating_money(): void
    {
        $this->donation->forceFill([
            'status' => DonationStatus::Completed, 'paypal_capture_id' => 'CAPTURE-123',
        ])->save();
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token']),
            '*/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);
        foreach ([['EVENT-REV-1', 'REV-1', '20.00'], ['EVENT-REV-2', 'REV-2', '30.00']] as [$event, $id, $amount]) {
            $this->postJson(route('paypal.webhook'), [
                'id' => $event, 'event_type' => 'PAYMENT.CAPTURE.REVERSED',
                'resource' => [
                    'id' => $id, 'amount' => ['currency_code' => 'USD', 'value' => $amount],
                    'supplementary_data' => ['related_ids' => ['capture_id' => 'CAPTURE-123']],
                ],
            ], $this->headers())->assertOk();
        }
        $this->assertSame(5000, $this->donation->fresh()->refunded_cents);
        $this->assertSame(0, Donation::totalCents());
    }

    private function headers(): array
    {
        return [
            'PayPal-Transmission-Id' => 'transmission',
            'PayPal-Transmission-Time' => '2026-12-18T00:00:00Z',
            'PayPal-Transmission-Sig' => 'signature',
            'PayPal-Cert-Url' => 'https://api-m.sandbox.paypal.com/cert',
            'PayPal-Auth-Algo' => 'SHA256withRSA',
        ];
    }
}
