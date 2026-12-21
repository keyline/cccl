<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonationController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = Campaign::current();
        $filters = $this->filters($request);
        $query = $this->query($campaign, $filters);
        $summary = (clone $query)->toBase()->selectRaw(
            "COUNT(*) AS donation_count,
            COALESCE(SUM(CASE WHEN status IN ('completed', 'partially_refunded') THEN amount_cents - refunded_cents ELSE 0 END), 0) AS confirmed_cents,
            COALESCE(SUM(refunded_cents), 0) AS refunded_cents,
            COALESCE(SUM(fee_cents), 0) AS fee_cents"
        )->first();

        return view('admin.donations.index', [
            'donations' => $query->latest('created_at')->paginate(25)->withQueryString(),
            'dancers' => $campaign->participants()->orderBy('number')->get(['id', 'number', 'display_name']),
            'filters' => $filters,
            'summary' => $summary,
            'statuses' => DonationStatus::cases(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        ActivityLog::record('donations.exported', $request->user(), null, [
            'filtered' => count(array_filter($filters, fn ($value) => $value !== null && $value !== '')) > 0,
        ]);
        $donations = $this->query(Campaign::current(), $filters)->lazyById(500);

        return Response::streamDownload(function () use ($donations) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Paid at (Miami)', 'Status', 'Donor name', 'Donor email', 'Dancer number', 'Dancer', 'Amount', 'Refunded', 'Fee', 'Net confirmed', 'Currency', 'PayPal order', 'PayPal capture', 'Site reference']);

            foreach ($donations as $donation) {
                $counted = in_array($donation->status, DonationStatus::counted(), true);
                fputcsv($file, [
                    $donation->completed_at?->timezone(config('app.display_timezone'))->format('Y-m-d H:i:s'),
                    $donation->status->label(),
                    $this->safe($donation->donor_name),
                    $this->safe($donation->donor_email),
                    $donation->participant->number,
                    $this->safe($donation->participant->display_name),
                    number_format($donation->amount_cents / 100, 2, '.', ''),
                    number_format($donation->refunded_cents / 100, 2, '.', ''),
                    $donation->fee_cents === null ? '' : number_format($donation->fee_cents / 100, 2, '.', ''),
                    number_format(($counted ? $donation->amount_cents - $donation->refunded_cents : 0) / 100, 2, '.', ''),
                    $donation->currency,
                    $this->safe($donation->paypal_order_id),
                    $this->safe($donation->paypal_capture_id),
                    $donation->reference,
                ]);
            }

            fclose($file);
        }, 'donations-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{find: string, dancer: ?int, status: ?string, from: ?string, to: ?string, min: ?float, max: ?float} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'find' => ['nullable', 'string', 'max:100'],
            'dancer' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::enum(DonationStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'min' => ['nullable', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (isset($data['from'], $data['to']) && $data['to'] < $data['from']) {
            throw ValidationException::withMessages(['to' => __('The end date must be on or after the start date.')]);
        }
        if (isset($data['min'], $data['max']) && (float) $data['max'] < (float) $data['min']) {
            throw ValidationException::withMessages(['max' => __('The maximum amount must be at least the minimum amount.')]);
        }

        return [
            'find' => trim($data['find'] ?? ''),
            'dancer' => isset($data['dancer']) ? (int) $data['dancer'] : null,
            'status' => $data['status'] ?? null,
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'min' => isset($data['min']) ? (float) $data['min'] : null,
            'max' => isset($data['max']) ? (float) $data['max'] : null,
        ];
    }

    /** @param array<string, mixed> $filters
     * @return Builder<Donation>
     */
    private function query(Campaign $campaign, array $filters): Builder
    {
        $query = Donation::query()->where('campaign_id', $campaign->id)->with('participant');

        if ($filters['find'] !== '') {
            $like = '%'.addcslashes($filters['find'], '%_\\').'%';
            $query->where(fn (Builder $query) => $query
                ->whereLike('donor_name', $like)
                ->orWhereLike('donor_email', $like)
                ->orWhereLike('paypal_order_id', $like)
                ->orWhereLike('paypal_capture_id', $like)
                ->orWhereLike('reference', $like));
        }
        if ($filters['dancer']) {
            $query->where('participant_id', $filters['dancer']);
        }
        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }
        if ($filters['from']) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'], config('app.display_timezone'))->utc());
        }
        if ($filters['to']) {
            $query->where('created_at', '<', Carbon::parse($filters['to'], config('app.display_timezone'))->addDay()->utc());
        }
        if ($filters['min'] !== null) {
            $query->where('amount_cents', '>=', (int) round($filters['min'] * 100));
        }
        if ($filters['max'] !== null) {
            $query->where('amount_cents', '<=', (int) round($filters['max'] * 100));
        }

        return $query;
    }

    private function safe(?string $value): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]/', '', (string) $value);

        return preg_match('/^\s*[=+\-@]/u', $value) ? "'{$value}" : $value;
    }
}
