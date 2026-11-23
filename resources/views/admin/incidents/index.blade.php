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

    <section class="panel">
        @forelse ($incidents as $incident)
            <article class="admin-row">
                <div>
                    <a href="{{ route('admin.incidents.show', $incident) }}">{{ $incident->title }}</a>
                    <p class="meta">
                        <span class="pill">{{ \App\Support\StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status }}</span>
                        <span>{{ \App\Support\StatusState::IMPACTS[$incident->impact] ?? $incident->impact }}</span>
                        <span>{{ $incident->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}</span>
                    </p>
                </div>
            </article>
        @empty
            <p class="empty">No incidents yet.</p>
        @endforelse
        {{ $incidents->links() }}
    </section>
@endsection
