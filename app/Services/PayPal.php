<?php

namespace App\Services;

use App\Models\Donation;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayPal
{
    private function accessToken(): string
    {
        $response = Http::baseUrl(config('services.paypal.base_url'))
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
}
