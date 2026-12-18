<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify email · {{ config('app.name', 'School Management') }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;min-height:100vh;display:grid;place-items:center}
        main{background:#fff;width:min(460px,calc(100% - 40px));padding:32px;border:1px solid #e5e7eb;border-radius:14px;box-sizing:border-box}
        h1{margin:0 0 8px;font-size:25px}p{color:#64748b;line-height:1.5}
        button{width:100%;margin-top:18px;padding:13px;background:#172554;color:white;border:0;border-radius:7px;font-size:16px;cursor:pointer}
        .status{background:#ecfdf5;padding:10px;border-radius:7px;color:#166534}
    </style>
</head>
<body>
<main>
    <h1>Verify your email address</h1>
    <p>Before opening your school dashboard, verify your email using the secure link sent to your registered address.</p>
    @if (session('status'))<p class="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit">Resend verification email</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" style="background:#475569">Sign out</button>
    </form>
</main>
</body>
</html>
