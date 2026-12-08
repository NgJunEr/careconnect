@extends('admin.layout')

@section('title', 'Appointments')

@section('content')
    @php($timezone = config('app.clinic_timezone'))

    <h1>Appointments</h1>
    <p>Times are shown in {{ $timezone }}.</p>

    @foreach ($sections as $heading => $appointments)
        <h2>{{ $heading }}</h2>

        @if ($appointments->isEmpty())
            <p>Nothing here.</p>
        @else
            <table>
                <thead>
                    <tr><th>Time</th><th>Patient</th><th>Clinician</th><th>Reason</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        <tr>
                            <td>{{ ($appointment->start_at ?? $appointment->requested_start)?->copy()->setTimezone($timezone)->format('D, d M Y H:i') }}</td>
                            <td>{{ $appointment->patient->name }}</td>
                            <td>{{ $appointment->practitioner?->name ?? 'Not assigned' }}</td>
                            <td>{{ $appointment->reason }}</td>
                            <td><a href="{{ route('admin.appointments.show', $appointment) }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
@endsection
