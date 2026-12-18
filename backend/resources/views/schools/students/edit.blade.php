<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit student — {{ $school->name }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#20242a;margin:0;padding:24px}
        main{max-width:850px;margin:auto}.panel{background:#fff;border:1px solid #e1e5ea;border-radius:12px;padding:22px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}
        label{display:block;font-size:14px;font-weight:600}input,select{box-sizing:border-box;width:100%;padding:10px;margin-top:6px;border:1px solid #cbd2da;border-radius:7px}
        button,a{display:inline-block;background:#202a36;color:#fff;padding:10px 14px;border:0;border-radius:7px;text-decoration:none;cursor:pointer}
        .error{color:#a11}.muted{color:#647080}
    </style>
</head>
<body>
<main>
    <section class="panel">
        <h1>Edit student</h1>
        <p class="muted">{{ $school->name }} · {{ $student->admission_number }}</p>
        @if ($errors->any())<div class="error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('schools.students.update', [$school, $student]) }}">
            @csrf
            @method('PUT')
            <div class="grid">
                <label>Admission number<input name="admission_number" value="{{ old('admission_number', $student->admission_number) }}" required maxlength="60"></label>
                <label>Student full name<input name="full_name" value="{{ old('full_name', $student->full_name) }}" required maxlength="180"></label>
                <label>Date of birth<input type="date" name="date_of_birth" value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}"></label>
                <label>Gender<select name="gender"><option value="">Not specified</option><option value="male" @selected(old('gender', $student->gender) === 'male')>Male</option><option value="female" @selected(old('gender', $student->gender) === 'female')>Female</option><option value="other" @selected(old('gender', $student->gender) === 'other')>Other</option></select></label>
                <label>Guardian name<input name="guardian_name" value="{{ old('guardian_name', $student->guardian_name) }}"></label>
                <label>Guardian phone<input name="guardian_phone" value="{{ old('guardian_phone', $student->guardian_phone) }}"></label>
                @if ($membership->branch_id)
                    <input type="hidden" name="branch_id" value="{{ $membership->branch_id }}">
                    <label>Assigned branch<input value="{{ $student->branch->name }}" disabled></label>
                @else
                    <label>Branch<select name="branch_id" required>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id', $student->branch_id) == $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
                @endif
            </div>
            <p><button type="submit">Save changes</button> <a href="{{ route('schools.students.index', $school) }}">Cancel</a></p>
        </form>
    </section>
</main>
</body>
</html>
