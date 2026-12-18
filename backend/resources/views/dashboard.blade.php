<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard · {{ config('app.name', 'School Management') }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;padding:28px}
        main{max-width:900px;margin:auto}.panel{background:white;padding:22px;border:1px solid #e5e7eb;border-radius:12px;margin:16px 0}
        .muted{color:#64748b}.school{padding:12px 0;border-bottom:1px solid #e5e7eb}.school:last-child{border:0}
        button{padding:10px 16px;background:#172554;color:white;border:0;border-radius:7px;cursor:pointer}
    </style>
</head>
<body>
<main>
    <h1>Welcome, {{ $user->name }}</h1>
    <p class="muted">Your account access is determined securely from your approved permissions.</p>
    @if ($isPlatformAdmin)
        <section class="panel">
            <h2>Platform administration</h2>
            <p>Manage pending school applications.</p>
            <a href="{{ route('platform.school-applications.index') }}">View school applications</a>
        </section>
    @endif
    <section class="panel">
        <h2>Your approved schools</h2>
        @forelse ($memberships as $membership)
            <div class="school">
                <strong>{{ $membership->school->name }}</strong>
                <div class="muted">{{ str_replace('_', ' ', $membership->role) }}
                    @if ($membership->branch) · {{ $membership->branch->name }} @endif
                </div>
                @if (in_array($membership->role, ['school_owner', 'school_admin'], true) && ! $membership->branch)
                    <p><a href="{{ route('schools.manage', $membership->school) }}">Manage school and branches</a></p>
                @endif
            </div>
        @empty
            <p class="muted">No active school access is currently assigned to this account.</p>
        @endforelse
    </section>
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
</main>
</body>
</html>
