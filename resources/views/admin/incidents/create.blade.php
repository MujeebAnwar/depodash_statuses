@extends('layouts.status')

@section('title', 'Report incident')

@section('content')
    <section class="page-head">
        <h1>Report incident</h1>
        <p><a href="{{ route('admin.incidents.index') }}">Back to incidents</a></p>
    </section>

    <form class="panel form-grid" method="POST" action="{{ route('admin.incidents.store') }}">
        @csrf
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title') }}" required maxlength="160">
        @error('title') <p class="field-error">{{ $message }}</p> @enderror

        <label for="body">Message</label>
        <textarea id="body" name="body" rows="5" required>{{ old('body') }}</textarea>
        @error('body') <p class="field-error">{{ $message }}</p> @enderror

        <label for="impact">Impact</label>
        <select id="impact" name="impact" required>
            @foreach ($impacts as $value => $label)
                <option value="{{ $value }}" @selected(old('impact') === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <label for="status">Status</label>
        <select id="status" name="status" required>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', 'investigating') === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <fieldset>
            <legend>Affected services</legend>
            @foreach ($groups as $group)
                @continue($group->services->isEmpty())
                <p class="group-label">{{ $group->name }}</p>
                @foreach ($group->services as $service)
                    <label class="check">
                        <input type="checkbox" name="services[]" value="{{ $service->id }}" @checked(in_array($service->id, old('services', [])))>
                        {{ $service->name }}
                    </label>
                @endforeach
            @endforeach
            @error('services') <p class="field-error">{{ $message }}</p> @enderror
        </fieldset>

        <button type="submit" class="btn-primary">Publish</button>
    </form>
@endsection
