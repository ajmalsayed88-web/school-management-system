<?php

namespace App\\Http\\Controllers;

use App\\Models\\AuditLog;
use App\\Models\\Branch;
use App\\Models\\School;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\Rule;
use Illuminate\\View\\View;

class SchoolManagementController extends Controller
{
    public function show(Request $request, School $school): View
    {
        $this->authorizeManager($request, $school);

        $branches = $school->branches()->orderBy('name')->get();

        return view('schools.manage', compact('school', 'branches'));
    }

    public function storeBranch(Request $request, School $school): RedirectResponse
    {
        $this->authorizeManager($request, $school);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', Rule::unique('branches')->where('school_id', $school->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $branch = $school->branches()->create($data + ['is_active' => true]);

        $this->audit($request, $school, $branch, 'school.branch.created');

        return redirect()->route('schools.manage', $school)->with('status', 'Branch created successfully.');
    }

    public function updateBranch(Request $request, School $school, Branch $branch): RedirectResponse
    {
        $this->authorizeManager($request, $school);
        abort_unless($branch->school_id === $school->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', Rule::unique('branches')->where('school_id', $school->id)->ignore($branch->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $branch->update($data);
        $this->audit($request, $school, $branch, 'school.branch.updated');

        return redirect()->route('schools.manage', $school)->with('status', 'Branch details updated.');
    }

    public function deactivateBranch(Request $request, School $school, Branch $branch): RedirectResponse
    {
        $this->authorizeManager($request, $school);
        abort_unless($branch->school_id === $school->id, 404);

        if ($branch->is_active) {
            $branch->update(['is_active' => false]);
            $this->audit($request, $school, $branch, 'school.branch.deactivated');
        }

        return redirect()->route('schools.manage', $school)->with('status', 'Branch deactivated. Its records have not been deleted.');
    }

    private function authorizeManager(Request $request, School $school): void
    {
        abort_unless($school->status === 'active', 403, 'This school is not active.');

        $allowed = $request->user()->schoolMemberships()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->whereNull('branch_id')
            ->whereIn('role', ['school_owner', 'school_admin'])
            ->exists();

        abort_unless($allowed, 403, 'School owner or school-wide administrator access is required.');
    }

    private function audit(Request $request, School $school, Branch $branch, string $event): void
    {
        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'school_id' => $school->id,
            'branch_id' => $branch->id,
            'event' => $event,
            'subject_type' => Branch::class,
            'subject_id' => (string) $branch->id,
            'metadata' => ['branch_name' => $branch->name, 'branch_code' => $branch->code],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
        ]);
    }
}
