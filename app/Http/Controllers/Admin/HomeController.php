<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParticipantStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Participant;
use App\Models\Campaign;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $campaign = Campaign::query()->first();
        $months = collect(range(5, 0))->map(fn ($offset) => now()->timezone(config('app.display_timezone'))->subMonths($offset)->startOfMonth());
        $monthlyRaised = array_fill_keys($months->map->format('Y-m')->all(), 0);
        Donation::counted()->where('completed_at', '>=', $months->first()->copy()->utc())->cursor()
            ->each(function (Donation $donation) use (&$monthlyRaised) {
                $month = $donation->completed_at?->timezone(config('app.display_timezone'))->format('Y-m');
                if ($month && array_key_exists($month, $monthlyRaised)) {
                    $monthlyRaised[$month] += $donation->amount_cents - $donation->refunded_cents;
                }
            });
        $peak = max(1, ...array_values($monthlyRaised));
        $chartPoints = collect(array_values($monthlyRaised))->map(fn ($amount, $index) => sprintf('%d,%.1f', 12 + $index * 79, 130 - 110 * $amount / $peak))->implode(' ');
        $statusCounts = Participant::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('admin.home', [
            'waiting' => Participant::where('status', ParticipantStatus::Waiting)->count(),
            'nextWaiting' => Participant::where('status', ParticipantStatus::Waiting)->orderBy('number')->first(),
            'waitingDancers' => Participant::where('status', ParticipantStatus::Waiting)->orderBy('created_at')->limit(4)->get(),
            'raisedCents' => Donation::totalCents(),
            'donations' => Donation::counted()->count(),
            'dancers' => Participant::live()->count(),
            'recentDonations' => Donation::counted()->with('participant')->latest('completed_at')->limit(5)->get(),
            'campaign' => $campaign,
            'months' => $months,
            'monthlyRaised' => $monthlyRaised,
            'chartPoints' => $chartPoints,
            'statusCounts' => $statusCounts,
            'recentSubmissions' => Participant::latest('id')->limit(5)->get(),
        ]);
    }
}
