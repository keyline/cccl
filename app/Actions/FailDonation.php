<?php

namespace App\Actions;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Support\FundraiserAlerts;
use Illuminate\Support\Facades\DB;

class FailDonation
{
    /** Record only a matching, explicitly declined PayPal capture. */
    public function handle(Donation $donation, array $order): Donation
    {
        return DB::transaction(function () use ($donation, $order) {
            $donation = Donation::query()->lockForUpdate()->findOrFail($donation->id);
            if ($donation->status !== DonationStatus::Created && $donation->status !== DonationStatus::Pending) {
                return $donation;
            }

            $unit = $order['purchase_units'][0] ?? [];
            $capture = $unit['payments']['captures'][0] ?? [];
            $merchant = config('services.paypal.merchant_id');
            $matches = ($order['id'] ?? null) === $donation->paypal_order_id
                && ($unit['custom_id'] ?? null) === $donation->reference
                && is_string($merchant) && $merchant !== ''
                && ($unit['payee']['merchant_id'] ?? null) === $merchant
                && ($capture['amount']['currency_code'] ?? null) === $donation->currency
                && ($capture['amount']['value'] ?? null) === number_format($donation->amount_cents / 100, 2, '.', '')
                && in_array($capture['status'] ?? null, ['DECLINED', 'FAILED'], true);

            if (! $matches) {
                throw new \UnexpectedValueException('PayPal failure did not match the donation.');
            }

            $donation->status = DonationStatus::Failed;
            $donation->save();
            FundraiserAlerts::donation($donation->load('participant'), 'failed');

            return $donation;
        });
    }
}
