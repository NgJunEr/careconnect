@extends('admin.layout')

@section('title', 'Health records')

@section('content')
    <p><a href="{{ route('admin.patients.show', $patient) }}">Back to patient</a></p>

    <h1>Health records: {{ $patient->name }}</h1>

    <h2>Allergies</h2>
    <table>
        <thead><tr><th>Substance</th><th>Reaction</th><th>Criticality</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($allergies as $allergy)
                <tr>
                    <td>{{ $allergy->substance }}</td>
                    <td>{{ $allergy->reaction ?? '-' }}</td>
                    <td>{{ ucfirst($allergy->criticality) }}</td>
                    <td>
                        {{ ucfirst($allergy->status) }}
                        @if ($allergy->status === 'active')
                            <form method="POST" action="{{ route('admin.health.allergies.inactivate', [$patient, $allergy]) }}">
                                @csrf
                                <button type="submit">Mark inactive</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No allergies recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
    <form method="POST" action="{{ route('admin.health.allergies.store', $patient) }}">
        @csrf
        <label>Substance <input type="text" name="substance" required maxlength="255"></label>
        <label>Reaction (optional) <input type="text" name="reaction" maxlength="255"></label>
        <label>Criticality
            <select name="criticality">
                <option value="low">Low</option>
                <option value="high">High</option>
            </select>
        </label>
        <button type="submit">Add allergy</button>
    </form>

    <h2>Conditions</h2>
    <table>
        <thead><tr><th>Condition</th><th>Since</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($conditions as $condition)
                <tr>
                    <td>{{ $condition->name }}</td>
                    <td>{{ $condition->onset_date?->format('d M Y') ?? '-' }}</td>
                    <td>
                        {{ ucfirst($condition->status) }}
                        @if ($condition->status === 'active')
                            <form method="POST" action="{{ route('admin.health.conditions.resolve', [$patient, $condition]) }}">
                                @csrf
                                <button type="submit">Mark resolved</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3">No conditions recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
    <form method="POST" action="{{ route('admin.health.conditions.store', $patient) }}">
        @csrf
        <label>Condition <input type="text" name="name" required maxlength="255"></label>
        <label>Since (optional) <input type="date" name="onset_date"></label>
        <button type="submit">Add condition</button>
    </form>

    <h2>Vital signs</h2>
    <table>
        <thead><tr><th>Measured</th><th>Type</th><th>Value</th></tr></thead>
        <tbody>
            @forelse ($vitals as $vital)
                <tr>
                    <td>{{ $vital->effective_at->timezone($timezone)->format('d M Y H:i') }}</td>
                    <td>{{ $vital->type->label() }}</td>
                    <td>{{ $vital->value }}{{ $vital->value_secondary ? '/'.$vital->value_secondary : '' }} {{ $vital->type->unit() }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No vital signs recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
    <form method="POST" action="{{ route('admin.health.vitals.store', $patient) }}">
        @csrf
        <label>Type
            <select name="type">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }} ({{ $type->unit() }})</option>
                @endforeach
            </select>
        </label>
        <label>Value (systolic for blood pressure) <input type="number" step="0.1" name="value" required></label>
        <label>Diastolic (blood pressure only) <input type="number" step="0.1" name="value_secondary"></label>
        <label>Measured at <input type="datetime-local" name="measured_at" required></label>
        <button type="submit">Record vital sign</button>
    </form>
@endsection