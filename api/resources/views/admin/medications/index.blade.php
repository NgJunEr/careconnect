@extends('admin.layout')

@section('title', 'Medications')

@section('content')
    <p><a href="{{ route('admin.patients.show', $patient) }}">Back to patient</a></p>

    <h1>Medications: {{ $patient->name }}</h1>

    <table>
        <thead>
            <tr><th>Medication</th><th>Directions</th><th>Times</th><th>Start</th><th>Prescriber</th><th>Taken, last 7 days</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse ($medications as $medication)
                <tr>
                    <td>{{ $medication->name }}</td>
                    <td>{{ $medication->dosage_text }}</td>
                    <td>{{ implode(', ', $medication->dose_times) }}</td>
                    <td>{{ $medication->start_date->format('d M Y') }}</td>
                    <td>{{ $medication->prescriber?->name ?? '-' }}</td>
                    <td>
                        @if ($adherence[$medication->id]['scheduled'] !== null)
                            {{ $adherence[$medication->id]['taken'] }} of {{ $adherence[$medication->id]['scheduled'] }}
                        @else
                            {{ $adherence[$medication->id]['taken'] }}
                        @endif
                    </td>
                    <td>
                        {{ ucfirst($medication->status->value) }}
                        @if ($medication->status === \App\Enums\MedicationStatus::Active)
                            <form method="POST" action="{{ route('admin.medications.stop', [$patient, $medication]) }}">
                                @csrf
                                <button type="submit">Stop</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No medications recorded.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Recent doses</h2>
    <p>Doses the patient marked as taken in the app, last 7 days.</p>
    <table>
        <thead>
            <tr><th>Day</th><th>Scheduled</th><th>Medication</th></tr>
        </thead>
        <tbody>
            @forelse ($recent as $dose)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($dose->scheduled_date)->format('d M Y') }}</td>
                    <td>{{ $dose->scheduled_time }}</td>
                    <td>{{ $dose->medication->name }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No doses marked yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Add medication</h2>
    <form method="POST" action="{{ route('admin.medications.store', $patient) }}">
        @csrf
        <label>Name and strength
            <input type="text" name="name" required maxlength="255" value="{{ old('name') }}">
        </label>
        <label>Directions
            <input type="text" name="dosage_text" required maxlength="500" value="{{ old('dosage_text') }}">
        </label>
        @for ($i = 0; $i < 3; $i++)
            <label>Dose time {{ $i + 1 }}{{ $i > 0 ? ' (optional)' : '' }}
                <input type="time" name="dose_times[]" value="{{ old('dose_times.'.$i) }}">
            </label>
        @endfor
        <label>Start date
            <input type="date" name="start_date" required value="{{ old('start_date', $today) }}">
        </label>
        <button type="submit">Add medication</button>
    </form>
@endsection