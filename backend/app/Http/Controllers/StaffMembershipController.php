<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\School;
use App\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffMembershipController extends Controller
{
    private const ROLES = ['school_admin', 'principal', 'accountant', 'teacher', 'receptionist', 'librarian', 'transport_manager', 'staff'];

    public function index(Request $request, School $school): View
    {
        $this->managerRole($request, $school);

        $memberships = $school->users()
            ->withPivot(['id', 'branch_id', 'role', 'is_active'])
            ->with(['schoolMemberships' => fn ($query) => $query->where('school_id', $school->id)])
            ->orderBy('name')
            ->get();
        $branches = $school->branches()->where('is_active', true)->orderBy('name')->get();

        return view('schools.staff', compact('school', 'memberships', 'branches'));
    }

    public function store(Request $request, School $school): RedirectResponse
    {
        $actorRole = $this->managerRole($request, $school);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(self::ROLES)],
            'branch_id' => ['nullable', 'integer'],
        ]);

        if ($actorRole !== 'school_owner' && $data['role'] === 'school_admin') {
            abort(403, 'Only the school owner can appoint a school administrator.');
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($data['email']))])->first();
        if (! $user || ! $user->email_verified_at) {
            return back()->withErrors(['email' => 'An existing account with a verified email address is required.'])->withInput();
        }

        if ($data['role'] === 'school_admin' && ! empty($data['branch_id'])) {
            return back()->withErrors(['branch_id' => 'A school administrator must have school-wide access.'])->withInput();
        }

        $branch = $this->validatedBranch($school, $data['branch_id'] ?? null);
        $membership = SchoolMembership::firstOrNew([
            'user_id' => $user->id,
            'school_id' => $school->id,
        ]);

        if ($membership->exists && $membership->role === 'school_owner') {
            abort(403, 'The school owner membership cannot be reassigned.');
        }
        if ($membership->exists && $actorRole !== 'school_owner' && $membership->role === 'school_admin') {
            abort(403, 'Only the school owner can manage a school administrator.');
        }
        if ($membership->exists && $membership->is_active) {
            return back()->withErrors(['email' => 'This user already has active access to this school.'])->withInput();
        }

        $membership->branch_id = $branch?->id;
        $membership->role = $data['role'];
        $membership->is_active = true;
        $membership->save();

        $this->audit($request, $school, $membership, 'school.membership.activated');

        return redirect()->route('schools.staff.index', $school)->with('status', 'Staff access granted.');
    }

    public function update(Request $request, School $school, SchoolMembership $membership): RedirectResponse
    {
        $actorRole = $this->managerRole($request, $school);
        abort_unless($membership->school_id === $school->id, 404);
        abort_if($membership->role === 'school_owner', 403, 'The school owner membership is protected.');
        abort_if($actorRole !== 'school_owner' && $membership->role === 'school_admin', 403, 'Only the school owner can change a school administrator.');

        $data = $request->validate([
            'role' => ['required', Rule::in(self::ROLES)],
            'branch_id' => ['nullable', 'integer'],
        ]);
        if ($actorRole !== 'school_owner' && $data['role'] === 'school_admin') {
            abort(403, 'Only the school owner can appoint a school administrator.');
        }

        if ($data['role'] === 'school_admin' && ! empty($data['branch_id'])) {
            return back()->withErrors(['branch_id' => 'A school administrator must have school-wide access.'])->withInput();
        }

        $branch = $this->validatedBranch($school, $data['branch_id'] ?? null);
        $membership->update(['role' => $data['role'], 'branch_id' => $branch?->id]);
        $this->audit($request, $school, $membership, 'school.membership.updated');

        return redirect()->route('schools.staff.index', $school)->with('status', 'Staff permissions updated.');
    }

    public function deactivate(Request $request, School $school, SchoolMembership $membership): RedirectResponse
    {
        $actorRole = $this->managerRole($request, $school);
        abort_unless($membership->school_id === $school->id, 404);
        abort_if($membership->role === 'school_owner', 403, 'The school owner membership is protected.');
        abort_if($membership->user_id === $request->user()->id, 403, 'You cannot deactivate your own access here.');
        abort_if($actorRole !== 'school_owner' && $membership->role === 'school_admin', 403, 'Only the school owner can deactivate a school administrator.');

        if ($membership->is_active) {
            $membership->update(['is_active' => false]);
            $this->audit($request, $school, $membership, 'school.membership.deactivated');
        }

        return redirect()->route('schools.staff.index', $school)->with('status', 'Staff access deactivated. History is retained.');
    }

    private function managerRole(Request $request, School $school): string
    {
        abort_unless($school->status === 'active', 403, 'This school is not active.');
        $membership = $request->user()->schoolMemberships()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->whereNull('branch_id')
            ->whereIn('role', ['school_owner', 'school_admin'])
            ->first();

        abort_unless($membership, 403, 'School-wide management access is required.');

        return $membership->role;
    }

    private function validatedBranch(School $school, ?int $branchId): ?Branch
    {
        if (! $branchId) {
            return null;
        }

        $branch = $school->branches()
            ->whereKey($branchId)
            ->where('is_active', true)
            ->first();

        abort_unless($branch, 422, 'Select an active branch belonging to this school.');

        return $branch;
    }

    private function audit(Request $request, School $school, SchoolMembership $membership, string $event): void
    {
        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'school_id' => $school->id,
            'branch_id' => $membership->branch_id,
            'event' => $event,
            'subject_type' => SchoolMembership::class,
            'subject_id' => (string) $membership->id,
            'metadata' => ['member_user_id' => $membership->user_id, 'role' => $membership->role, 'is_active' => $membership->is_active],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
        ]);
    }
}
