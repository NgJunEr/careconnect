@extends('admin.layout')

@section('title', 'Book appointment')

@section('content')
    <p><a href="{{ route('admin.patients.show', $patient) }}">Back to patient</a></p>

    <h1>Book appointment for {{ $patient->name }}</h1>
    <p>Times are entered in {{ config('app.clinic_timezone') }}.</p>

    <form method="POST" action="{{ route('admin.appointments.store', $patient) }}">
        @csrf
        <label>Date and time
            <input type="datetime-local" name="start_at" required value="{{ old('start_at') }}">
        </label>
        <label>Clinician
            <select name="practitioner_id" required>
                <option value="">Choose a clinician</option>
                @foreach ($clinicians as $clinician)
                    <option value="{{ $clinician->id }}" @selected(old('practitioner_id') == $clinician->id)>{{ $clinician->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Reason (the patient will see this)
            <input type="text" name="reason" required maxlength="500" value="{{ old('reason') }}">
        </label>
        <button type="submit">Book appointment</button>
    </form>
@endsection