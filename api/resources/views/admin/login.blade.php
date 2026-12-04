<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff sign in · CareConnect</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #faf7f0; margin: 0; display: grid; place-items: center; min-height: 100vh; }
        form { background: #fff; padding: 2rem; border-radius: 12px; width: 22rem; box-shadow: 0 1px 8px rgba(0,0,0,.08); }
        h1 { font-size: 1.4rem; margin: 0 0 1rem; }
        label { display: block; margin-top: 1rem; font-size: .9rem; }
        input { width: 100%; padding: .6rem; margin-top: .25rem; box-sizing: border-box; border: 1px solid #ccc; border-radius: 8px; }
        button { margin-top: 1.5rem; width: 100%; padding: .7rem; background: #005c55; color: #fff; border: 0; border-radius: 999px; font-size: 1rem; cursor: pointer; }
        .error { color: #b3261e; font-size: .85rem; margin-top: .5rem; }
    </style>
</head>
<body>
    <form method="POST" action="/admin/login">
        @csrf
        <h1>Staff sign in</h1>
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
        <button type="submit">Sign in</button>
    </form>
</body>
</html>