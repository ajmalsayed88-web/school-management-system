<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff · {{ $school->name }}</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202938;margin:0;padding:24px}main{max-width:1050px;margin:auto}
        .panel{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:20px;margin:16px 0}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}
        label{display:block;font-weight:600;margin:8px 0 5px}input,select{box-sizing:border-box;width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:7px}
        button{padding:9px 13px;border:0;border-radius:7px;background:#172554;color:#fff;cursor:pointer;margin-top:10px}
        .member{border-top:1px solid #e5e7eb;padding:16px 0}.muted{color:#64748b}.notice{padding:10px;background:#ecfdf5;border-radius:7px}
        .errors{color:#b91c1c}a{color:#1d4ed8}
    </style>
</head>
<body><main>
    <p><a href="{{ route('schools.manage', $school) }}">← Back to school management</a></p>
    <h1>Staff and access · {{ $school->name }}</h1>
    <p class="muted">Only existing accounts with verified email addresses can be added. Each account has one school role and one optional branch assignment.</p>
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="panel">
        <h2>Grant staff access</h2>
        <form method="POST" action="{{ route('schools.staff.store', $school) }}">@csrf
            <div class="grid">
                <div><label for="email">Existing account email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
                <div><label for="role">Role</label><select id="role" name="role" required>
                    @if (auth()->user()->schoolMemberships()->where('school_id', $school->id)->where('role', 'school_owner')->where('is_active', true)->exists())<option value="school_admin">School administrator</option>@endif
                    @foreach (['principal'=>'Principal','accountant'=>'Accountant','teacher'=>'Teacher','receptionist'=>'Receptionist','librarian'=>'Librarian','transport_manager'=>'Transport manager','staff'=>'Staff'] as $value=>$label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select></div>
                <div><label for="branch_id">Branch (optional)</label><select id="branch_id" name="branch_id"><option value="">School-wide access</option>
                    @foreach ($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach
                </select></div>
            </div>
            <button type="submit">Grant access</button>
        </form>
    </section>
    <section class="panel">
        <h2>School members</h2>
        @forelse ($memberships as $user)
            @php($member = $user->schoolMemberships->first())
            <div class="member">
                <strong>{{ $user->name }}</strong> · {{ $user->email }}
                <p class="muted">{{ str_replace('_',' ',$member->role) }} · {{ $member->branch?->name ?? 'School-wide' }} · {{ $member->is_active ? 'Active' : 'Inactive' }}</p>
                @if ($member->role !== 'school_owner' && ($member->role !== 'school_admin' || auth()->user()->schoolMemberships()->where('school_id', $school->id)->where('role', 'school_owner')->where('is_active', true)->exists()))
                    <form method="POST" action="{{ route('schools.staff.update', [$school, $member]) }}">@csrf @method('PUT')
                        <div class="grid">
                            <div><label>Role</label><select name="role">
                                @if ($member->role === 'school_admin' && auth()->user()->schoolMemberships()->where('school_id', $school->id)->where('role', 'school_owner')->where('is_active', true)->exists())<option value="school_admin" selected>School administrator</option>@endif
                                @foreach (['principal'=>'Principal','accountant'=>'Accountant','teacher'=>'Teacher','receptionist'=>'Receptionist','librarian'=>'Librarian','transport_manager'=>'Transport manager','staff'=>'Staff'] as $value=>$label)
                                    <option value="{{ $value }}" @selected($member->role === $value)>{{ $label }}</option>
                                @endforeach
                            </select></div>
                            <div><label>Branch</label><select name="branch_id"><option value="">School-wide access</option>
                                @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected($member->branch_id === $branch->id)>{{ $branch->name }}</option>@endforeach
                            </select></div>
                        </div>
                        <button type="submit">Update access</button>
                    </form>
                    @if ($member->is_active)
                        <form method="POST" action="{{ route('schools.staff.deactivate', [$school, $member]) }}" onsubmit="return confirm('Deactivate this staff member?');">
                            @csrf<button type="submit">Deactivate access</button>
                        </form>
                    @endif
                @endif
            </div>
        @empty
            <p class="muted">No staff memberships yet.</p>
        @endforelse
    </section>
</main></body></html>
