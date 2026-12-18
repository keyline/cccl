<?php

namespace App\Services;

use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPal
{
    private function accessToken(): string
    {
        $response = Http::baseUrl(config('services.paypal.base_url'))
            ->timeout(10)
            ->connectTimeout(5)
            ->withBasicAuth((string) config('services.paypal.client_id'), (string) config('services.paypal.secret'))
            ->asForm()
            ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials'])
            ->throw();

        return $response->json('access_token')
            ?? throw new RuntimeException('PayPal did not return an access token.');
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(config('services.paypal.base_url'))
            ->timeout(10)
            ->connectTimeout(5)
            ->withToken($this->accessToken())
            ->acceptJson()
            ->asJson();
    }

    /** @return array<string, mixed> */
    public function createOrder(Donation $donation): array
    {
        return $this->request()
            ->withHeaders(['PayPal-Request-Id' => $donation->reference])
            ->post('/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'custom_id' => $donation->reference,
                    'description' => "Donation for {$donation->participant->display_name}",
                    'amount' => [
                        'currency_code' => $donation->currency,
                        'value' => number_format($donation->amount_cents / 100, 2, '.', ''),
                    ],
                ]],
            ])
            ->throw()
            ->json();
    }

    /** @return array<string, mixed> */
    public function captureOrder(Donation $donation): array
    {
        return $this->request()
            ->withHeaders(['PayPal-Request-Id' => $donation->reference.'-capture'])
            ->post("/v2/checkout/orders/{$donation->paypal_order_id}/capture")
            ->throw()
            ->json();
    }

    /** @return array<string, mixed> */
    public function getOrder(string $orderId): array
    {
        if (! preg_match('/^[A-Z0-9-]{1,36}$/', $orderId)) {
            throw new RuntimeException('Invalid PayPal order ID.');
        }

        return $this->request()->get("/v2/checkout/orders/{$orderId}")->throw()->json();
    }

    /** Verify with PayPal before reading any webhook event as authoritative. */
    public function verifyWebhook(Request $request, array $event): bool
    {
        $webhookId = config('services.paypal.webhook_id');
        $headers = [
            'transmission_id' => $request->header('PayPal-Transmission-Id'),
            'transmission_time' => $request->header('PayPal-Transmission-Time'),
            'transmission_sig' => $request->header('PayPal-Transmission-Sig'),
            'cert_url' => $request->header('PayPal-Cert-Url'),
            'auth_algo' => $request->header('PayPal-Auth-Algo'),
        ];

        if (! is_string($webhookId) || $webhookId === '' ||
            collect($headers)->contains(fn ($value) => ! is_string($value) || $value === '')) {
            return false;
        }

        $response = $this->request()->post('/v1/notifications/verify-webhook-signature', [
            ...$headers,
            'webhook_id' => $webhookId,
            'webhook_event' => $event,
        ])->throw();

        return $response->json('verification_status') === 'SUCCESS';
    }
}
