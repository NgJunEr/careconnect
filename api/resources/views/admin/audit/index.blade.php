@extends('admin.layout')

@section('title', 'Audit log')

@section('content')
    @php($timezone = config('app.clinic_timezone'))

    <h1>Audit log</h1>
    <p>Times are shown in {{ $timezone }}.</p>

    <form method="GET" action="{{ route('admin.audit.index') }}">
        <label>User type
            <select name="actor_type">
                <option value="">Any</option>
                @foreach (['patient', 'staff'] as $type)
                    <option value="{{ $type }}" @selected(($filters['actor_type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </label>
        <label>User ID
            <input type="number" name="actor_id" value="{{ $filters['actor_id'] ?? '' }}">
        </label>
        <label>Patient ID
            <input type="number" name="patient_id" value="{{ $filters['patient_id'] ?? '' }}">
        </label>
        <label>Action
            <select name="action">
                <option value="">Any</option>
                @foreach (['read', 'create', 'update', 'login', 'logout'] as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </label>
        <label>Date
            <input type="date" name="date" value="{{ $filters['date'] ?? '' }}">
        </label>
        <button type="submit">Filter</button>
        <a href="{{ route('admin.audit.index') }}">Clear</a>
    </form>

    @if ($entries->isEmpty())
        <p>No entries found.</p>
    @else
        <table>
            <thead>
                <tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>Patient</th><th>Outcome</th></tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td>{{ $entry->created_at->copy()->setTimezone($timezone)->format('d M Y H:i:s') }}</td>
                        <td>{{ $entry->actor_type }} #{{ $entry->actor_id }} {{ $entry->actor_role ? '('.$entry->actor_role.')' : '' }}</td>
                        <td>{{ $entry->action }}</td>
                        <td>{{ $entry->resource_type }} {{ $entry->resource_id ? '#'.$entry->resource_id : '(list)' }}</td>
                        <td>{{ $entry->patient_id ? '#'.$entry->patient_id : '-' }}</td>
                        <td>{{ $entry->outcome }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p>
            @if ($entries->previousPageUrl())
                <a href="{{ $entries->previousPageUrl() }}">Newer</a>
            @endif
            @if ($entries->nextPageUrl())
                <a href="{{ $entries->nextPageUrl() }}">Older</a>
            @endif
        </p>
    @endif
@endsection