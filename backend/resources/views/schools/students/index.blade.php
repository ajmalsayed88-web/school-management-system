<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Register — {{ $school->name }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#20242a;margin:0;padding:24px}
        main{max-width:1100px;margin:auto}.panel{background:#fff;border:1px solid #e1e5ea;border-radius:12px;padding:20px;margin:16px 0}
        h1,h2{margin-top:0}.muted{color:#647080}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}
        label{display:block;font-size:14px;font-weight:600}input,select{box-sizing:border-box;width:100%;padding:10px;margin-top:6px;border:1px solid #cbd2da;border-radius:7px}
        button,.link{display:inline-block;background:#202a36;color:#fff;padding:10px 14px;border:0;border-radius:7px;text-decoration:none;cursor:pointer}
        table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:11px;border-bottom:1px solid #e6e9ed}th{background:#f7f8fa}
        .status{padding:10px;background:#edf7ef;border-radius:7px}.error{color:#a11}.top{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.filters{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.filters label{min-width:170px}.action{white-space:nowrap}
        @media(max-width:600px){body{padding:12px}.panel{padding:14px}table{font-size:13px}}
    </style>
</head>
<body>
<main>
    <div class="top">
        <div>
            <h1>Student register</h1>
            <p class="muted">{{ $school->name }} — {{ $membership->branch_id ? 'Assigned branch access' : 'All branches' }}</p>
        </div>
        <a class="link" href="{{ route('schools.manage', $school) }}">School management</a>
    </div>

    @if (session('status')) <p class="status">{{ session('status') }}</p> @endif

    @if (in_array($membership->role, ['school_owner', 'school_admin', 'principal', 'receptionist'], true))
    <section class="panel">
        <h2>Add student</h2>
        @if ($errors->any())
            <div class="error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('schools.students.store', $school) }}">
            @csrf
            <div class="grid">
                <label>Admission number<input name="admission_number" value="{{ old('admission_number') }}" required maxlength="60"></label>
                <label>Student full name<input name="full_name" value="{{ old('full_name') }}" required maxlength="180"></label>
                <label>Date of birth<input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"></label>
                <label>Gender<select name="gender"><option value="">Not specified</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></label>
                <label>Guardian name<input name="guardian_name" value="{{ old('guardian_name') }}"></label>
                <label>Guardian phone<input name="guardian_phone" value="{{ old('guardian_phone') }}"></label>
                @if ($membership->branch_id)
                    <input type="hidden" name="branch_id" value="{{ $membership->branch_id }}">
                    <label>Assigned branch<input value="{{ $branches->firstWhere('id', $membership->branch_id)?->name ?? 'Assigned branch' }}" disabled></label>
                @else
                    <label>Branch<select name="branch_id" required><option value="">Choose branch</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
                @endif
            </div>
            <p><button type="submit">Save student</button></p>
        </form>
    </section>
    @endif

    <section class="panel">
        <h2>Registered students</h2>
        <form method="GET" action="{{ route('schools.students.index', $school) }}" class="filters">
            <label>Search name or admission no.<input name="q" value="{{ request('q') }}" placeholder="Search students"></label>
            @if ($membership->branch_id === null)
                <label>Branch<select name="branch_id"><option value="">All branches</option>@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></label>
            @endif
            <label>Status<select name="status"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></label>
            <button type="submit">Apply filters</button>
            <a href="{{ route('schools.students.index', $school) }}">Clear</a>
        </form>
        <p class="muted">Showing {{ $students->count() }} of {{ $students->total() }} records. Admission numbers are unique across this school.</p>
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Admission no.</th><th>Student</th><th>Branch</th><th>Guardian</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td>{{ $student->admission_number }}</td><td>{{ $student->full_name }}</td>
                        <td>{{ $student->branch->name }}</td><td>{{ $student->guardian_name ?: '—' }}</td>
                        <td>{{ $student->guardian_phone ?: '—' }}</td><td>{{ ucfirst($student->status) }}</td>
                        <td class="action">
                            @if (in_array($membership->role, ['school_owner', 'school_admin', 'principal', 'receptionist'], true))
                                <a href="{{ route('schools.students.edit', [$school, $student]) }}">Edit</a>
                                @if ($student->status === 'active')
                                    <form method="POST" action="{{ route('schools.students.deactivate', [$school, $student]) }}" style="display:inline" onsubmit="return confirm('Mark this student inactive? The record will be preserved.');">
                                        @csrf
                                        <button type="submit">Deactivate</button>
                                    </form>
                                @endif
                            @else
                                <span class="muted">View only</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No students match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $students->links() }}
    </section>
</main>
</body>
</html>
