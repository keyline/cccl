<?php

namespace App\Console\Commands;

use App\Actions\ConfirmDonation;
use App\Actions\FailDonation;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\PayPal;
use Illuminate\Console\Command;
use Throwable;

class ReconcilePayPalDonations extends Command
{
    protected $signature = 'paypal:reconcile';
    protected $description = 'Check unfinished PayPal donations against PayPal orders';

    public function handle(PayPal $paypal, ConfirmDonation $confirm, FailDonation $fail): int
    {
        if (app()->environment('local') && config('services.paypal.demo_mode')) return self::SUCCESS;

        $donations = Donation::query()
            ->whereIn('status', [DonationStatus::Created, DonationStatus::Pending])
            ->whereNotNull('paypal_order_id')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->orderBy('updated_at')
            ->limit(100)
            ->get();

        foreach ($donations as $donation) {
            try {
                $order = $paypal->getOrder($donation->paypal_order_id);
                $status = data_get($order, 'purchase_units.0.payments.captures.0.status');
                if ($status === 'COMPLETED') {
                    $confirm->handle($donation, $order);
                } elseif (in_array($status, ['DECLINED', 'FAILED'], true)) {
                    $fail->handle($donation, $order);
                }
            } catch (Throwable $error) {
                report($error);
            }
        }

        return self::SUCCESS;
    }
}
