<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\School;
use App\Models\SchoolMembership;
use App\Models\SchoolApplication;
use App\Models\PlatformAdmin;
use App\Services\SchoolApplicationWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use LogicException;
use Tests\TestCase;

class PlatformTenancySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_tenancy_tables_are_created(): void
    {
        foreach ([
            'schools',
            'school_applications',
            'branches',
            'school_user',
            'platform_admins',
            'audit_logs',
            'students',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }
    }

    public function test_membership_cannot_be_assigned_to_another_schools_branch(): void
    {
        $user = User::factory()->create();
        $schoolOne = School::create(['name' => 'School One', 'slug' => 'school-one', 'status' => 'active']);
        $schoolTwo = School::create(['name' => 'School Two', 'slug' => 'school-two', 'status' => 'active']);
        $branchTwo = Branch::create([
            'school_id' => $schoolTwo->id,
            'name' => 'Branch Two',
            'code' => 'B2',
        ]);

        $this->expectException(QueryException::class);

        SchoolMembership::create([
            'user_id' => $user->id,
            'school_id' => $schoolOne->id,
            'branch_id' => $branchTwo->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);
    }

    public function test_audit_log_entries_cannot_be_updated_or_deleted(): void
    {
        $entry = AuditLog::create(['event' => 'test.event']);

        try {
            $entry->update(['event' => 'changed.event']);
            $this->fail('Audit log update should have been rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit log entries are append-only.', $exception->getMessage());
        }

        try {
            $entry->delete();
            $this->fail('Audit log deletion should have been rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit log entries are append-only.', $exception->getMessage());
        }
    }

    public function test_school_application_stays_pending_until_super_admin_approval(): void
    {
        $workflow = app(SchoolApplicationWorkflow::class);
        $application = $workflow->submit([
            'applicant_name' => 'Ayesha Khan',
            'applicant_email' => 'AYESHA@example.com',
            'school_name' => 'North Star School',
        ]);

        $this->assertSame('pending', $application->status);
        $this->assertDatabaseCount('schools', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_only_platform_admin_can_approve_and_approval_creates_owner_membership(): void
    {
        Notification::fake();
        $workflow = app(SchoolApplicationWorkflow::class);
        $application = $workflow->submit([
            'applicant_name' => 'Ayesha Khan',
            'applicant_email' => 'ayesha@example.com',
            'school_name' => 'North Star School',
        ]);
        $ordinaryUser = User::factory()->create();

        try {
            $workflow->approve($application, $ordinaryUser);
            $this->fail('A non-admin must not approve a school.');
        } catch (AuthorizationException $exception) {
            $this->assertSame('Only a Platform Super Admin can review school applications.', $exception->getMessage());
        }

        $admin = User::factory()->create();
        PlatformAdmin::create(['user_id' => $admin->id]);
        $school = $workflow->approve($application, $admin);

        $this->assertSame('active', $school->status);
        $this->assertSame('approved', $application->fresh()->status);
        $this->assertDatabaseHas('school_user', [
            'user_id' => $school->owner_user_id,
            'school_id' => $school->id,
            'role' => 'school_owner',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'school.application.approved']);
        Notification::assertSentTo(User::findOrFail($school->owner_user_id), VerifyEmail::class);
        Notification::assertSentTo(User::findOrFail($school->owner_user_id), ResetPassword::class);
    }

    public function test_platform_admin_cannot_approve_their_own_application(): void
    {
        $workflow = app(SchoolApplicationWorkflow::class);
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        PlatformAdmin::create(['user_id' => $admin->id]);
        $application = $workflow->submit([
            'applicant_name' => 'Admin',
            'applicant_email' => 'ADMIN@example.com',
            'school_name' => 'Admin School',
        ]);

        $this->expectException(AuthorizationException::class);
        $workflow->approve($application, $admin);
    }

    public function test_platform_admin_can_reject_application_with_reason(): void
    {
        $workflow = app(SchoolApplicationWorkflow::class);
        $admin = User::factory()->create();
        PlatformAdmin::create(['user_id' => $admin->id]);
        $application = $workflow->submit([
            'applicant_name' => 'Bilal',
            'applicant_email' => 'bilal@example.com',
            'school_name' => 'Rejected School',
        ]);

        $rejected = $workflow->reject($application, $admin, 'Please provide school registration documents.');

        $this->assertSame('rejected', $rejected->status);
        $this->assertSame('Please provide school registration documents.', $rejected->decision_reason);
        $this->assertDatabaseCount('schools', 0);
        $this->assertDatabaseHas('audit_logs', ['event' => 'school.application.rejected']);
    }


    public function test_school_application_page_renders_and_form_submission_stays_pending(): void
    {
        $this->get('/apply')
            ->assertOk()
            ->assertSee('Apply to register your school')
            ->assertSee('/school-applications');

        $this->from('/apply')->post('/school-applications', [
            'applicant_name' => 'Hina Malik',
            'applicant_email' => 'hina@example.com',
            'applicant_phone' => '03001234567',
            'school_name' => 'Hina Public School',
        ])->assertRedirect('/apply')
          ->assertSessionHas('status');

        $this->assertDatabaseHas('school_applications', [
            'applicant_email' => 'hina@example.com',
            'school_name' => 'Hina Public School',
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('schools', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_public_school_application_endpoint_creates_pending_application(): void
    {
        $response = $this->postJson('/school-applications', [
            'applicant_name' => 'Sara Ahmed',
            'applicant_email' => 'sara@example.com',
            'school_name' => 'Crescent School',
        ]);

        $response->assertCreated()
            ->assertJsonPath('application.status', 'pending');

        $this->assertDatabaseCount('schools', 0);
        $this->assertDatabaseHas('school_applications', [
            'applicant_email' => 'sara@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_platform_admin_can_view_browser_review_dashboard_and_see_pending_applications(): void
    {
        $application = SchoolApplication::create([
            'applicant_name' => 'Maryam Ali',
            'applicant_email' => 'maryam@example.com',
            'school_name' => 'Green Valley School',
            'status' => 'pending',
        ]);
        $admin = User::factory()->create();
        PlatformAdmin::create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->get('/platform/school-applications')
            ->assertOk()
            ->assertSee('Pending school applications')
            ->assertSee('Green Valley School')
            ->assertSee('maryam@example.com')
            ->assertSee('/platform/school-applications/'.$application->id.'/approve');
    }

    public function test_platform_admin_can_approve_from_browser_dashboard(): void
    {
        Notification::fake();
        $application = SchoolApplication::create([
            'applicant_name' => 'Nadia Khan',
            'applicant_email' => 'nadia@example.com',
            'school_name' => 'New Horizon School',
            'status' => 'pending',
        ]);
        $admin = User::factory()->create();
        PlatformAdmin::create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->from('/platform/school-applications')
            ->post('/platform/school-applications/'.$application->id.'/approve')
            ->assertRedirect('/platform/school-applications')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('schools', [
            'name' => 'New Horizon School',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('school_applications', [
            'id' => $application->id,
            'status' => 'approved',
        ]);
    }

    public function test_platform_admin_can_reject_from_browser_dashboard_with_reason(): void
    {
        $application = SchoolApplication::create([
            'applicant_name' => 'Omar Shah',
            'applicant_email' => 'omar@example.com',
            'school_name' => 'Rejected Academy',
            'status' => 'pending',
        ]);
        $admin = User::factory()->create();
        PlatformAdmin::create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->from('/platform/school-applications')
            ->post('/platform/school-applications/'.$application->id.'/reject', [
                'reason' => 'Please submit the required registration documents.',
            ])
            ->assertRedirect('/platform/school-applications')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('school_applications', [
            'id' => $application->id,
            'status' => 'rejected',
            'decision_reason' => 'Please submit the required registration documents.',
        ]);
        $this->assertDatabaseCount('schools', 0);
    }

    public function test_school_application_review_routes_require_platform_admin(): void
    {
        $application = SchoolApplication::create([
            'applicant_name' => 'Usman',
            'applicant_email' => 'usman@example.com',
            'school_name' => 'City School',
            'status' => 'pending',
        ]);

        $this->getJson('/platform/school-applications')->assertUnauthorized();

        $ordinaryUser = User::factory()->create();
        $this->actingAs($ordinaryUser)
            ->getJson('/platform/school-applications')
            ->assertForbidden();

        $admin = User::factory()->create();
        PlatformAdmin::create(['user_id' => $admin->id]);

        $this->actingAs($admin)
            ->getJson('/platform/school-applications')
            ->assertOk()
            ->assertJsonPath('applications.0.id', $application->id);
    }


    public function test_platform_admin_can_only_be_granted_to_an_existing_user_via_cli(): void
    {
        $this->artisan('platform-admin:grant', ['email' => 'missing@example.com'])
            ->assertExitCode(1);

        $user = User::factory()->create(['email' => 'first.admin@example.com']);

        $this->artisan('platform-admin:grant', ['email' => 'FIRST.ADMIN@example.com'])
            ->expectsOutput('Platform Super Admin access granted to first.admin@example.com.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('platform_admins', ['user_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'platform.admin.granted',
            'subject_id' => (string) $user->id,
        ]);

        $this->artisan('platform-admin:grant', ['email' => 'first.admin@example.com'])
            ->expectsOutput('This user is already a Platform Super Admin.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('platform_admins', 1);
    }




    

    public function test_common_login_authenticates_and_dashboard_shows_only_active_school_memberships(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => bcrypt('Correct-Horse-42!'),
        ]);
        $activeSchool = School::create(['name' => 'Approved Academy', 'slug' => 'approved-academy', 'status' => 'active']);
        $pendingSchool = School::create(['name' => 'Pending Academy', 'slug' => 'pending-academy', 'status' => 'pending']);
        SchoolMembership::create(['user_id' => $user->id, 'school_id' => $activeSchool->id, 'role' => 'school_owner', 'is_active' => true]);
        SchoolMembership::create(['user_id' => $user->id, 'school_id' => $pendingSchool->id, 'role' => 'school_owner', 'is_active' => true]);

        $this->post('/login', [
            'email' => 'OWNER@example.com',
            'password' => 'Correct-Horse-42!',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Approved Academy')
            ->assertDontSee('Pending Academy');
    }

    public function test_invalid_login_is_rejected_and_dashboard_requires_authentication(): void
    {
        User::factory()->create([
            'email' => 'staff@example.com',
            'password' => bcrypt('Correct-Horse-42!'),
        ]);

        $this->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_sign_out_and_session_is_invalidated(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }


    public function test_forgot_password_sends_a_reset_notification_to_existing_account(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->post(route('password.email'), ['email' => 'RESET@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_token_changes_password_and_cannot_be_reused(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
        $notification = Notification::sent($user, ResetPassword::class)->first();
        $this->assertNotNull($notification);

        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'New-Secure-Password-42!',
            'password_confirmation' => 'New-Secure-Password-42!',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('New-Secure-Password-42!', $user->fresh()->password));

        $this->from(route('password.request'))
            ->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'Another-Secure-Password-43!',
                'password_confirmation' => 'Another-Secure-Password-43!',
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }


    public function test_unverified_users_are_redirected_from_dashboard_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email address');
    }

    public function test_user_can_resend_and_complete_signed_email_verification(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyEmail::class);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }


    public function test_school_owner_can_manage_only_their_own_school_branches(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Owner School', 'slug' => 'owner-school', 'status' => 'active']);
        $otherSchool = School::create(['name' => 'Other School', 'slug' => 'other-school', 'status' => 'active']);
        SchoolMembership::create([
            'user_id' => $owner->id, 'school_id' => $school->id,
            'role' => 'school_owner', 'is_active' => true,
        ]);

        $this->actingAs($owner)->get(route('schools.manage', $school))
            ->assertOk()->assertSee('Owner School')->assertSee('Add a branch');

        $this->actingAs($owner)->get(route('schools.manage', $otherSchool))
            ->assertForbidden();

        $this->actingAs($owner)->post(route('schools.branches.store', $school), [
            'name' => 'North Campus', 'code' => 'NORTH', 'phone' => '03001234567',
            'address' => 'Main Road',
        ])->assertRedirect(route('schools.manage', $school));

        $this->assertDatabaseHas('branches', [
            'school_id' => $school->id, 'name' => 'North Campus', 'code' => 'NORTH', 'is_active' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id, 'event' => 'school.branch.created',
        ]);
    }

    public function test_branch_scoped_staff_cannot_manage_school_or_branches(): void
    {
        $staff = User::factory()->create();
        $school = School::create(['name' => 'Staff School', 'slug' => 'staff-school', 'status' => 'active']);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Assigned Branch', 'code' => 'ASSIGNED']);
        SchoolMembership::create([
            'user_id' => $staff->id, 'school_id' => $school->id, 'branch_id' => $branch->id,
            'role' => 'school_admin', 'is_active' => true,
        ]);

        $this->actingAs($staff)->get(route('schools.manage', $school))->assertForbidden();
        $this->actingAs($staff)->post(route('schools.branches.store', $school), [
            'name' => 'Unauthorized Branch', 'code' => 'NOPE',
        ])->assertForbidden();

        $this->assertDatabaseMissing('branches', ['school_id' => $school->id, 'code' => 'NOPE']);
    }

    public function test_branch_updates_are_school_scoped_and_deactivation_preserves_records(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Branch School', 'slug' => 'branch-school', 'status' => 'active']);
        $otherSchool = School::create(['name' => 'Foreign School', 'slug' => 'foreign-school', 'status' => 'active']);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Central', 'code' => 'CENTRAL']);
        $foreignBranch = Branch::create(['school_id' => $otherSchool->id, 'name' => 'Foreign', 'code' => 'FOREIGN']);
        SchoolMembership::create([
            'user_id' => $owner->id, 'school_id' => $school->id,
            'role' => 'school_owner', 'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->put(route('schools.branches.update', [$school, $foreignBranch]), [
                'name' => 'Tampered', 'code' => 'TAMPERED',
            ])->assertNotFound();

        $this->actingAs($owner)
            ->post(route('schools.branches.deactivate', [$school, $branch]))
            ->assertRedirect(route('schools.manage', $school));

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id, 'school_id' => $school->id, 'is_active' => 0,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id, 'branch_id' => $branch->id,
            'event' => 'school.branch.deactivated',
        ]);
        $this->assertDatabaseHas('branches', ['id' => $foreignBranch->id, 'name' => 'Foreign']);
    }

    public function test_branch_code_must_be_unique_within_the_same_school(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Unique School', 'slug' => 'unique-school', 'status' => 'active']);
        Branch::create(['school_id' => $school->id, 'name' => 'Existing', 'code' => 'DUPLICATE']);
        SchoolMembership::create([
            'user_id' => $owner->id, 'school_id' => $school->id,
            'role' => 'school_owner', 'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->from(route('schools.manage', $school))
            ->post(route('schools.branches.store', $school), [
                'name' => 'Second Branch', 'code' => 'DUPLICATE',
            ])->assertRedirect(route('schools.manage', $school))
              ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('branches', 1);
    }


    public function test_school_owner_can_grant_verified_user_a_branch_scoped_role(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create(['email' => 'teacher@example.com']);
        $school = School::create(['name' => 'Staff Academy', 'slug' => 'staff-academy', 'status' => 'active']);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Main Campus', 'code' => 'MAIN']);
        SchoolMembership::create([
            'user_id' => $owner->id, 'school_id' => $school->id,
            'role' => 'school_owner', 'is_active' => true,
        ]);

        $this->actingAs($owner)->post(route('schools.staff.store', $school), [
            'email' => 'TEACHER@example.com', 'role' => 'teacher', 'branch_id' => $branch->id,
        ])->assertRedirect(route('schools.staff.index', $school));

        $this->assertDatabaseHas('school_user', [
            'user_id' => $staff->id, 'school_id' => $school->id,
            'branch_id' => $branch->id, 'role' => 'teacher', 'is_active' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id, 'event' => 'school.membership.activated',
        ]);
    }

    public function test_staff_access_requires_existing_verified_account_and_active_school_branch(): void
    {
        $owner = User::factory()->create();
        $unverified = User::factory()->unverified()->create(['email' => 'unverified@example.com']);
        $school = School::create(['name' => 'Verified Academy', 'slug' => 'verified-academy', 'status' => 'active']);
        $otherSchool = School::create(['name' => 'Another Academy', 'slug' => 'another-academy', 'status' => 'active']);
        $foreignBranch = Branch::create(['school_id' => $otherSchool->id, 'name' => 'Foreign', 'code' => 'FOREIGN']);
        SchoolMembership::create([
            'user_id' => $owner->id, 'school_id' => $school->id,
            'role' => 'school_owner', 'is_active' => true,
        ]);

        $this->actingAs($owner)->from(route('schools.staff.index', $school))
            ->post(route('schools.staff.store', $school), [
                'email' => 'missing@example.com', 'role' => 'teacher',
            ])->assertSessionHasErrors('email');

        $this->actingAs($owner)->from(route('schools.staff.index', $school))
            ->post(route('schools.staff.store', $school), [
                'email' => $unverified->email, 'role' => 'teacher',
            ])->assertSessionHasErrors('email');

        $this->actingAs($owner)->post(route('schools.staff.store', $school), [
            'email' => User::factory()->create()->email, 'role' => 'teacher', 'branch_id' => $foreignBranch->id,
        ])->assertStatus(422);

        $this->assertDatabaseCount('school_user', 1);
    }

    public function test_school_admin_cannot_appoint_another_school_admin(): void
    {
        $admin = User::factory()->create();
        $newUser = User::factory()->create();
        $school = School::create(['name' => 'Admin Academy', 'slug' => 'admin-academy', 'status' => 'active']);
        SchoolMembership::create([
            'user_id' => $admin->id, 'school_id' => $school->id,
            'role' => 'school_admin', 'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('schools.staff.store', $school), [
            'email' => $newUser->email, 'role' => 'school_admin',
        ])->assertForbidden();

        $this->assertDatabaseCount('school_user', 1);
    }

    public function test_school_owner_can_update_and_deactivate_staff_without_deleting_membership(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $school = School::create(['name' => 'Team Academy', 'slug' => 'team-academy', 'status' => 'active']);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'East', 'code' => 'EAST']);
        $membership = SchoolMembership::create([
            'user_id' => $staff->id, 'school_id' => $school->id,
            'role' => 'teacher', 'is_active' => true,
        ]);
        SchoolMembership::create([
            'user_id' => $owner->id, 'school_id' => $school->id,
            'role' => 'school_owner', 'is_active' => true,
        ]);

        $this->actingAs($owner)->put(route('schools.staff.update', [$school, $membership]), [
            'role' => 'accountant', 'branch_id' => $branch->id,
        ])->assertRedirect(route('schools.staff.index', $school));

        $this->assertDatabaseHas('school_user', [
            'id' => $membership->id, 'role' => 'accountant', 'branch_id' => $branch->id, 'is_active' => 1,
        ]);

        $this->actingAs($owner)->post(route('schools.staff.deactivate', [$school, $membership]))
            ->assertRedirect(route('schools.staff.index', $school));

        $this->assertDatabaseHas('school_user', [
            'id' => $membership->id, 'is_active' => 0,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id, 'event' => 'school.membership.deactivated',
        ]);
    }

    public function test_school_owner_membership_cannot_be_modified_or_deactivated_by_staff_tools(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Protected Academy', 'slug' => 'protected-academy', 'status' => 'active']);
        $ownerMembership = SchoolMembership::create([
            'user_id' => $owner->id, 'school_id' => $school->id,
            'role' => 'school_owner', 'is_active' => true,
        ]);

        $this->actingAs($owner)->put(route('schools.staff.update', [$school, $ownerMembership]), [
            'role' => 'teacher',
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('schools.staff.deactivate', [$school, $ownerMembership]))
            ->assertForbidden();

        $this->assertDatabaseHas('school_user', [
            'id' => $ownerMembership->id, 'role' => 'school_owner', 'is_active' => 1,
        ]);
    }


    public function test_school_wide_admin_can_view_staff_but_branch_staff_cannot(): void
    {
        $admin = User::factory()->create();
        $branchStaff = User::factory()->create(['email' => 'branch.teacher@example.com']);
        $school = School::create(['name' => 'Access Academy', 'slug' => 'access-academy', 'status' => 'active']);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'West', 'code' => 'WEST']);
        SchoolMembership::create([
            'user_id' => $admin->id, 'school_id' => $school->id,
            'role' => 'school_admin', 'is_active' => true,
        ]);
        SchoolMembership::create([
            'user_id' => $branchStaff->id, 'school_id' => $school->id,
            'branch_id' => $branch->id, 'role' => 'teacher', 'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('schools.staff.index', $school))
            ->assertOk()->assertSee('Staff and access')->assertSee('branch.teacher@example.com');

        $this->actingAs($branchStaff)->get(route('schools.staff.index', $school))
            ->assertForbidden();
    }


    public function test_school_owner_can_register_student_and_view_all_school_branches(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Student Academy', 'slug' => 'student-academy', 'status' => 'active']);
        $branchOne = Branch::create(['school_id' => $school->id, 'name' => 'North', 'code' => 'NORTH']);
        Branch::create(['school_id' => $school->id, 'name' => 'South', 'code' => 'SOUTH']);
        SchoolMembership::create(['user_id' => $owner->id, 'school_id' => $school->id, 'role' => 'school_owner', 'is_active' => true]);

        $this->actingAs($owner)->get(route('schools.students.index', $school))
            ->assertOk()->assertSee('Student register')->assertSee('North')->assertSee('South');

        $this->actingAs($owner)->post(route('schools.students.store', $school), [
            'admission_number' => 'STU-001', 'full_name' => 'Amina Khan',
            'date_of_birth' => '2015-04-12', 'gender' => 'female',
            'guardian_name' => 'Farooq Khan', 'guardian_phone' => '03001234567',
            'branch_id' => $branchOne->id,
        ])->assertRedirect(route('schools.students.index', $school));

        $this->assertDatabaseHas('students', [
            'school_id' => $school->id, 'branch_id' => $branchOne->id,
            'admission_number' => 'STU-001', 'full_name' => 'Amina Khan', 'created_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'school_id' => $school->id, 'branch_id' => $branchOne->id, 'event' => 'school.student.created',
        ]);
    }

    public function test_branch_staff_can_only_view_students_in_their_assigned_branch(): void
    {
        $teacher = User::factory()->create();
        $school = School::create(['name' => 'Branch Students Academy', 'slug' => 'branch-students-academy', 'status' => 'active']);
        $assigned = Branch::create(['school_id' => $school->id, 'name' => 'Assigned', 'code' => 'ASSIGNED']);
        $other = Branch::create(['school_id' => $school->id, 'name' => 'Other', 'code' => 'OTHER']);
        SchoolMembership::create(['user_id' => $teacher->id, 'school_id' => $school->id, 'branch_id' => $assigned->id, 'role' => 'teacher', 'is_active' => true]);
        \App\Models\Student::create(['school_id' => $school->id, 'branch_id' => $assigned->id, 'admission_number' => 'A-001', 'full_name' => 'Visible Student']);
        \App\Models\Student::create(['school_id' => $school->id, 'branch_id' => $other->id, 'admission_number' => 'B-001', 'full_name' => 'Hidden Student']);

        $this->actingAs($teacher)->get(route('schools.students.index', $school))
            ->assertOk()->assertSee('Visible Student')->assertDontSee('Hidden Student');

        $this->actingAs($teacher)->post(route('schools.students.store', $school), [
            'admission_number' => 'A-002', 'full_name' => 'Unauthorized Entry', 'branch_id' => $assigned->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('students', ['admission_number' => 'A-002']);
    }

    public function test_student_admission_number_is_unique_across_the_school(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Unique Students Academy', 'slug' => 'unique-students-academy', 'status' => 'active']);
        $first = Branch::create(['school_id' => $school->id, 'name' => 'First', 'code' => 'FIRST']);
        $second = Branch::create(['school_id' => $school->id, 'name' => 'Second', 'code' => 'SECOND']);
        SchoolMembership::create(['user_id' => $owner->id, 'school_id' => $school->id, 'role' => 'school_owner', 'is_active' => true]);
        \App\Models\Student::create(['school_id' => $school->id, 'branch_id' => $first->id, 'admission_number' => 'DUP-01', 'full_name' => 'Existing Student']);

        $this->actingAs($owner)->from(route('schools.students.index', $school))
            ->post(route('schools.students.store', $school), [
                'admission_number' => 'DUP-01', 'full_name' => 'Duplicate Student', 'branch_id' => $second->id,
            ])->assertRedirect(route('schools.students.index', $school))
              ->assertSessionHasErrors('admission_number');

        $this->assertDatabaseCount('students', 1);
    }

    public function test_student_cannot_be_assigned_to_another_school_or_inactive_branch(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Scoped Students Academy', 'slug' => 'scoped-students-academy', 'status' => 'active']);
        $otherSchool = School::create(['name' => 'Foreign Students Academy', 'slug' => 'foreign-students-academy', 'status' => 'active']);
        $foreign = Branch::create(['school_id' => $otherSchool->id, 'name' => 'Foreign', 'code' => 'FOREIGN']);
        $inactive = Branch::create(['school_id' => $school->id, 'name' => 'Inactive', 'code' => 'INACTIVE', 'is_active' => false]);
        SchoolMembership::create(['user_id' => $owner->id, 'school_id' => $school->id, 'role' => 'school_owner', 'is_active' => true]);

        $this->actingAs($owner)->post(route('schools.students.store', $school), [
            'admission_number' => 'X-001', 'full_name' => 'Foreign Branch Student', 'branch_id' => $foreign->id,
        ])->assertNotFound();
        $this->actingAs($owner)->post(route('schools.students.store', $school), [
            'admission_number' => 'X-002', 'full_name' => 'Inactive Branch Student', 'branch_id' => $inactive->id,
        ])->assertNotFound();

        $this->assertDatabaseCount('students', 0);
    }

    public function test_school_membership_is_required_to_open_student_register(): void
    {
        $user = User::factory()->create();
        $school = School::create(['name' => 'Private Register Academy', 'slug' => 'private-register-academy', 'status' => 'active']);

        $this->actingAs($user)->get(route('schools.students.index', $school))->assertForbidden();
    }



    public function test_school_owner_can_edit_and_deactivate_student_without_deleting_record(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Student Lifecycle Academy', 'slug' => 'student-lifecycle-academy', 'status' => 'active']);
        $branch = Branch::create(['school_id' => $school->id, 'name' => 'Main', 'code' => 'MAIN']);
        SchoolMembership::create(['user_id' => $owner->id, 'school_id' => $school->id, 'role' => 'school_owner', 'is_active' => true]);
        $student = \App\Models\Student::create([
            'school_id' => $school->id, 'branch_id' => $branch->id,
            'admission_number' => 'LIFE-001', 'full_name' => 'Old Name',
        ]);

        $this->actingAs($owner)->put(route('schools.students.update', [$school, $student]), [
            'admission_number' => 'LIFE-001', 'full_name' => 'Updated Name',
            'guardian_name' => 'Updated Guardian', 'branch_id' => $branch->id,
        ])->assertRedirect(route('schools.students.index', $school));

        $this->assertDatabaseHas('students', [
            'id' => $student->id, 'full_name' => 'Updated Name',
            'guardian_name' => 'Updated Guardian', 'updated_by' => $owner->id,
        ]);

        $this->actingAs($owner)->post(route('schools.students.deactivate', [$school, $student]))
            ->assertRedirect(route('schools.students.index', $school));

        $this->assertDatabaseHas('students', ['id' => $student->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'school.student.updated', 'subject_id' => (string) $student->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'school.student.deactivated', 'subject_id' => (string) $student->id]);
    }

    public function test_student_search_and_branch_filters_do_not_leak_other_branch_records(): void
    {
        $owner = User::factory()->create();
        $school = School::create(['name' => 'Student Search Academy', 'slug' => 'student-search-academy', 'status' => 'active']);
        $north = Branch::create(['school_id' => $school->id, 'name' => 'North', 'code' => 'NORTH']);
        $south = Branch::create(['school_id' => $school->id, 'name' => 'South', 'code' => 'SOUTH']);
        SchoolMembership::create(['user_id' => $owner->id, 'school_id' => $school->id, 'role' => 'school_owner', 'is_active' => true]);
        \App\Models\Student::create(['school_id' => $school->id, 'branch_id' => $north->id, 'admission_number' => 'N-100', 'full_name' => 'Nadia Khan']);
        \App\Models\Student::create(['school_id' => $school->id, 'branch_id' => $south->id, 'admission_number' => 'S-200', 'full_name' => 'Sadia Khan']);

        $this->actingAs($owner)->get(route('schools.students.index', [$school, 'q' => 'Nadia']))
            ->assertOk()->assertSee('Nadia Khan')->assertDontSee('Sadia Khan');

        $this->actingAs($owner)->get(route('schools.students.index', [$school, 'branch_id' => $north->id]))
            ->assertOk()->assertSee('Nadia Khan')->assertDontSee('Sadia Khan');
    }

    public function test_branch_staff_cannot_edit_or_deactivate_student_from_another_branch(): void
    {
        $teacher = User::factory()->create();
        $school = School::create(['name' => 'Student Edit Scope Academy', 'slug' => 'student-edit-scope-academy', 'status' => 'active']);
        $assigned = Branch::create(['school_id' => $school->id, 'name' => 'Assigned', 'code' => 'ASSIGNED']);
        $other = Branch::create(['school_id' => $school->id, 'name' => 'Other', 'code' => 'OTHER']);
        SchoolMembership::create(['user_id' => $teacher->id, 'school_id' => $school->id, 'branch_id' => $assigned->id, 'role' => 'teacher', 'is_active' => true]);
        $student = \App\Models\Student::create(['school_id' => $school->id, 'branch_id' => $other->id, 'admission_number' => 'OTHER-1', 'full_name' => 'Other Branch Student']);

        $this->actingAs($teacher)->get(route('schools.students.edit', [$school, $student]))->assertForbidden();
        $this->actingAs($teacher)->put(route('schools.students.update', [$school, $student]), [
            'admission_number' => 'OTHER-1', 'full_name' => 'Tampered', 'branch_id' => $assigned->id,
        ])->assertForbidden();
        $this->actingAs($teacher)->post(route('schools.students.deactivate', [$school, $student]))->assertForbidden();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'full_name' => 'Other Branch Student', 'status' => 'active']);
    }

}
