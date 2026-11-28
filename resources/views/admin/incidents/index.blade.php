@extends('layouts.status')

@section('title', 'Incidents')

@section('content')
    <section class="page-head admin-head">
        <div>
            <h1>Incidents</h1>
            <p>Post an update when a service is degraded, down, or in maintenance.</p>
        </div>
        <div class="admin-actions">
            <a class="btn-outline" href="{{ route('admin.subscribers.index') }}">Subscribers</a>
            <a class="btn-primary" href="{{ route('admin.incidents.create') }}">Report incident</a>
        </div>
    </section>

    <section class="panel table-panel">
        <div class="table-wrap">
            <table class="incident-table">
                <thead>
                    <tr>
                        <th scope="col">Incident</th>
                        <th scope="col">Status</th>
                        <th scope="col">Impact</th>
                        <th scope="col">Opened</th>
                        <th scope="col"><span class="visually-hidden">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incidents as $incident)
                        <tr>
                            <td><a href="{{ route('admin.incidents.show', $incident) }}">{{ $incident->title }}</a></td>
                            <td><span class="pill pill-{{ $incident->status }}">{{ \App\Support\StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status }}</span></td>
                            <td>{{ \App\Support\StatusState::IMPACTS[$incident->impact] ?? $incident->impact }}</td>
                            <td>{{ $incident->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}</td>
                            <td>
                                @if ($incident->isOpen())
                                    <form method="POST" action="{{ route('admin.incidents.resolve', $incident) }}">
                                        @csrf
                                        <button type="submit" class="btn-resolve btn-compact">Resolve</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty" colspan="5">No incidents yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $incidents->links() }}
    </section>
@endsection
