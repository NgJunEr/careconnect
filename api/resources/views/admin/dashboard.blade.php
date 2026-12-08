<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Dashboard · CareConnect</title>
</head>
<body style="font-family: system-ui, sans-serif; background: #faf7f0; padding: 2rem;">
    <h1>Dashboard</h1>
    <p>Signed in as {{ auth('staff')->user()->name }} ({{ auth('staff')->user()->role->value }})</p>
    <p><a href="{{ route('admin.appointments.index') }}">Appointments</a></p>
    <form method="POST" action="/admin/logout">
        @csrf
        <button type="submit">Sign out</button>
    </form>
</body>
</html>