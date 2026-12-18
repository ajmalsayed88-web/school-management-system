<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\School;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request, School $school): View
    {
        $membership = $this->membership($request, $school);
        $students = Student::query()
            ->where('school_id', $school->id)
            ->when($membership->branch_id, fn ($query) => $query->where('branch_id', $membership->branch_id))
            ->with('branch')
            ->orderBy('full_name')
            ->paginate(25);

        $branches = $school->branches()->where('is_active', true)->orderBy('name')->get();

        return view('schools.students.index', compact('school', 'students', 'branches', 'membership'));
    }

    public function store(Request $request, School $school): RedirectResponse
    {
        $membership = $this->membership($request, $school);
        abort_unless(in_array($membership->role, ['school_owner', 'school_admin', 'principal', 'receptionist'], true), 403);

        $data = $request->validate([
            'admission_number' => [
                'required', 'string', 'max:60',
                Rule::unique('students', 'admission_number')->where('school_id', $school->id),
            ],
            'full_name' => ['required', 'string', 'max:180'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'guardian_name' => ['nullable', 'string', 'max:180'],
            'guardian_phone' => ['nullable', 'string', 'max:40'],
            'branch_id' => ['required', 'integer'],
        ]);

        $branch = Branch::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->findOrFail($membership->branch_id ?? $data['branch_id']);

        if ($membership->branch_id !== null) {
            abort_unless((int) $data['branch_id'] === (int) $membership->branch_id, 403);
        }

        $student = Student::create([
            ...$data,
            'school_id' => $school->id,
            'branch_id' => $branch->id,
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'school_id' => $school->id,
            'branch_id' => $branch->id,
            'event' => 'school.student.created',
            'subject_type' => Student::class,
            'subject_id' => (string) $student->id,
            'metadata' => ['admission_number' => $student->admission_number],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
        ]);

        return redirect()->route('schools.students.index', $school)
            ->with('status', 'Student added to the register.');
    }

    private function membership(Request $request, School $school)
    {
        abort_unless($school->status === 'active', 403, 'This school is not active.');

        $membership = $request->user()->schoolMemberships()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->whereHas('school', fn ($query) => $query->where('status', 'active'))
            ->first();

        abort_unless($membership, 403, 'You do not have access to this school.');
        abort_unless(in_array($membership->role, ['school_owner', 'school_admin', 'principal', 'receptionist', 'teacher'], true), 403, 'Your role does not include student register access.');

        if ($membership->branch_id !== null) {
            $branchIsActive = Branch::query()
                ->whereKey($membership->branch_id)
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->exists();
            abort_unless($branchIsActive, 403, 'Your assigned branch is inactive.');
        } elseif (! in_array($membership->role, ['school_owner', 'school_admin'], true)) {
            abort(403, 'School-wide student access is not assigned to your role.');
        }

        return $membership;
    }
}
