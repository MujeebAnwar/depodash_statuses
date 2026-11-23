@extends('layouts.status')

@section('title', $incident->title)

@section('content')
    <section class="page-head">
        <p class="kicker">{{ \App\Support\StatusState::IMPACTS[$incident->impact] ?? $incident->impact }}</p>
        <h1>{{ $incident->title }}</h1>
        <p class="affected">Affected: {{ $incident->services->pluck('name')->join(', ') }}</p>
    </section>

    <ol class="timeline panel">
        @foreach ($incident->updates as $update)
            <li>
                <p class="meta">
                    <span class="pill">{{ $statuses[$update->status] ?? $update->status }}</span>
                    {{ $update->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}
                </p>
                <p>{!! nl2br(e($update->body)) !!}</p>
            </li>
        @endforeach
    </ol>

    <form class="panel form-grid" method="POST" action="{{ route('admin.incidents.update', $incident) }}">
        @csrf
        <h2>Post an update</h2>
        <label for="body">Message</label>
        <textarea id="body" name="body" rows="5" required>{{ old('body') }}</textarea>
        @error('body') <p class="field-error">{{ $message }}</p> @enderror

        <label for="impact">Impact</label>
        <select id="impact" name="impact" required>
            @foreach ($impacts as $value => $label)
                <option value="{{ $value }}" @selected(old('impact', $incident->impact) === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <label for="status">Status</label>
        <select id="status" name="status" required>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $incident->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn-primary">Publish update</button>
    </form>
@endsection
