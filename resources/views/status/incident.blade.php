@extends('layouts.status')

@section('title', $incident->title)

@section('content')
    <article class="incident-detail">
        <p class="kicker">{{ $impactLabel }}</p>
        <div class="title-row">
            <h1>{{ $incident->title }}</h1>
            <span class="pill pill-{{ $incident->status }}">{{ $statusLabel }}</span>
            <p class="meta">Opened {{ $incident->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}</p>
            @if ($incident->services->isNotEmpty())
                <p class="affected">
                    <span>Affected:</span>
                    @foreach ($incident->services as $service)
                        <span class="pill">{{ $service->name }}</span>
                    @endforeach
                </p>
            @endif
        </div>

        <ol class="timeline">
            @foreach ($incident->updates as $update)
                <li>
                    <p class="meta">
                        <span class="pill pill-{{ $update->status }}">{{ \App\Support\StatusState::INCIDENT_STATUS[$update->status] ?? $update->status }}</span>
                        {{ $update->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}
                    </p>
                    <p>{!! nl2br(e($update->body)) !!}</p>
                </li>
            @endforeach
        </ol>
    </article>
@endsection
