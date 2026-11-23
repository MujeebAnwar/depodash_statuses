<?php

namespace App\Services;

use App\Models\Check;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\Service;
use App\Models\ServiceDay;
use App\Models\ServiceGroup;
use App\Support\ServiceEvent;
use App\Support\StatusState;
use Illuminate\Support\Collection;

class StatusBoard
{
    public function home(): array
    {
        $groups = ServiceGroup::query()
            ->with(['services' => fn ($query) => $query->where('enabled', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $services = $groups->flatMap->services;
        $ids = $services->pluck('id');
        $windowStart = now()->startOfDay()->subDays(config('status.history_days') - 1);

        $days = ServiceDay::query()
            ->whereIn('service_id', $ids)
            ->where('day', '>=', $windowStart->toDateString())
            ->get()
            ->groupBy('service_id');

        $recentChecks = [];

        foreach ($ids as $id) {
            $recentChecks[$id] = Check::query()
                ->where('service_id', $id)
                ->orderByDesc('checked_at')
                ->orderByDesc('id')
                ->limit(2)
                ->get();
        }

        $openIncidents = Incident::query()
            ->with(['services', 'updates' => fn ($query) => $query->latest()])
            ->whereNull('resolved_at')
            ->where('status', '!=', 'resolved')
            ->latest('updated_at')
            ->get();

        $impactByService = [];

        foreach ($openIncidents as $incident) {
            foreach ($incident->services as $service) {
                $current = $impactByService[$service->id] ?? 'operational';
                $impactByService[$service->id] = StatusState::worse($current, $incident->impact);
            }
        }

        $presentedGroups = [];
        $states = [];

        foreach ($groups as $group) {
            $rows = [];

            foreach ($group->services as $service) {
                $row = $this->presentService(
                    $service,
                    $days->get($service->id, collect()),
                    $recentChecks[$service->id] ?? collect(),
                    $impactByService[$service->id] ?? 'operational',
                    $windowStart,
                );
                $states[] = $row['state'];
                $rows[] = $row;
            }

            $count = count($rows);
            $presentedGroups[] = [
                'name' => $group->name,
                'count_label' => $count === 1 ? '1 service' : $count.' services',
                'services' => $rows,
            ];
        }

        $known = array_values(array_filter($states, fn (string $state) => $state !== 'unknown'));
        $banner = $states !== [] && $known === [] ? 'unknown' : StatusState::banner($states);
        $end = now()->startOfDay();

        return [
            'state' => $banner,
            'title' => $banner === 'unknown' ? 'Waiting for the first check' : StatusState::BANNERS[$banner],
            'range' => config('status.history_days').'d '.$windowStart->format('M j, Y').' – '.$end->format('M j, Y'),
            'groups' => $presentedGroups,
            'incidents' => $openIncidents->map(function (Incident $incident) {
                $latest = $incident->updates->sortByDesc('created_at')->first();

                return [
                    'title' => $incident->title,
                    'body' => $latest?->body ?? $incident->body,
                    'impact' => $incident->impact,
                    'status' => $incident->status,
                    'status_label' => StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status,
                    'updated' => ($latest?->created_at ?? $incident->updated_at)->timezone(config('app.timezone'))->format('M j, Y, g:i A T'),
                    'url' => route('incidents.show', $incident),
                ];
            })->all(),
            'past' => $this->pastDays((int) config('status.past_days')),
        ];
    }

    public function pastDays(int $days): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $updates = IncidentUpdate::query()
            ->with('incident')
            ->where('created_at', '>=', $start)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy(fn (IncidentUpdate $update) => $update->created_at->toDateString());

        $rows = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = now()->startOfDay()->subDays($offset);
            $key = $date->toDateString();
            $items = ($updates[$key] ?? collect())->map(fn (IncidentUpdate $update) => $this->presentUpdate($update))->all();

            $rows[] = [
                'label' => $date->format('M j, Y'),
                'today' => $date->isToday(),
                'items' => $items,
            ];
        }

        return $rows;
    }

    public function presentUpdate(IncidentUpdate $update): array
    {
        return [
            'title' => $update->incident->title,
            'body' => $update->body,
            'status' => $update->status,
            'status_label' => StatusState::INCIDENT_STATUS[$update->status] ?? $update->status,
            'impact' => $update->incident->impact,
            'url' => route('incidents.show', $update->incident),
            'time' => $update->created_at->timezone(config('app.timezone'))->format('g:i A T'),
        ];
    }

    private function presentService(Service $service, Collection $days, Collection $checks, string $impact, $windowStart): array
    {
        $probe = $this->probeState($service, $checks);
        $state = $probe === 'unknown'
            ? ($impact === 'operational' ? 'unknown' : $impact)
            : StatusState::worse($probe, $impact);

        $byDate = $days->keyBy(fn (ServiceDay $day) => $day->day->toDateString());
        $totalChecks = 0;
        $totalOks = 0;
        $bars = [];
        $cursor = $windowStart->copy();
        $end = now()->startOfDay();

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $row = $byDate->get($key);
            $count = $row?->checks ?? 0;
            $oks = $row?->oks ?? 0;
            $totalChecks += $count;
            $totalOks += $oks;
            $percent = $count > 0 ? ($oks / $count) * 100 : null;
            $tone = $this->tone($percent, $count);
            $bars[] = [
                'tone' => $tone,
                'tip' => $cursor->format('M j, Y').' · '.($percent === null ? 'No data' : number_format($percent, 2).'% uptime'),
            ];
            $cursor->addDay();
        }

        $uptime = $totalChecks > 0 ? number_format(($totalOks / $totalChecks) * 100, 2).'% uptime' : 'No data';

        return [
            'name' => $service->name,
            'state' => $state,
            'label' => StatusState::LABELS[$state],
            'uptime_label' => $state === 'unknown' ? '' : $uptime,
            'days' => $bars,
        ];
    }

    private function probeState(Service $service, Collection $checks): string
    {
        $latest = $checks->first();

        if ($latest === null) {
            return 'unknown';
        }

        if ($service->kind === 'event' && $latest->checked_at->lt(now()->subMinutes((int) config('status.events.stale_minutes')))) {
            return 'major';
        }

        if (! $latest->ok) {
            if ($service->kind === 'event' && ServiceEvent::isBinary((string) $service->event)) {
                return 'major';
            }

            $previous = $checks->get(1);

            return $previous && ! $previous->ok ? 'major' : 'degraded';
        }

        if ($service->kind !== 'event') {
            $slow = (int) config('status.slow_ms');

            if ($latest->latency_ms !== null && $latest->latency_ms > $slow) {
                return 'degraded';
            }
        }

        return 'operational';
    }

    private function tone(?float $percent, int $checks): string
    {
        if ($checks === 0 || $percent === null) {
            return 'empty';
        }

        if ($percent >= 99) {
            return 'good';
        }

        if ($percent >= 95) {
            return 'warn';
        }

        if ($percent >= 90) {
            return 'partial';
        }

        return 'down';
    }
}
