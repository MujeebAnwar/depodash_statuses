@extends('mail.layout')

@section('title', 'Subscribe to updates | OmniRecord')

@section('content')
    <h1 style="margin:18px 0 8px;color:#1a365d;font-size:28px;line-height:1.25;font-weight:700;">Subscribe to updates</h1>
    <p style="margin:0 0 8px;color:#4b5261;">Get an email when a status update is posted.</p>
    <p style="margin:0;">Confirm that {{ $subscriber->email }} should receive OmniRecord status updates.</p>
    @include('mail.partials.button', ['url' => $confirmUrl, 'label' => 'Confirm subscription'])
    <p style="margin:18px 0 0;color:#676c7a;font-size:13px;">If you did not request this, you can ignore this email. The link expires in 7 days.</p>
@endsection
