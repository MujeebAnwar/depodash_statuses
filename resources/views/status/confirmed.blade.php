@extends('layouts.status')

@section('title', 'Subscribed')

@section('content')
    <section class="banner">
        @include('partials.state-icon', ['state' => 'operational'])
        <h1>You are subscribed</h1>
        <p class="lede">Status updates will be sent to this email address.</p>
    </section>
@endsection
