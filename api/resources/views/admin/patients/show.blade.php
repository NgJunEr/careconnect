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
@endsection