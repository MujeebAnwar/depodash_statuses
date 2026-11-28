@extends('layouts.status')

@section('title', $incident->title)

@section('content')
    <section class="page-head incident-head">
        <p class="kicker">{{ \App\Support\StatusState::IMPACTS[$incident->impact] ?? $incident->impact }}</p>
        <div class="title-row">
            <h1>{{ $incident->title }}</h1>
            <span class="pill pill-{{ $incident->status }}">{{ \App\Support\StatusState::INCIDENT_STATUS[$incident->status] ?? $incident->status }}</span>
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
    </section>

    <section class="panel table-panel">
        <div class="table-wrap">
            <table class="incident-table">
                <thead>
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">Status</th>
                        <th scope="col">Update</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($incident->updates as $update)
                        <tr>
                            <td>{{ $update->created_at->timezone(config('app.timezone'))->format('M j, Y, g:i A T') }}</td>
                            <td><span class="pill pill-{{ $update->status }}">{{ $statuses[$update->status] ?? $update->status }}</span></td>
                            <td>{!! nl2br(e($update->body)) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <form class="panel form-grid" method="POST" action="{{ route('admin.incidents.update', $incident) }}">
        @csrf
        <h2>Post an update</h2>
        <label for="body">Message</label>
        <textarea id="body" name="body" rows="5" required>{{ old('body') }}</textarea>
        @error('body') <p class="field-error">{{ $message }}</p> @enderror

        <label for="impact">Impact</label>
        <select id="impact" name="impact">
            <option value="" @selected(old('impact') === null || old('impact') === '')>Keep current impact</option>
            @foreach ($impacts as $value => $label)
                <option value="{{ $value }}" @selected(old('impact') === $value)>{{ $label }}</option>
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
