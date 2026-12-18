<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PlatformAdmin;
use App\Models\School;
use App\Models\SchoolApplication;
use App\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SchoolApplicationWorkflow
{
    public function submit(array $data): SchoolApplication
    {
        $validated = Validator::make($data, [
            'applicant_name' => ['required', 'string', 'max:255'],
            'applicant_email' => ['required', 'email', 'max:255'],
            'applicant_phone' => ['nullable', 'string', 'max:40'],
            'school_name' => ['required', 'string', 'max:255'],
            'requested_slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
        ])->validate();

        $validated['applicant_email'] = Str::lower(trim($validated['applicant_email']));
        $validated['requested_slug'] = isset($validated['requested_slug'])
            ? Str::lower(trim($validated['requested_slug']))
            : null;
        $validated['status'] = 'pending';

        return SchoolApplication::create($validated);
    }

    public function approve(SchoolApplication $application, User $reviewer): School
    {
        $this->ensurePlatformAdmin($reviewer);

        $ownerCreated = false;
        $school = DB::transaction(function () use ($application, $reviewer, &$ownerCreated): School {
            $application = SchoolApplication::query()->lockForUpdate()->findOrFail($application->id);

            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'Only pending applications can be approved.',
                ]);
            }

            if (Str::lower($application->applicant_email) === Str::lower($reviewer->email)) {
                throw new AuthorizationException('A Platform Super Admin cannot approve their own school application.');
            }

            $owner = User::query()
                ->whereRaw('LOWER(email) = ?', [Str::lower($application->applicant_email)])
                ->first();

            if (! $owner) {
                $ownerCreated = true;
                $owner = User::create([
                    'name' => $application->applicant_name,
                    'email' => $application->applicant_email,
                    'password' => Hash::make(Str::random(64)),
                ]);
            }

            $baseSlug = $application->requested_slug ?: Str::slug($application->school_name);
            $baseSlug = $baseSlug !== '' ? $baseSlug : 'school';
            $slug = $baseSlug;
            $suffix = 2;

            while (School::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $school = School::create([
                'name' => $application->school_name,
                'slug' => $slug,
                'status' => 'active',
                'owner_user_id' => $owner->id,
                'approved_by' => $reviewer->id,
                'approved_at' => now(),
            ]);

            SchoolMembership::create([
                'user_id' => $owner->id,
                'school_id' => $school->id,
                'role' => 'school_owner',
                'is_active' => true,
            ]);

            $application->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'school_id' => $school->id,
                'decision_reason' => null,
            ]);

            AuditLog::create([
                'actor_user_id' => $reviewer->id,
                'school_id' => $school->id,
                'event' => 'school.application.approved',
                'subject_type' => SchoolApplication::class,
                'subject_id' => (string) $application->id,
                'metadata' => ['school_id' => $school->id, 'owner_user_id' => $owner->id],
            ]);

            return $school;
        });

        $owner = User::query()->findOrFail($school->owner_user_id);
        if (! $owner->hasVerifiedEmail()) {
            $owner->sendEmailVerificationNotification();
        }
        if ($ownerCreated) {
            Password::sendResetLink(['email' => $owner->email]);
        }

        return $school;
    }

    public function reject(SchoolApplication $application, User $reviewer, string $reason): SchoolApplication
    {
        $this->ensurePlatformAdmin($reviewer);

        return DB::transaction(function () use ($application, $reviewer, $reason): SchoolApplication {
            $application = SchoolApplication::query()->lockForUpdate()->findOrFail($application->id);

            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'Only pending applications can be rejected.',
                ]);
            }

            $validated = Validator::make(['reason' => $reason], [
                'reason' => ['required', 'string', 'min:3', 'max:2000'],
            ])->validate();

            $application->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_reason' => $validated['reason'],
            ]);

            AuditLog::create([
                'actor_user_id' => $reviewer->id,
                'event' => 'school.application.rejected',
                'subject_type' => SchoolApplication::class,
                'subject_id' => (string) $application->id,
                'metadata' => ['reason' => $validated['reason']],
            ]);

            return $application;
        });
    }

    private function ensurePlatformAdmin(User $user): void
    {
        if (! PlatformAdmin::query()->where('user_id', $user->id)->exists()) {
            throw new AuthorizationException('Only a Platform Super Admin can review school applications.');
        }
    }
}
