{{ $incident->title }}
{{ \App\Support\StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status }}
{{ \App\Support\StatusState::IMPACTS[$incident->impact] ?? $incident->impact }}

{{ $messageBody }}

@if ($incident->services->isNotEmpty())
Affected: {{ $incident->services->pluck('name')->join(', ') }}

@endif
View this incident: {{ route('incidents.show', $incident) }}
Unsubscribe: {{ $unsubscribeUrl }}
