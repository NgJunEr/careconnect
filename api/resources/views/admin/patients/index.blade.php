@extends('admin.layout')

@section('title', 'Patients')

@section('content')
    <h1>Patients</h1>

    <p><a href="{{ route('admin.patients.create') }}">Register patient</a></p>

    <form method="POST" action="{{ route('admin.patients.search') }}">
        @csrf
        <label>Search by name or email
            <input type="text" name="term" value="{{ $term }}" maxlength="100">
        </label>
        <button type="submit">Search</button>
        <a href="{{ route('admin.patients.index') }}">Clear</a>
    </form>

    @if ($patients->isEmpty())
        <p>No patients found.</p>
    @else
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Date of birth</th><th>Mobile account</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($patients as $patient)
                    <tr>
                        <td>{{ $patient->name }}</td>
                        <td>{{ $patient->email }}</td>
                        <td>{{ $patient->date_of_birth->format('d M Y') }}</td>
                        <td>{{ $patient->is_active ? 'Active' : 'Locked' }}</td>
                        <td><a href="{{ route('admin.patients.show', $patient) }}">Open</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p>Showing up to 50 patients. Search to narrow the list.</p>
    @endif
@endsection