<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\School;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request, School $school): View
    {
        $membership = $this->membership($request, $school);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'branch_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $students = Student::query()
            ->where('school_id', $school->id)
            ->when($membership->branch_id, fn ($query) => $query->where('branch_id', $membership->branch_id))
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($nested) use ($term) {
                    $nested->where('full_name', 'like', '%' . $term . '%')
                        ->orWhere('admission_number', 'like', '%' . $term . '%');
                });
            })
            ->when($membership->branch_id === null && ($filters['branch_id'] ?? null), function ($query, $branchId) use ($school) {
                $query->whereHas('branch', fn ($branch) => $branch->where('school_id', $school->id)->where('id', $branchId));
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with('branch')
            ->orderBy('full_name')
            ->paginate(25)
            ->withQueryString();

        $branches = $school->branches()->where('is_active', true)->orderBy('name')->get();

        return view('schools.students.index', compact('school', 'students', 'branches', 'membership'));
    }

    public function store(Request $request, School $school): RedirectResponse
    {
        $membership = $this->membership($request, $school);
        $this->authorizeStudentManagement($membership->role);

        $data = $this->validatedStudent($request, $school, $membership);
        $branch = $this->resolveBranch($school, $membership, $data['branch_id'] ?? null);

        $student = Student::create([
            ...$data,
            'school_id' => $school->id,
            'branch_id' => $branch->id,
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        $this->audit($request, $school, $student, 'school.student.created', [
            'admission_number' => $student->admission_number,
        ]);

        return redirect()->route('schools.students.index', $school)
            ->with('status', 'Student added to the register.');
    }

    public function edit(Request $request, School $school, Student $student): View
    {
        $membership = $this->membership($request, $school);
        $this->authorizeStudentManagement($membership->role);
        $student = $this->scopedStudent($school, $membership, $student);
        $branches = $school->branches()->where('is_active', true)->orderBy('name')->get();

        return view('schools.students.edit', compact('school', 'student', 'branches', 'membership'));
    }

    public function update(Request $request, School $school, Student $student): RedirectResponse
    {
        $membership = $this->membership($request, $school);
        $this->authorizeStudentManagement($membership->role);
        $student = $this->scopedStudent($school, $membership, $student);
        $data = $this->validatedStudent($request, $school, $membership, $student);
        $branch = $this->resolveBranch($school, $membership, $data['branch_id'] ?? null);

        $student->fill([
            ...$data,
            'branch_id' => $branch->id,
            'updated_by' => $request->user()->id,
        ])->save();

        $this->audit($request, $school, $student, 'school.student.updated', [
            'admission_number' => $student->admission_number,
        ]);

        return redirect()->route('schools.students.index', $school)
            ->with('status', 'Student details updated.');
    }

    public function deactivate(Request $request, School $school, Student $student): RedirectResponse
    {
        $membership = $this->membership($request, $school);
        $this->authorizeStudentManagement($membership->role);
        $student = $this->scopedStudent($school, $membership, $student);
        abort_unless($student->status === 'active', 422, 'This student is already inactive.');

        $student->update([
            'status' => 'inactive',
            'updated_by' => $request->user()->id,
        ]);

        $this->audit($request, $school, $student, 'school.student.deactivated', [
            'admission_number' => $student->admission_number,
        ]);

        return redirect()->route('schools.students.index', $school)
            ->with('status', 'Student marked inactive. The record has been preserved.');
    }

    private function validatedStudent(Request $request, School $school, $membership, ?Student $student = null): array
    {
        return $request->validate([
            'admission_number' => [
                'required', 'string', 'max:60',
                Rule::unique('students', 'admission_number')
                    ->where('school_id', $school->id)
                    ->ignore($student?->id),
            ],
            'full_name' => ['required', 'string', 'max:180'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'guardian_name' => ['nullable', 'string', 'max:180'],
            'guardian_phone' => ['nullable', 'string', 'max:40'],
            'branch_id' => [
                Rule::requiredIf($membership->branch_id === null),
                'nullable',
                'integer',
            ],
        ]);
    }

    private function resolveBranch(School $school, $membership, $requestedBranchId): Branch
    {
        $branchId = $membership->branch_id ?? $requestedBranchId;

        return Branch::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->findOrFail($branchId);
    }

    private function scopedStudent(School $school, $membership, Student $student): Student
    {
        return Student::query()
            ->where('school_id', $school->id)
            ->when($membership->branch_id, fn ($query) => $query->where('branch_id', $membership->branch_id))
            ->findOrFail($student->id);
    }

    private function authorizeStudentManagement(string $role): void
    {
        abort_unless(in_array($role, ['school_owner', 'school_admin', 'principal', 'receptionist'], true), 403);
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

    private function audit(Request $request, School $school, Student $student, string $event, array $metadata): void
    {
        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'school_id' => $school->id,
            'branch_id' => $student->branch_id,
            'event' => $event,
            'subject_type' => Student::class,
            'subject_id' => (string) $student->id,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
        ]);
    }
}
