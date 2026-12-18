<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Apply to register your school · {{ config('app.name', 'School Management') }}</title>
    <style>
        *{box-sizing:border-box}body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;padding:32px 16px}
        main{background:#fff;width:min(620px,100%);margin:0 auto;padding:30px;border:1px solid #e5e7eb;border-radius:14px}
        h1{margin:0 0 8px;font-size:26px}p{color:#64748b;line-height:1.55}
        label{display:block;font-weight:600;margin:17px 0 7px}input{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:7px;font-size:16px}
        button{width:100%;margin-top:24px;padding:13px;background:#172554;color:white;border:0;border-radius:7px;font-size:16px;cursor:pointer}
        a{color:#1d4ed8}.error{color:#b91c1c;font-size:14px}.status{background:#ecfdf5;padding:12px;border-radius:7px;color:#166534}
        .notice{background:#eff6ff;padding:12px;border-radius:7px}.top{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
    </style>
</head>
<body>
<main>
    <div class="top"><span>School Management Platform</span><a href="{{ route('login') }}">Sign in</a></div>
    <h1>Apply to register your school</h1>
    <p>Submit your school details for review. Your school will not be activated and no owner account will be created until a Platform Super Admin approves the application.</p>
    @if (session('status'))<p class="status">{{ session('status') }}</p>@endif
    <p class="notice">Submitting this form does not grant access. You will receive onboarding instructions after approval.</p>
    <form method="POST" action="{{ route('school-applications.store') }}">
        @csrf
        <label for="applicant_name">Your full name</label>
        <input id="applicant_name" name="applicant_name" value="{{ old('applicant_name') }}" autocomplete="name" required>
        @error('applicant_name')<p class="error">{{ $message }}</p>@enderror

        <label for="applicant_email">Email address</label>
        <input id="applicant_email" name="applicant_email" type="email" value="{{ old('applicant_email') }}" autocomplete="email" required>
        @error('applicant_email')<p class="error">{{ $message }}</p>@enderror

        <label for="applicant_phone">Phone number (optional)</label>
        <input id="applicant_phone" name="applicant_phone" type="tel" value="{{ old('applicant_phone') }}" autocomplete="tel">
        @error('applicant_phone')<p class="error">{{ $message }}</p>@enderror

        <label for="school_name">School name</label>
        <input id="school_name" name="school_name" value="{{ old('school_name') }}" required>
        @error('school_name')<p class="error">{{ $message }}</p>@enderror

        <button type="submit">Submit school application</button>
    </form>
</main>
</body>
</html>
