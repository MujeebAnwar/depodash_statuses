@extends('layouts.status')

@section('title', 'Subscribers')

@section('content')
    <section class="page-head">
        <h1>Subscribers</h1>
        <p><a href="{{ route('admin.incidents.index') }}">Back to incidents</a></p>
    </section>

    <section class="panel">
        @forelse ($subscribers as $subscriber)
            <article class="admin-row">
                <div>
                    <strong>{{ $subscriber->email }}</strong>
                    <p class="meta">
                        @if ($subscriber->isActive())
                            <span class="pill pill-confirmed">Confirmed</span>
                        @elseif ($subscriber->unsubscribed_at)
                            <span class="pill pill-unsubscribed">Unsubscribed</span>
                        @else
                            <span class="pill pill-pending">Pending</span>
                        @endif
                        <span>{{ $subscriber->created_at->timezone(config('app.timezone'))->format('M j, Y') }}</span>
                    </p>
                </div>
            </article>
        @empty
            <p class="empty">No subscribers yet.</p>
        @endforelse
        {{ $subscribers->links() }}
    </section>
@endsection
