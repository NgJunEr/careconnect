@extends('admin.layout')

@section('title', 'Patient')

@section('content')
    <p><a href="{{ route('admin.patients.index') }}">Back to patients</a></p>

    <h1>{{ $patient->name }}</h1>
    <p>Email: {{ $patient->email }}</p>
    <p>Phone: {{ $patient->phone ?? '-' }}</p>
    <p>Date of birth: {{ $patient->date_of_birth->format('d M Y') }}</p>
    <p>Mobile account: {{ $patient->is_active ? 'Active' : 'Locked' }}</p>

    <p><a href="{{ route('admin.patients.edit', $patient) }}">Edit details</a></p>
    <p><a href="{{ route('admin.appointments.create', $patient) }}">Book appointment</a></p>

    @if (auth('staff')->user()->hasRole(\App\Enums\Role::Clinician))
        <p><a href="{{ route('admin.medications.index', $patient) }}">Medications</a></p>
        <p><a href="{{ route('admin.health.index', $patient) }}">Health records</a></p>
    @endif

    @if (auth('staff')->user()->hasRole(\App\Enums\Role::Receptionist, \App\Enums\Role::Administrator))
        <form method="POST" action="{{ $patient->is_active ? route('admin.patients.lock', $patient) : route('admin.patients.unlock', $patient) }}">
            @csrf
            <button type="submit">{{ $patient->is_active ? 'Lock mobile account' : 'Unlock mobile account' }}</button>
        </form>
    @endif
@endsection