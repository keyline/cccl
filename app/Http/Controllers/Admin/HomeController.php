<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParticipantStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Participant;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.home', [
            'waiting' => Participant::where('status', ParticipantStatus::Waiting)->count(),
            'nextWaiting' => Participant::where('status', ParticipantStatus::Waiting)->orderBy('number')->first(),
            'raisedCents' => Donation::totalCents(),
            'donations' => Donation::counted()->count(),
            'dancers' => Participant::live()->count(),
        ]);
    }
}
