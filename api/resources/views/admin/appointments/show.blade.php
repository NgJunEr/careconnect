@extends('admin.layout')

@section('title', 'Appointment')

@section('content')
    @php($timezone = config('app.clinic_timezone'))
    @php($local = fn ($time) => $time?->copy()->setTimezone($timezone))

    <h1>Appointment for {{ $appointment->patient->name }}</h1>
    <p>Status: <strong>{{ $appointment->status->value }}</strong></p>
    <p>Requested: {{ $local($appointment->requested_start)?->format('D, d M Y H:i') ?? '-' }}</p>
    <p>Booked: {{ $local($appointment->start_at)?->format('D, d M Y H:i') ?? '-' }} ({{ $timezone }})</p>
    <p>Clinician: {{ $appointment->practitioner?->name ?? 'Not assigned' }}</p>
    <p>Reason: {{ $appointment->reason }}</p>
    @if ($appointment->cancellation_reason)
        <p>Cancellation reason: {{ $appointment->cancellation_reason }}</p>
    @endif

    @if ($appointment->status->isOpen())
        @php($booked = $appointment->status === \App\Enums\AppointmentStatus::Booked)

        <h2>{{ $booked ? 'Reschedule' : 'Confirm' }}</h2>
        <form method="POST" action="{{ route('admin.appointments.confirm', $appointment) }}">
            @csrf
            <label>Date and time
                <input type="datetime-local" name="start_at" required
                    value="{{ old('start_at', $local($appointment->start_at ?? $appointment->requested_start)?->format('Y-m-d\TH:i')) }}">
            </label>
            <label>Clinician
                <select name="practitioner_id" required>
                    <option value="">Choose a clinician</option>
                    @foreach ($clinicians as $clinician)
                        <option value="{{ $clinician->id }}" @selected(old('practitioner_id', $appointment->practitioner_id) == $clinician->id)>{{ $clinician->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">{{ $booked ? 'Reschedule' : 'Confirm booking' }}</button>
        </form>

        <h2>{{ $booked ? 'Cancel' : 'Decline' }}</h2>
        <form method="POST" action="{{ route('admin.appointments.cancel', $appointment) }}">
            @csrf
            <label>Reason (the patient will see this)
                <input type="text" name="cancellation_reason" maxlength="500" required value="{{ old('cancellation_reason') }}">
            </label>
            <button type="submit">{{ $booked ? 'Cancel appointment' : 'Decline request' }}</button>
        </form>

        @if ($booked && $appointment->start_at?->isPast())
            <h2>Outcome</h2>
            <form method="POST" action="{{ route('admin.appointments.fulfilled', $appointment) }}">
                @csrf
                <button type="submit">Mark fulfilled</button>
            </form>
            <form method="POST" action="{{ route('admin.appointments.noshow', $appointment) }}">
                @csrf
                <button type="submit">Mark no-show</button>
            </form>
        @endif
    @endif
@endsection
