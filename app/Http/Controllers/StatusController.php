<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Services\StatusBoard;
use App\Support\StatusState;
use Illuminate\View\View;

class StatusController extends Controller
{
    public function index(StatusBoard $board): View
    {
        return view('status.index', [
            'board' => $board->home(),
        ]);
    }

    public function history(): View
    {
        $incidents = Incident::query()
            ->with('updates')
            ->latest('created_at')
            ->paginate(20);

        return view('status.history', [
            'incidents' => $incidents,
        ]);
    }

    public function show(Incident $incident): View
    {
        $incident->load(['updates', 'services']);

        return view('status.incident', [
            'incident' => $incident,
            'statusLabel' => StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status,
            'impactLabel' => StatusState::IMPACTS[$incident->impact] ?? $incident->impact,
        ]);
    }
}
