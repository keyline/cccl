<?php

namespace App\Http\Controllers\Public;

use App\Actions\ConfirmDonation;
use App\Actions\FailDonation;
use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Participant;
use App\Services\PayPal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class DonationController extends Controller
{
    public function store(Request $request, Participant $dancer, PayPal $paypal): JsonResponse
    {
        $campaign = Campaign::current();
        abort_unless($dancer->campaign_id === $campaign->id && $dancer->status->value === 'approved', 404);

        if (! config('donations.enabled') || ! $campaign->donations_open) {
            throw ValidationException::withMessages(['amount' => __('Donations are not open right now.')]);
        }

        $min = intdiv($campaign->min_amount_cents, 100);
        $max = intdiv($campaign->max_amount_cents, 100);
        $data = $request->validate(['amount' => ['required', 'integer', "min:{$min}", "max:{$max}"]]);

        $donation = new Donation;
        $donation->forceFill([
            'campaign_id' => $campaign->id,
            'participant_id' => $dancer->id,
            'amount_cents' => $data['amount'] * 100,
        ])->save();

        if ($this->demoMode()) {
            $orderId = 'DEMO-'.$donation->reference;
            $donation->forceFill(['paypal_order_id' => $orderId])->save();

            return response()->json(['id' => $orderId], 201);
        }

        try {
            $order = $paypal->createOrder($donation->load('participant'));
            $orderId = $order['id'] ?? null;
            if (! is_string($orderId) || ($order['status'] ?? null) !== 'CREATED') {
                throw new \UnexpectedValueException('PayPal did not create an order.');
            }

            $donation->forceFill(['paypal_order_id' => $orderId])->save();

            return response()->json(['id' => $orderId], 201);
        } catch (Throwable $error) {
            report($error);

            return response()->json(['message' => __('Payment is not working right now. You were not charged. Please try again.')], 502);
        }
    }

    public function capture(Request $request, Participant $dancer, PayPal $paypal, ConfirmDonation $confirm, FailDonation $fail): JsonResponse
    {
        $data = $request->validate(['order_id' => ['required', 'string', 'max:100']]);
        $donation = Donation::query()
            ->where('participant_id', $dancer->id)
            ->where('paypal_order_id', $data['order_id'])
            ->firstOrFail();

        try {
            if (in_array($donation->status, [DonationStatus::Created, DonationStatus::Pending], true)) {
                $order = $this->demoMode()
                    ? $this->demoCapture($donation)
                    : ($donation->status === DonationStatus::Pending
                        ? $paypal->getOrder($donation->paypal_order_id)
                        : $paypal->captureOrder($donation));
                $captureStatus = data_get($order, 'purchase_units.0.payments.captures.0.status');
                $donation = in_array($captureStatus, ['DECLINED', 'FAILED'], true)
                    ? $fail->handle($donation, $order)
                    : $confirm->handle($donation, $order);
            }

            return response()->json([
                'status' => $donation->status->value,
                'url' => route('donations.thank-you', $donation),
                'message' => $donation->status === DonationStatus::Failed
                    ? __('PayPal did not complete the payment. You were not charged. Please try again.') : null,
            ]);
        } catch (Throwable $error) {
            report($error);

            return response()->json(['message' => __('We could not confirm the payment. Please do not pay again. Check PayPal or contact us.')], 502);
        }
    }

    public function thankYou(Donation $donation): View
    {
        $donation->load(['campaign', 'participant']);
        abort_unless($donation->status !== DonationStatus::Created && $donation->status !== DonationStatus::Expired, 404);

        return view('public.thank-you', compact('donation'));
    }

    private function demoMode(): bool
    {
        return app()->environment('local') && (bool) config('services.paypal.demo_mode');
    }

    /** @return array<string, mixed> */
    private function demoCapture(Donation $donation): array
    {
        return [
            'id' => $donation->paypal_order_id,
            'status' => 'COMPLETED',
            'payer' => ['name' => ['given_name' => 'Demo', 'surname' => 'Donor']],
            'purchase_units' => [[
                'custom_id' => $donation->reference,
                'payments' => ['captures' => [[
                    'id' => 'DEMO-CAPTURE-'.$donation->reference,
                    'status' => 'COMPLETED',
                    'amount' => [
                        'currency_code' => $donation->currency,
                        'value' => number_format($donation->amount_cents / 100, 2, '.', ''),
                    ],
                    'seller_receivable_breakdown' => ['paypal_fee' => ['value' => '0.00']],
                ]]],
            ]],
        ];
    }
}
