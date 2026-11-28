@extends('mail.layout')

@section('title', $incident->title.' | OmniRecord')

@section('content')
    @php
        $statusLabel = \App\Support\StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status;
        $impactLabel = \App\Support\StatusState::IMPACTS[$incident->impact] ?? $incident->impact;
        $pill = [
            'investigating' => 'color:#8a6408;background:#fff6d8;border:1px solid #f0d48a;',
            'identified' => 'color:#9a3d0c;background:#ffefe6;border:1px solid #f7c4a8;',
            'monitoring' => 'color:#1d4e89;background:#e8f0fb;border:1px solid #b9d0f0;',
            'resolved' => 'color:#1d6b32;background:#e7f6eb;border:1px solid #b7e0c2;',
        ][$incident->status] ?? 'color:#1a365d;background:#fafaf8;border:1px solid #e2e2dc;';
    @endphp

    <p style="margin:18px 0 8px;color:#4b5261;font-size:12px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;">{{ $impactLabel }}</p>
    <h1 style="margin:0 0 12px;color:#1a365d;font-size:28px;line-height:1.25;font-weight:700;">{{ $incident->title }}</h1>
    <p style="margin:0 0 16px;">
        <span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;{{ $pill }}">{{ $statusLabel }}</span>
    </p>
    <p style="margin:0 0 16px;">{!! nl2br(e($messageBody)) !!}</p>
    @if ($incident->services->isNotEmpty())
        <p style="margin:0 0 8px;color:#4b5261;font-size:14px;">Affected:</p>
        <p style="margin:0 0 8px;">
            @foreach ($incident->services as $service)
                <span style="display:inline-block;margin:0 6px 6px 0;padding:2px 10px;border:1px solid #e2e2dc;border-radius:999px;background:#fafaf8;color:#1a365d;font-size:12px;font-weight:600;">{{ $service->name }}</span>
            @endforeach
        </p>
    @endif
    @include('mail.partials.button', ['url' => route('incidents.show', $incident), 'label' => 'View this incident'])
    <p style="margin:18px 0 0;color:#676c7a;font-size:13px;"><a href="{{ $unsubscribeUrl }}" style="color:#676c7a;">Unsubscribe</a></p>
@endsection
