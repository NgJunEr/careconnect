@extends('admin.layout')

@section('title', $patient->exists ? 'Edit patient' : 'Register patient')

@section('content')
    <h1>{{ $patient->exists ? 'Edit patient' : 'Register patient' }}</h1>

    <form method="POST" action="{{ $patient->exists ? route('admin.patients.update', $patient) : route('admin.patients.store') }}">
        @csrf
        @if ($patient->exists)
            @method('PUT')
        @endif

        <label>Full name
            <input type="text" name="name" required maxlength="255" value="{{ old('name', $patient->name) }}">
        </label>
        <label>Email
            <input type="email" name="email" required maxlength="255" value="{{ old('email', $patient->email) }}">
        </label>
        <label>Phone (optional)
            <input type="text" name="phone" maxlength="30" value="{{ old('phone', $patient->phone) }}">
        </label>
        <label>Date of birth
            <input type="date" name="date_of_birth" required value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}">
        </label>

        @unless ($patient->exists)
            <label>Temporary password (at least 12 characters)
                <input type="password" name="password" required minlength="12" autocomplete="new-password">
            </label>
        @endunless

        <button type="submit">{{ $patient->exists ? 'Save changes' : 'Register patient' }}</button>
        <a href="{{ $patient->exists ? route('admin.patients.show', $patient) : route('admin.patients.index') }}">Cancel</a>
    </form>
@endsection