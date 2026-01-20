<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Lead;
use App\Models\Enrollment;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\FeeRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    /**
     * Property 17: Branch Data Isolation
     * For any branch-specific data access, users should only see data from their assigned branch, 
     * while owners should have consolidated access across all branches.
     * Validates: Requirements 14.5
     * 
     * Feature: education-management-system, Property 17: Branch Data Isolation
     */
    public function test_branch_relationships_work_correctly(): void
    {
        // Create branches
        $branch1 = Branch::create(['name' => 'Branch 1', 'status' => 'active']);
        $branch2 = Branch::create(['name' => 'Branch 2', 'status' => 'active']);

        // Create users for each branch
        $admin1 = User::factory()->create(['branch_id' => $branch1->id]);
        $admin1->assignRole('admin');
        
        $admin2 = User::factory()->create(['branch_id' => $branch2->id]);
        $admin2->assignRole('admin');

        $owner = User::factory()->create(['branch_id' => null]);
        $owner->assignRole('owner');

        // Test branch relationships
        $this->assertTrue($branch1->users->contains($admin1));
        $this->assertFalse($branch1->users->contains($admin2));
        $this->assertFalse($branch1->users->contains($owner)); // Owner has no specific branch

        // Test user branch access
        $this->assertTrue($admin1->canAccessBranch($branch1->id));
        $this->assertFalse($admin1->canAccessBranch($branch2->id));
        $this->assertTrue($owner->canAccessBranch($branch1->id));
        $this->assertTrue($owner->canAccessBranch($branch2->id));
    }

    public function test_student_batch_enrollment_relationships(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');

        $student = Student::create([
            'branch_id' => $branch->id,
            'name' => 'Test Student',
            'email' => 'student@test.com',
            'status' => 'active'
        ]);

        $batch = Batch::create([
            'branch_id' => $branch->id,
            'name' => 'Test Batch',
            'teacher_id' => $teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday', 'wednesday'],
            'start_date' => now(),
            'status' => 'active'
        ]);

        // Create enrollment
        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'enrolled_at' => now(),
            'status' => 'active'
        ]);

        // Test relationships
        $this->assertEquals($student->id, $enrollment->student->id);
        $this->assertEquals($batch->id, $enrollment->batch->id);
        $this->assertTrue($student->enrollments->contains($enrollment));
        $this->assertTrue($batch->enrollments->contains($enrollment));
        $this->assertTrue($student->batches->contains($batch));
        $this->assertTrue($batch->students->contains($student));
    }

    public function test_attendance_relationships(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');

        $student = Student::create([
            'branch_id' => $branch->id,
            'name' => 'Test Student',
            'email' => 'student@test.com',
            'status' => 'active'
        ]);

        $batch = Batch::create([
            'branch_id' => $branch->id,
            'name' => 'Test Batch',
            'teacher_id' => $teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
            'start_date' => now(),
            'status' => 'active'
        ]);

        $attendance = Attendance::create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'date' => now(),
            'status' => 'present',
            'marked_by' => $teacher->id
        ]);

        // Test relationships
        $this->assertEquals($student->id, $attendance->student->id);
        $this->assertEquals($batch->id, $attendance->batch->id);
        $this->assertEquals($teacher->id, $attendance->markedBy->id);
        $this->assertTrue($student->attendances->contains($attendance));
        $this->assertTrue($batch->attendances->contains($attendance));
        $this->assertTrue($teacher->markedAttendances->contains($attendance));
    }

    public function test_lead_conversion_relationships(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');

        $lead = Lead::create([
            'branch_id' => $branch->id,
            'name' => 'Test Lead',
            'phone' => '1234567890',
            'source' => 'call',
            'status' => 'new',
            'assigned_to' => $admin->id
        ]);

        // Test lead relationships before conversion
        $this->assertEquals($branch->id, $lead->branch->id);
        $this->assertEquals($admin->id, $lead->assignedTo->id);
        $this->assertTrue($branch->leads->contains($lead));
        $this->assertTrue($admin->assignedLeads->contains($lead));

        // Convert lead to student
        $student = $lead->convertToStudent(['email' => 'converted@test.com']);

        // Test relationships after conversion
        $this->assertEquals('converted', $lead->fresh()->status);
        $this->assertEquals($student->id, $lead->fresh()->converted_to_student_id);
        $this->assertEquals($lead->id, $student->leadRecord->id);
    }

    public function test_fee_and_fee_record_relationships(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');

        $student = Student::create([
            'branch_id' => $branch->id,
            'name' => 'Test Student',
            'email' => 'student@test.com',
            'status' => 'active'
        ]);

        $batch = Batch::create([
            'branch_id' => $branch->id,
            'name' => 'Test Batch',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
            'start_date' => now(),
            'status' => 'active'
        ]);

        $fee = Fee::create([
            'branch_id' => $branch->id,
            'name' => 'Monthly Fee',
            'amount' => 1000.00,
            'type' => 'monthly',
            'applicable_to' => 'batch',
            'batch_id' => $batch->id,
            'status' => 'active'
        ]);

        $feeRecord = FeeRecord::create([
            'student_id' => $student->id,
            'fee_id' => $fee->id,
            'amount' => 1000.00,
            'due_date' => now()->addDays(30),
            'status' => 'pending',
            'recorded_by' => $admin->id
        ]);

        // Test relationships
        $this->assertEquals($branch->id, $fee->branch->id);
        $this->assertEquals($batch->id, $fee->batch->id);
        $this->assertEquals($student->id, $feeRecord->student->id);
        $this->assertEquals($fee->id, $feeRecord->fee->id);
        $this->assertEquals($admin->id, $feeRecord->recordedBy->id);
        
        $this->assertTrue($branch->fees->contains($fee));
        $this->assertTrue($batch->fees->contains($fee));
        $this->assertTrue($student->feeRecords->contains($feeRecord));
        $this->assertTrue($fee->feeRecords->contains($feeRecord));
        $this->assertTrue($admin->recordedFeeRecords->contains($feeRecord));
    }

    public function test_global_scopes_for_branch_isolation(): void
    {
        // Create two branches with data
        $branch1 = Branch::create(['name' => 'Branch 1', 'status' => 'active']);
        $branch2 = Branch::create(['name' => 'Branch 2', 'status' => 'active']);

        $student1 = Student::create([
            'branch_id' => $branch1->id,
            'name' => 'Student 1',
            'email' => 'student1@test.com',
            'status' => 'active'
        ]);

        $student2 = Student::create([
            'branch_id' => $branch2->id,
            'name' => 'Student 2',
            'email' => 'student2@test.com',
            'status' => 'active'
        ]);

        // Test without authentication (should see all)
        $this->assertEquals(2, Student::count());

        // Test with branch admin authentication
        $admin1 = User::factory()->create(['branch_id' => $branch1->id]);
        $admin1->assignRole('admin');
        $this->actingAs($admin1);

        // Global scope should filter to branch 1 only
        $this->assertEquals(1, Student::count());
        $this->assertEquals($student1->id, Student::first()->id);

        // Test with owner authentication (should see all)
        $owner = User::factory()->create(['branch_id' => null]);
        $owner->assignRole('owner');
        $this->actingAs($owner);

        $this->assertEquals(2, Student::count());
    }

    public function test_model_helper_methods(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $teacher = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teacher->assignRole('teacher');

        $student = Student::create([
            'branch_id' => $branch->id,
            'name' => 'Test Student',
            'email' => 'student@test.com',
            'status' => 'active'
        ]);

        $batch = Batch::create([
            'branch_id' => $branch->id,
            'name' => 'Test Batch',
            'teacher_id' => $teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
            'start_date' => now(),
            'max_students' => 30,
            'status' => 'active'
        ]);

        // Test student helper methods
        $this->assertTrue($student->isActive());
        $this->assertEquals(0, $student->getAttendancePercentage());

        // Test batch helper methods
        $this->assertTrue($batch->isActive());
        $this->assertEquals(0, $batch->getCurrentEnrollmentCount());
        $this->assertTrue($batch->hasCapacity());
        $this->assertEquals(30, $batch->getAvailableSpots());

        // Test user helper methods
        $this->assertTrue($teacher->isActive());
        $this->assertTrue($teacher->isTeacher());
        $this->assertFalse($teacher->isOwner());
        $this->assertTrue($teacher->canAccessBranch($branch->id));
    }
}