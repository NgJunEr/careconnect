@extends('admin.layout')

@section('title', 'Medications')

@section('content')
    <p><a href="{{ route('admin.patients.show', $patient) }}">Back to patient</a></p>

    <h1>Medications: {{ $patient->name }}</h1>

    <table>
        <thead>
            <tr><th>Medication</th><th>Directions</th><th>Times</th><th>Start</th><th>Prescriber</th><th>Status</th></tr>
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
                <tr><td colspan="6">No medications recorded.</td></tr>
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