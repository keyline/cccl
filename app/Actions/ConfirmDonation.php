<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Events\DonationConfirmed;
use App\Models\Donation;
use App\Support\FundraiserAlerts;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

class ConfirmDonation
{
    /** @param array<string, mixed> $paypalOrder */
    public function handle(Donation $donation, array $paypalOrder): Donation
    {
        return DB::transaction(function () use ($donation, $paypalOrder) {
            $donation = Donation::query()->lockForUpdate()->findOrFail($donation->id);

            if (in_array($donation->status, [
                DonationStatus::Completed,
                DonationStatus::PartiallyRefunded,
                DonationStatus::Refunded,
                DonationStatus::Reversed,
            ], true)) {
                return $donation;
            }

            $unit = $paypalOrder['purchase_units'][0] ?? [];
            $capture = $unit['payments']['captures'][0] ?? [];
            $expectedMerchant = config('services.paypal.merchant_id');
            $actualMerchant = $unit['payee']['merchant_id'] ?? null;
            $demo = app()->environment('local') && config('services.paypal.demo_mode')
                && str_starts_with((string) $donation->paypal_order_id, 'DEMO-');

            $matches = ($paypalOrder['id'] ?? null) === $donation->paypal_order_id
                && ($unit['custom_id'] ?? null) === $donation->reference
                && ($capture['amount']['currency_code'] ?? null) === $donation->currency
                && ($demo || (is_string($expectedMerchant) && $expectedMerchant !== ''
                    && $actualMerchant === $expectedMerchant))
                && ($capture['amount']['value'] ?? null) === number_format($donation->amount_cents / 100, 2, '.', '');

            if (! $matches || empty($capture['id'])) {
                throw new UnexpectedValueException('PayPal capture did not match the donation.');
            }

            $status = $capture['status'] ?? null;
            if (! in_array($status, ['COMPLETED', 'PENDING'], true)) {
                throw new UnexpectedValueException('PayPal did not confirm the capture.');
            }

            $donation->forceFill([
                'paypal_capture_id' => $capture['id'],
                'status' => $status === 'COMPLETED' ? DonationStatus::Completed : DonationStatus::Pending,
                'fee_cents' => $this->cents($capture['seller_receivable_breakdown']['paypal_fee']['value'] ?? null),
                'donor_name' => trim(implode(' ', array_filter([
                    $paypalOrder['payer']['name']['given_name'] ?? null,
                    $paypalOrder['payer']['name']['surname'] ?? null,
                ]))) ?: null,
                'donor_email' => $paypalOrder['payer']['email_address'] ?? null,
                'completed_at' => $status === 'COMPLETED' ? now() : null,
            ])->save();

            if ($status === 'COMPLETED') {
                DonationConfirmed::dispatch($donation);
                FundraiserAlerts::donation($donation->load('participant'), 'success');
            }

            return $donation;
        });
    }

    private function cents(mixed $value): ?int
    {
        return is_numeric($value) ? (int) round((float) $value * 100) : null;
    }
}
