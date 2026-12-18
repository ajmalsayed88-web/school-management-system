<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choose a new password · {{ config('app.name', 'School Management') }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;min-height:100vh;display:grid;place-items:center}
        main{background:#fff;width:min(420px,calc(100% - 40px));padding:32px;border:1px solid #e5e7eb;border-radius:14px;box-sizing:border-box}
        h1{margin:0 0 8px;font-size:25px}p{color:#64748b;line-height:1.5}
        label{display:block;font-weight:600;margin:18px 0 7px}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:7px;font-size:16px}
        button{width:100%;margin-top:22px;padding:13px;background:#172554;color:white;border:0;border-radius:7px;font-size:16px;cursor:pointer}
        .error{color:#b91c1c;font-size:14px}
    </style>
</head>
<body>
<main>
    <h1>Choose a new password</h1>
    <p>Use a strong password you do not use on another website.</p>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <button type="submit">Update password</button>
    </form>
</main>
</body>
</html>
