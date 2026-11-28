@extends('layouts.status')

@section('title', 'History')

@section('content')
    <section class="page-head">
        <h1>Incident history</h1>
        <p>Updates posted for OmniRecord services.</p>
    </section>

    <section class="history-block">
        @forelse ($incidents as $incident)
            <article class="day">
                <h3>{{ $incident->created_at->timezone(config('app.timezone'))->format('M j, Y') }}</h3>
                <div class="day-item">
                    <a href="{{ route('incidents.show', $incident) }}">{{ $incident->title }}</a>
                    <p>{!! nl2br(e($incident->body)) !!}</p>
                    <p class="meta">
                        <span class="pill pill-{{ $incident->status }}">{{ \App\Support\StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status }}</span>
                        {{ $incident->created_at->timezone(config('app.timezone'))->format('g:i A T') }}
                    </p>
                </div>
            </article>
        @empty
            <p class="empty">No incidents reported.</p>
        @endforelse

        {{ $incidents->links() }}
    </section>
@endsection
