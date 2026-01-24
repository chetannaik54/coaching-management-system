<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\EnrollmentService;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\User;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

class EnrollmentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $enrollmentService;
    protected $branch;
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enrollmentService = new EnrollmentService();

        // Create roles and permissions
        if (!\Spatie\Permission\Models\Role::where('name', 'admin')->exists()) {
            \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        }

        $permissions = ['enrollments.create', 'enrollments.view', 'enrollments.edit', 'enrollments.delete'];
        foreach ($permissions as $permission) {
            if (!\Spatie\Permission\Models\Permission::where('name', $permission)->exists()) {
                \Spatie\Permission\Models\Permission::create(['name' => $permission]);
            }
        }

        $this->branch = Branch::factory()->create(['status' => 'active']);
        $this->admin = User::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);
        $this->admin->assignRole('admin');

        $this->actingAs($this->admin);
    }

    /** @test */
    public function it_can_enroll_a_student_in_a_batch()
    {
        $student = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 10
        ]);

        $result = $this->enrollmentService->enrollStudent($student, $batch);

        $this->assertTrue($result['success']);
        $this->assertEquals('Student enrolled successfully', $result['message']);
        $this->assertInstanceOf(Enrollment::class, $result['enrollment']);
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'status' => 'active'
        ]);
    }

    /** @test */
    public function it_prevents_duplicate_enrollments()
    {
        $student = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 10
        ]);

        // First enrollment should succeed
        $result1 = $this->enrollmentService->enrollStudent($student, $batch);
        $this->assertTrue($result1['success']);

        // Second enrollment should fail
        $result2 = $this->enrollmentService->enrollStudent($student, $batch);
        $this->assertFalse($result2['success']);
        $this->assertStringContainsString('already enrolled', $result2['message']);
    }

    /** @test */
    public function it_enforces_batch_capacity_limits()
    {
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 2
        ]);

        $student1 = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $student2 = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $student3 = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        // First two enrollments should succeed
        $result1 = $this->enrollmentService->enrollStudent($student1, $batch);
        $this->assertTrue($result1['success']);

        $result2 = $this->enrollmentService->enrollStudent($student2, $batch);
        $this->assertTrue($result2['success']);

        // Third enrollment should fail due to capacity
        $result3 = $this->enrollmentService->enrollStudent($student3, $batch);
        $this->assertFalse($result3['success']);
        $this->assertStringContainsString('full capacity', $result3['message']);
    }

    /** @test */
    public function it_validates_student_and_batch_status()
    {
        $inactiveStudent = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'inactive'
        ]);

        $inactiveBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'inactive'
        ]);

        $activeStudent = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $activeBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        // Inactive student should fail
        $result1 = $this->enrollmentService->enrollStudent($inactiveStudent, $activeBatch);
        $this->assertFalse($result1['success']);
        $this->assertStringContainsString('not active', $result1['message']);

        // Inactive batch should fail
        $result2 = $this->enrollmentService->enrollStudent($activeStudent, $inactiveBatch);
        $this->assertFalse($result2['success']);
        $this->assertStringContainsString('not active', $result2['message']);
    }

    /** @test */
    public function it_can_bulk_enroll_students()
    {
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 10
        ]);

        $students = Student::factory()->count(3)->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $results = $this->enrollmentService->bulkEnrollStudents($students, $batch);

        $this->assertEquals(3, $results['total_attempted']);
        $this->assertEquals(3, $results['successful']);
        $this->assertEquals(0, $results['failed']);
        $this->assertEquals(0, $results['skipped']);
        $this->assertEquals(3, count($results['enrollments']));
    }

    /** @test */
    public function it_handles_mixed_results_in_bulk_enrollment()
    {
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 2
        ]);

        $activeStudent = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $inactiveStudent = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'inactive'
        ]);

        // Pre-enroll one student
        Enrollment::factory()->create([
            'student_id' => $activeStudent->id,
            'batch_id' => $batch->id,
            'status' => 'active'
        ]);

        $newStudent1 = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $newStudent2 = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $students = collect([$activeStudent, $inactiveStudent, $newStudent1, $newStudent2]);

        $results = $this->enrollmentService->bulkEnrollStudents($students, $batch);

        $this->assertEquals(4, $results['total_attempted']);
        $this->assertEquals(1, $results['successful']); // Only newStudent1 should succeed
        $this->assertEquals(1, $results['failed']); // inactiveStudent should fail
        $this->assertEquals(1, $results['skipped']); // activeStudent already enrolled
        $this->assertEquals(1, $results['capacity_exceeded']); // newStudent2 exceeds capacity
    }

    /** @test */
    public function it_can_transfer_student_between_batches()
    {
        $student = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $fromBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'name' => 'Math Batch A'
        ]);

        $toBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'name' => 'Math Batch B'
        ]);

        // First enroll student in fromBatch
        $this->enrollmentService->enrollStudent($student, $fromBatch);

        // Transfer to toBatch
        $result = $this->enrollmentService->transferStudent($student, $fromBatch, $toBatch);

        $this->assertTrue($result['success']);
        $this->assertEquals('Student transferred successfully', $result['message']);

        // Check that old enrollment is marked as transferred
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'batch_id' => $fromBatch->id,
            'status' => 'transferred'
        ]);

        // Check that new enrollment is active
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'batch_id' => $toBatch->id,
            'status' => 'active'
        ]);
    }

    /** @test */
    public function it_generates_batch_enrollment_statistics()
    {
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 10
        ]);

        // Create various enrollments
        Enrollment::factory()->count(3)->create([
            'batch_id' => $batch->id,
            'status' => 'active'
        ]);

        Enrollment::factory()->count(2)->create([
            'batch_id' => $batch->id,
            'status' => 'completed'
        ]);

        Enrollment::factory()->create([
            'batch_id' => $batch->id,
            'status' => 'dropped'
        ]);

        $stats = $this->enrollmentService->getBatchEnrollmentStats($batch);

        $this->assertEquals(6, $stats['total_enrollments']);
        $this->assertEquals(3, $stats['active_enrollments']);
        $this->assertEquals(2, $stats['completed_enrollments']);
        $this->assertEquals(1, $stats['dropped_enrollments']);
        $this->assertEquals(30.0, $stats['capacity_utilization']); // 3/10 * 100
        $this->assertEquals(7, $stats['available_spots']); // 10 - 3
    }

    /** @test */
    public function it_gets_eligible_students_for_batch()
    {
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $eligibleStudent = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $enrolledStudent = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $inactiveStudent = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'inactive'
        ]);

        // Enroll one student
        Enrollment::factory()->create([
            'student_id' => $enrolledStudent->id,
            'batch_id' => $batch->id,
            'status' => 'active'
        ]);

        $eligibleStudents = $this->enrollmentService->getEligibleStudents($batch);

        $this->assertEquals(1, $eligibleStudents->count());
        $this->assertTrue($eligibleStudents->contains('id', $eligibleStudent->id));
        $this->assertFalse($eligibleStudents->contains('id', $enrolledStudent->id));
        $this->assertFalse($eligibleStudents->contains('id', $inactiveStudent->id));
    }

    /** @test */
    public function it_checks_batch_capacity()
    {
        $limitedBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 5
        ]);

        $unlimitedBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'max_students' => 999999 // Very large number to simulate unlimited
        ]);

        // Create 3 enrollments for limited batch
        Enrollment::factory()->count(3)->create([
            'batch_id' => $limitedBatch->id,
            'status' => 'active'
        ]);

        // Limited batch should have capacity for 1 more
        $this->assertTrue($this->enrollmentService->hasCapacity($limitedBatch, 1));
        $this->assertTrue($this->enrollmentService->hasCapacity($limitedBatch, 2));
        $this->assertFalse($this->enrollmentService->hasCapacity($limitedBatch, 3));

        // Unlimited batch should always have capacity
        $this->assertTrue($this->enrollmentService->hasCapacity($unlimitedBatch, 100));
    }

    /** @test */
    public function it_gets_student_enrollment_history()
    {
        $student = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $batch1 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        $batch2 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'active'
        ]);

        // Create enrollments
        Enrollment::factory()->create([
            'student_id' => $student->id,
            'batch_id' => $batch1->id,
            'status' => 'completed',
            'enrolled_at' => now()->subDays(30)
        ]);

        Enrollment::factory()->create([
            'student_id' => $student->id,
            'batch_id' => $batch2->id,
            'status' => 'active',
            'enrolled_at' => now()->subDays(10)
        ]);

        $history = $this->enrollmentService->getStudentEnrollmentHistory($student);

        $this->assertEquals(2, $history->count());
        // Should be ordered by enrolled_at desc (most recent first)
        $this->assertEquals($batch2->id, $history->first()->batch_id);
        $this->assertEquals($batch1->id, $history->last()->batch_id);
    }
}