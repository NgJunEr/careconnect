<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Dashboard · CareConnect</title>
</head>
<body style="font-family: system-ui, sans-serif; background: #faf7f0; padding: 2rem;">
    <h1>Dashboard</h1>
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif
    <p>Signed in as {{ auth('staff')->user()->name }} ({{ auth('staff')->user()->role->value }})</p>
    <p><a href="{{ route('admin.appointments.index') }}">Appointments</a></p>
    <p><a href="{{ route('admin.patients.index') }}">Patients</a></p>
    @if (auth('staff')->user()->hasRole(\App\Enums\Role::Administrator))
        <p><a href="{{ route('admin.staff.index') }}">Staff accounts</a></p>
        <p><a href="{{ route('admin.audit.index') }}">Audit log</a></p>
    @endif
    <p><a href="{{ route('admin.password.edit') }}">Change password</a></p>
    <form method="POST" action="/admin/logout">
        @csrf
        <button type="submit">Sign out</button>
    </form>
</body>
</html>