<!DOCTYPE html>
<html>
<body style="font-family: Montserrat, Arial, sans-serif; color: #14171f; line-height: 1.5;">
    <p style="color: #1a365d; font-weight: 700; font-size: 20px;">{{ $incident->title }}</p>
    <p>{{ \App\Support\StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status }}</p>
    <p>{!! nl2br(e($messageBody)) !!}</p>
    <p><a href="{{ route('incidents.show', $incident) }}">View this incident</a></p>
    <p style="color: #4b5261;"><a href="{{ $unsubscribeUrl }}">Unsubscribe</a></p>
</body>
</html>
