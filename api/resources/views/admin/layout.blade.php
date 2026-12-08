<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · CareConnect</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #faf9f6; margin: 0; padding: 2rem; }
        a { color: #005c55; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { text-align: left; padding: .6rem; border-bottom: 1px solid #e5e5e5; }
        form { margin: 1rem 0; }
        label { display: block; margin-bottom: .75rem; }
        input, select { display: block; padding: .5rem; margin-top: .25rem; min-width: 18rem; }
        button { padding: .5rem 1.2rem; background: #005c55; color: #fff; border: 0; border-radius: 999px; cursor: pointer; }
        .error { color: #b3261e; }
    </style>
</head>
<body>
    <p><a href="{{ route('admin.dashboard') }}">Dashboard</a> · <a href="{{ route('admin.appointments.index') }}">Appointments</a></p>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif
    @foreach ($errors->all() as $error)
        <p class="error" role="alert">{{ $error }}</p>
    @endforeach

    @yield('content')
</body>
</html>
