@extends('layouts.status')

@section('title', $board['title'])

@section('content')
    <section class="banner">
        @include('partials.state-icon', ['state' => $board['state']])
        <h1>{{ $board['title'] }}</h1>
    </section>

    @foreach ($board['incidents'] as $incident)
        <article class="incident-card">
            <div class="incident-title">
                <span class="dot state-{{ $incident['impact'] }}" aria-hidden="true"></span>
                <a href="{{ $incident['url'] }}">{{ $incident['title'] }}</a>
            </div>
            <p>{!! nl2br(e($incident['body'])) !!}</p>
            <p class="meta">
                <span class="pill pill-{{ $incident['status'] }}">{{ $incident['status_label'] }}</span>
                <span>Updated {{ $incident['updated'] }}</span>
            </p>
        </article>
    @endforeach

    <section class="panel">
        <header class="panel-head">
            <h2>System Status</h2>
            <p class="range">{{ $board['range'] }}</p>
        </header>

        @forelse ($board['groups'] as $group)
            <div class="group" data-group>
                <button type="button" class="group-toggle" aria-expanded="true">
                    <span>{{ $group['name'] }} <em>{{ $group['count_label'] }}</em></span>
                    <span class="chevron" aria-hidden="true"></span>
                </button>
                <div class="group-body">
                    @foreach ($group['services'] as $service)
                        <article class="service">
                            <div class="service-row">
                                <h3>{{ $service['name'] }}</h3>
                                <p class="service-meta">
                                    <span class="uptime">{{ $service['uptime_label'] }}</span>
                                    <span class="state-label state-{{ $service['state'] }}">
                                        <span class="dot state-{{ $service['state'] }}" aria-hidden="true"></span>
                                        {{ $service['label'] }}
                                    </span>
                                </p>
                            </div>
                            <div class="bars" role="img" aria-label="90 day uptime for {{ $service['name'] }}">
                                @foreach ($service['days'] as $day)
                                    <span class="bar {{ $day['tone'] }}" data-tip="{{ $day['tip'] }}"></span>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="empty">No services are configured.</p>
        @endforelse

        <ul class="legend">
            <li><i class="swatch good"></i> Operational</li>
            <li><i class="swatch warn"></i> Degraded</li>
            <li><i class="swatch partial"></i> Partial outage</li>
            <li><i class="swatch down"></i> Major outage</li>
            <li><i class="swatch maintenance"></i> Maintenance</li>
        </ul>
    </section>

    <section class="history-block">
        <h2>Past Incidents</h2>
        @foreach ($board['past'] as $day)
            <article class="day">
                <h3>{{ $day['label'] }}</h3>
                @forelse ($day['items'] as $item)
                    <div class="day-item">
                        <a href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                        <p>{!! nl2br(e($item['body'])) !!}</p>
                        <p class="meta"><span class="pill pill-{{ $item['status'] }}">{{ $item['status_label'] }}</span> {{ $item['time'] }}</p>
                    </div>
                @empty
                    <p class="empty">{{ $day['today'] ? 'No incidents reported today.' : 'No incidents reported.' }}</p>
                @endforelse
            </article>
        @endforeach
    </section>
@endsection
