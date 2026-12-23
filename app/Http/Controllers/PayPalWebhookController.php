<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmDonation;
use App\Actions\FailDonation;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\PaypalEvent;
use App\Models\Vote;
use App\Services\PayPal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use UnexpectedValueException;

class PayPalWebhookController extends Controller
{
    public function __invoke(Request $request, PayPal $paypal, ConfirmDonation $confirm, FailDonation $fail): JsonResponse
    {
        if (strlen($request->getContent()) > 65536) {
            return response()->json(['message' => 'Payload too large.'], 413);
        }

        $event = $request->json()->all();
        if (! is_array($event) || ! is_string($event['id'] ?? null) ||
            ! preg_match('/^[A-Z0-9-]{1,100}$/i', $event['id']) ||
            ! is_string($event['event_type'] ?? null) || ! is_array($event['resource'] ?? null)) {
            return response()->json(['message' => 'Invalid event.'], 422);
        }

        try {
            if (! $paypal->verifyWebhook($request, $event)) {
                return response()->json(['message' => 'Invalid signature.'], 401);
            }

            $type = $event['event_type'];
            $resource = $event['resource'];
            $order = null;
            if (in_array($type, ['PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED'], true)) {
                $orderId = data_get($resource, 'supplementary_data.related_ids.order_id');
                if (! is_string($orderId)) {
                    throw new UnexpectedValueException('Webhook has no order ID.');
                }
                $order = $paypal->getOrder($orderId);
            }

            DB::transaction(function () use ($event, $type, $resource, $order, $confirm, $fail) {
                $record = PaypalEvent::query()->where('event_id', $event['id'])->lockForUpdate()->first();
                if ($record?->processed_at) return;
                if (! $record) {
                    $record = new PaypalEvent;
                    $record->event_id = $event['id'];
                    $record->type = $type;
                    // Keep only IDs and status, never the full payer or donor payload.
                    $record->payload = ['resource_id' => $resource['id'] ?? null];
                    $record->save();
                }

                if (in_array($type, ['PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED'], true)) {
                    $donation = Donation::query()->where('paypal_order_id', $order['id'] ?? null)->firstOrFail();
                    if (data_get($order, 'purchase_units.0.payments.captures.0.id') !== ($resource['id'] ?? null)) {
                        throw new UnexpectedValueException('Webhook capture does not match order.');
                    }
                    if ($type === 'PAYMENT.CAPTURE.COMPLETED') {
                        $confirm->handle($donation, $order);
                    } else {
                        $fail->handle($donation, $order);
                    }
                } elseif (in_array($type, ['PAYMENT.CAPTURE.REFUNDED', 'PAYMENT.CAPTURE.REVERSED'], true)) {
                    $this->refund($resource, $type === 'PAYMENT.CAPTURE.REVERSED');
                }

                $record->processed_at = now();
                $record->save();
            });

            return response()->json(['status' => 'received']);
        } catch (Throwable $error) {
            Log::error('PayPal webhook processing failed.', [
                'event_id' => $event['id'],
                'exception' => get_class($error),
            ]);
            return response()->json(['message' => 'Unable to process event.'], 503);
        }
    }

    /** @param array<string, mixed> $resource */
    private function refund(array $resource, bool $reversed): void
    {
        $refundId = $resource['id'] ?? null;
        if (! is_string($refundId) || strlen($refundId) > 100) {
            throw new UnexpectedValueException('Refund has no valid ID.');
        }
        if (DB::table('paypal_refunds')->where('paypal_refund_id', $refundId)->exists()) {
            return;
        }
        $captureId = data_get($resource, 'supplementary_data.related_ids.capture_id');
        if (! is_string($captureId) && $reversed) $captureId = $resource['id'] ?? null;
        $donation = is_string($captureId)
            ? Donation::query()->where('paypal_capture_id', $captureId)->lockForUpdate()->first()
            : null;
        if (! $donation || ! in_array($donation->status, [
            DonationStatus::Completed, DonationStatus::PartiallyRefunded, DonationStatus::Reversed,
        ], true)) {
            throw new UnexpectedValueException('Refund has no confirmed capture.');
        }

        $value = data_get($resource, 'amount.value');
        $currency = data_get($resource, 'amount.currency_code');
        if ($currency !== $donation->currency || ! is_string($value) ||
            ! preg_match('/^\d{1,8}\.\d{2}$/', $value)) {
            throw new UnexpectedValueException('Refund amount or currency is invalid.');
        }
        [$dollars, $cents] = explode('.', $value);
        $amount = ((int) $dollars * 100) + (int) $cents;
        if ($amount <= 0 || $amount > $donation->amount_cents - $donation->refunded_cents) {
            throw new UnexpectedValueException('Refund exceeds remaining donation.');
        }

        $donation->refunded_cents += $amount;
        $donation->status = $donation->refunded_cents === $donation->amount_cents
            ? ($reversed || $donation->status === DonationStatus::Reversed
                ? DonationStatus::Reversed : DonationStatus::Refunded)
            : ($reversed || $donation->status === DonationStatus::Reversed
                ? DonationStatus::Reversed : DonationStatus::PartiallyRefunded);
        $donation->save();
        DB::table('paypal_refunds')->insert([
            'donation_id' => $donation->id,
            'paypal_refund_id' => $refundId,
            'amount_cents' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $vote = Vote::query()->where('donation_id', $donation->id)->lockForUpdate()->first();
        if ($vote) {
            $perDollar = (int) explode(' ', $vote->rule)[0];
            $vote->quantity = intdiv($donation->amount_cents - $donation->refunded_cents, 100) * $perDollar;
            $vote->save();
        }
    }
}
