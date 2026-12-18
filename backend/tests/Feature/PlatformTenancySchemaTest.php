<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\School;
use App\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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
}
