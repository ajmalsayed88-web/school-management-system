<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $school->name }} · School management</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;padding:24px}
        main{max-width:1000px;margin:auto}.panel{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:20px;margin:16px 0}
        .muted{color:#64748b}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px}
        label{display:block;font-weight:600;margin:8px 0 5px}input,textarea{box-sizing:border-box;width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:7px}
        button{padding:10px 14px;border:0;border-radius:7px;background:#172554;color:#fff;cursor:pointer;margin-top:12px}
        .branch{border-top:1px solid #e5e7eb;padding:16px 0}.status{font-weight:600}.inactive{color:#b45309}
        .notice{padding:10px;background:#ecfdf5;border-radius:7px}.errors{color:#b91c1c}
        a{color:#1d4ed8}
    </style>
</head>
<body>
<main>
    <p><a href="{{ route('dashboard') }}">← Back to dashboard</a></p>
    <h1>{{ $school->name }}</h1>
    <p class="muted">School-wide management · Branches and contact details</p>
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="panel">
        <h2>Add a branch</h2>
        <form method="POST" action="{{ route('schools.branches.store', $school) }}">@csrf
            <div class="grid">
                <div><label for="name">Branch name</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="160"></div>
                <div><label for="code">Branch code (unique within this school)</label><input id="code" name="code" value="{{ old('code') }}" required maxlength="40"></div>
                <div><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone') }}" maxlength="40"></div>
                <div><label for="address">Address</label><input id="address" name="address" value="{{ old('address') }}" maxlength="255"></div>
            </div>
            <button type="submit">Create branch</button>
        </form>
    </section>

    <section class="panel">
        <h2>Staff and permissions</h2>
        <p>Grant existing verified users access to this school and assign their role and branch.</p>
        <p><a href="{{ route('schools.staff.index', $school) }}">Manage staff and roles</a></p>
    </section>

    <section class="panel">
        <h2>Student register</h2>
        <p>Register students under this school and their assigned branches.</p>
        <p><a href="{{ route('schools.students.index', $school) }}">Open student register</a></p>
    </section>

    <section class="panel">
        <h2>Branches ({{ $branches->count() }})</h2>
        @forelse ($branches as $branch)
            <div class="branch">
                <p><strong>{{ $branch->name }}</strong> · {{ $branch->code }}
                    <span class="status {{ $branch->is_active ? '' : 'inactive' }}">— {{ $branch->is_active ? 'Active' : 'Inactive' }}</span>
                </p>
                <form method="POST" action="{{ route('schools.branches.update', [$school, $branch]) }}">@csrf @method('PUT')
                    <div class="grid">
                        <div><label>Branch name</label><input name="name" value="{{ $branch->name }}" required maxlength="160"></div>
                        <div><label>Branch code</label><input name="code" value="{{ $branch->code }}" required maxlength="40"></div>
                        <div><label>Phone</label><input name="phone" value="{{ $branch->phone }}" maxlength="40"></div>
                        <div><label>Address</label><input name="address" value="{{ $branch->address }}" maxlength="255"></div>
                    </div>
                    <button type="submit">Save changes</button>
                </form>
                @if ($branch->is_active)
                    <form method="POST" action="{{ route('schools.branches.deactivate', [$school, $branch]) }}" onsubmit="return confirm('Deactivate this branch? Existing records will be retained.');">
                        @csrf<button type="submit">Deactivate branch</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="muted">No branches have been created yet.</p>
        @endforelse
    </section>
</main>
</body>
</html>
