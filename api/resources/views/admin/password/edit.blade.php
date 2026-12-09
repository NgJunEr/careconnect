@extends('admin.layout')

@section('title', 'Change password')

@section('content')
    <h1>Change password</h1>

    <form method="POST" action="{{ route('admin.password.update') }}">
        @csrf
        @method('PUT')

        <label>Current password
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>New password (at least 12 characters)
            <input type="password" name="password" required minlength="12" autocomplete="new-password">
        </label>
        <label>Repeat the new password
            <input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password">
        </label>

        <button type="submit">Change password</button>
    </form>
@endsection