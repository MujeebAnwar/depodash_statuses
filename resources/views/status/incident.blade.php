@extends('layouts.status')

@section('title', $incident->title)

@section('content')
    <article class="incident-detail">
        <p class="kicker">{{ $impactLabel }}</p>
        <h1>{{ $incident->title }}</h1>
        <p class="meta">
            <span class="pill">{{ $statusLabel }}</span>
            <span>Opened {{ $incident->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}</span>
        </p>
        @if ($incident->services->isNotEmpty())
            <p class="affected">Affected: {{ $incident->services->pluck('name')->join(', ') }}</p>
        @endif

        <ol class="timeline">
            @foreach ($incident->updates as $update)
                <li>
                    <p class="meta">
                        <span class="pill">{{ \App\Support\StatusState::INCIDENT_STATUS[$update->status] ?? $update->status }}</span>
                        {{ $update->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}
                    </p>
                    <p>{!! nl2br(e($update->body)) !!}</p>
                </li>
            @endforeach
        </ol>
    </article>
@endsection
