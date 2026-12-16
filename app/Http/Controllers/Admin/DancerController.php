<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RegisterDancer;
use App\Actions\UpdateDancer;
use App\Enums\ParticipantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DancerRequest;
use App\Models\Campaign;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DancerController extends Controller
{
    public function index(Request $request): View
    {
        // A broken address, such as ?find[]=x, is treated as an empty search.
        $find = $request->query('find');
        $words = is_string($find) ? Str::limit(trim($find), 60, '') : '';
        $status = $request->enum('show', ParticipantStatus::class);

        $counts = Participant::toBase()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dancers.index', [
            'words' => $words,
            'status' => $status,
            'counts' => $counts,
            'dancers' => Participant::query()
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($words !== '', fn ($query) => $query->search($words))
                ->orderByRaw('status = ? DESC', [ParticipantStatus::Waiting->value])
                ->orderBy('number')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.dancers.create', ['dancer' => new Participant]);
    }

    public function store(DancerRequest $request, RegisterDancer $register): RedirectResponse
    {
        $dancer = $register->handle(Campaign::current(), $request->dancer(), $request->file('photo'), $request->user());

        return redirect()->route('admin.dancers.show', $dancer)
            ->with('good', __('Saved. :name is now on the site with number :number.', ['name' => $dancer->display_name, 'number' => $dancer->number]));
    }

    public function show(Participant $dancer): View
    {
        return view('admin.dancers.show', ['dancer' => $dancer->load('reviewer')]);
    }

    public function edit(Participant $dancer): View
    {
        return view('admin.dancers.edit', ['dancer' => $dancer]);
    }

    public function update(DancerRequest $request, Participant $dancer, UpdateDancer $update): RedirectResponse
    {
        $update->handle($dancer, $request->dancer(), $request->file('photo'), $request->user());

        return redirect()->route('admin.dancers.show', $dancer)->with('good', __('Saved.'));
    }
}
