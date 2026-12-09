@extends('admin.layout')

@section('title', 'Staff accounts')

@section('content')
    <h1>Staff accounts</h1>

    <table>
        <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>
        </thead>
        <tbody>
            @foreach ($accounts as $account)
                <tr>
                    <td>{{ $account->name }}</td>
                    <td>{{ $account->email }}</td>
                    @if ($account->is(auth('staff')->user()))
                        <td>{{ ucfirst($account->role->value) }} (you)</td>
                        <td>Active</td>
                    @else
                        <td>
                            <form method="POST" action="{{ route('admin.staff.role', $account) }}">
                                @csrf
                                <select name="role">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->value }}" @selected($account->role === $role)>{{ ucfirst($role->value) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit">Save</button>
                            </form>
                        </td>
                        <td>
                            {{ $account->is_active ? 'Active' : 'Deactivated' }}
                            <form method="POST" action="{{ $account->is_active ? route('admin.staff.deactivate', $account) : route('admin.staff.activate', $account) }}">
                                @csrf
                                <button type="submit">{{ $account->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Add staff</h2>
    <form method="POST" action="{{ route('admin.staff.store') }}">
        @csrf
        <label>Full name
            <input type="text" name="name" required maxlength="255" value="{{ old('name') }}">
        </label>
        <label>Email
            <input type="email" name="email" required maxlength="255" value="{{ old('email') }}">
        </label>
        <label>Role
            <select name="role">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ ucfirst($role->value) }}</option>
                @endforeach
            </select>
        </label>
        <label>Temporary password (at least 12 characters)
            <input type="password" name="password" required minlength="12" autocomplete="new-password">
        </label>
        <button type="submit">Add staff</button>
    </form>
@endsection