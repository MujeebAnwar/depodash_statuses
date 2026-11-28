<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Services\SubscriberNotifier;
use App\Support\StatusState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(): View
    {
        return view('admin.incidents.index', [
            'incidents' => Incident::query()->latest('created_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.incidents.create', [
            'groups' => ServiceGroup::query()
                ->with(['services' => fn ($query) => $query->where('enabled', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get(),
            'statuses' => StatusState::INCIDENT_STATUS,
            'impacts' => StatusState::IMPACTS,
        ]);
    }

    public function store(Request $request, SubscriberNotifier $notifier): RedirectResponse
    {
        $data = $this->validateIncident($request, requireServices: true);

        $incident = DB::transaction(function () use ($data, $request) {
            $incident = new Incident([
                'user_id' => $request->user()->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'impact' => $data['impact'],
            ]);
            $incident->applyStatus($data['status']);
            $incident->save();
            $incident->services()->sync($data['services']);
            $incident->updates()->create([
                'body' => $data['body'],
                'status' => $data['status'],
            ]);

            return $incident;
        });

        $notifier->incident($incident, $data['body']);

        return redirect()
            ->route('admin.incidents.show', $incident)
            ->with('status', 'Incident published.');
    }

    public function show(Incident $incident): View
    {
        $incident->load(['updates', 'services']);

        return view('admin.incidents.show', [
            'incident' => $incident,
            'services' => Service::query()->where('enabled', true)->orderBy('sort_order')->get(),
            'statuses' => StatusState::INCIDENT_STATUS,
            'impacts' => StatusState::IMPACTS,
        ]);
    }

    public function update(Request $request, Incident $incident, SubscriberNotifier $notifier): RedirectResponse
    {
        $data = $this->validateIncident($request, requireServices: false);

        DB::transaction(function () use ($data, $incident): void {
            if (filled($data['impact'] ?? null)) {
                $incident->impact = $data['impact'];
            }

            $incident->applyStatus($data['status']);
            $incident->save();
            $incident->updates()->create([
                'body' => $data['body'],
                'status' => $data['status'],
            ]);
        });

        $notifier->incident($incident->fresh(), $data['body']);

        return redirect()
            ->route('admin.incidents.show', $incident)
            ->with('status', 'Update published.');
    }

    public function resolve(Incident $incident, SubscriberNotifier $notifier): RedirectResponse
    {
        if (! $incident->isOpen()) {
            return redirect()->route('admin.incidents.index');
        }

        $message = 'This incident has been resolved.';

        DB::transaction(function () use ($incident, $message): void {
            $incident->applyStatus('resolved');
            $incident->save();
            $incident->updates()->create([
                'body' => $message,
                'status' => 'resolved',
            ]);
        });

        $notifier->incident($incident->fresh(), $message);

        return redirect()
            ->route('admin.incidents.index')
            ->with('status', 'Incident resolved.');
    }

    private function validateIncident(Request $request, bool $requireServices): array
    {
        $rules = [
            'title' => [$requireServices ? 'required' : 'sometimes', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
            'status' => ['required', Rule::in(array_keys(StatusState::INCIDENT_STATUS))],
            'impact' => [$requireServices ? 'required' : 'nullable', Rule::in(array_keys(StatusState::IMPACTS))],
        ];

        if ($requireServices) {
            $rules['services'] = ['required', 'array', 'min:1'];
            $rules['services.*'] = ['integer', 'exists:services,id'];
        }

        return $request->validate($rules);
    }
}
