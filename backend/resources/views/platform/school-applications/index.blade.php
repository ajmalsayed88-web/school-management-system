<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School applications · {{ config('app.name', 'School Management') }}</title>
    <style>
        *{box-sizing:border-box}body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;padding:26px 16px}
        main{max-width:1100px;margin:auto}.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
        .panel{background:white;border:1px solid #e5e7eb;border-radius:12px;padding:20px;margin:18px 0}
        .muted{color:#64748b}.notice{padding:12px;background:#ecfdf5;color:#166534;border-radius:8px}
        .application{border-top:1px solid #e5e7eb;padding:20px 0}.application:first-of-type{border-top:0}
        .details{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:14px 0}
        .label{font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:.04em}.value{font-weight:600;overflow-wrap:anywhere}
        .actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:14px}.actions form{flex:1;min-width:240px}
        button{border:0;border-radius:7px;padding:11px 16px;font-weight:600;cursor:pointer}
        .approve{background:#166534;color:#fff}.reject{background:#991b1b;color:#fff}
        input{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:7px;margin:7px 0 10px}
        a{color:#1d4ed8}.empty{padding:25px 0;color:#64748b}
        @media(max-width:560px){body{padding:16px 10px}.panel{padding:15px}.actions form{min-width:100%}}
    </style>
</head>
<body>
<main>
    <div class="top">
        <div><p class="muted">Platform administration</p><h1>Pending school applications</h1></div>
        <a href="{{ route('dashboard') }}">Back to dashboard</a>
    </div>
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    <section class="panel">
        <p class="muted">Only pending applications are shown. Approval activates the school and creates the applicant's owner membership. Rejection requires a reason.</p>
        @forelse ($applications as $application)
            <article class="application">
                <h2>{{ $application->school_name }}</h2>
                <div class="details">
                    <div><div class="label">Applicant</div><div class="value">{{ $application->applicant_name }}</div></div>
                    <div><div class="label">Email</div><div class="value">{{ $application->applicant_email }}</div></div>
                    <div><div class="label">Phone</div><div class="value">{{ $application->applicant_phone ?: 'Not provided' }}</div></div>
                    <div><div class="label">Submitted</div><div class="value">{{ $application->created_at?->format('d M Y, H:i') }}</div></div>
                </div>
                <div class="actions">
                    <form method="POST" action="{{ route('platform.school-applications.approve', $application) }}" onsubmit="return confirm('Approve this school and activate its owner account?')">
                        @csrf
                        <button class="approve" type="submit">Approve school</button>
                    </form>
                    <form method="POST" action="{{ route('platform.school-applications.reject', $application) }}">
                        @csrf
                        <label for="reason-{{ $application->id }}">Reason for rejection</label>
                        <input id="reason-{{ $application->id }}" name="reason" minlength="3" maxlength="2000" required placeholder="Explain what is missing or needs correction">
                        @error('reason')<span class="muted">{{ $message }}</span>@enderror
                        <button class="reject" type="submit">Reject application</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="empty">There are no pending school applications.</div>
        @endforelse
    </section>
</main>
</body>
</html>
