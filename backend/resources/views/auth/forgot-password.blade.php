<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password · {{ config('app.name', 'School Management') }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;min-height:100vh;display:grid;place-items:center}
        main{background:#fff;width:min(420px,calc(100% - 40px));padding:32px;border:1px solid #e5e7eb;border-radius:14px;box-sizing:border-box}
        h1{margin:0 0 8px;font-size:25px}p{color:#64748b;line-height:1.5}
        label{display:block;font-weight:600;margin:18px 0 7px}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:7px;font-size:16px}
        button{width:100%;margin-top:22px;padding:13px;background:#172554;color:white;border:0;border-radius:7px;font-size:16px;cursor:pointer}
        a{color:#1d4ed8}.error{color:#b91c1c;font-size:14px}.status{background:#ecfdf5;padding:10px;border-radius:7px;color:#166534}
    </style>
</head>
<body>
<main>
    <h1>Forgot your password?</h1>
    <p>Enter your account email address. If it belongs to an account, we will send a secure password-reset link.</p>
    @if (session('status'))<p class="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <button type="submit">Send reset link</button>
    </form>
    <p><a href="{{ route('login') }}">Back to sign in</a></p>
</main>
</body>
</html>
