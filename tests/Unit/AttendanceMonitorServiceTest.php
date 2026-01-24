<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\AttendanceMonitorService;
use App\Repositories\AttendanceThresholdRepository;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\AttendanceThreshold;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class AttendanceMonitorServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceMonitorService $service;
    protected AttendanceThresholdRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
        Role::create(['name' => 'owner']);

        $this->repository = new AttendanceThresholdRepository(new AttendanceThreshold());
        $this->service = new AttendanceMonitorService($this->repository);
    }

    public function test_can_get_default_threshold()
    {
        // Test default threshold when no threshold is set
        $threshold = $this->service->getThreshold(null);
        $this->assertEquals(5, $threshold); // Default threshold should be 5
    }

    public function test_can_update_global_threshold()
    {
        // Create an admin user
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $this->actingAs($admin);

        // Update global threshold
        $result = $this->service->updateThreshold(null, 10);
        
        $this->assertTrue($result);
        $this->assertEquals(10, $this->service->getThreshold(null));
    }

    public function test_can_update_batch_specific_threshold()
    {
        // Create an admin user and batch
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        $this->actingAs($admin);

        // Update batch-specific threshold
        $result = $this->service->updateThreshold($batch->id, 8);
        
        $this->assertTrue($result);
        $this->assertEquals(8, $this->service->getThreshold($batch->id));
    }

    public function test_unauthorized_user_cannot_update_threshold()
    {
        // Create a student user
        $branch = Branch::factory()->create();
        $student = User::factory()->create(['branch_id' => $branch->id]);
        $student->assignRole('student');
        
        $this->actingAs($student);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $this->service->updateThreshold(null, 10);
    }

    public function test_can_check_student_thresholds()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        $student = Student::factory()->create(['branch_id' => $branch->id]);
        
        // Enroll student in batch
        $student->batches()->attach($batch->id, [
            'enrolled_at' => now(),
            'status' => 'active'
        ]);

        // Create attendance records (6 absences, threshold is 5)
        for ($i = 0; $i < 6; $i++) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'status' => 'absent',
                'date' => now()->subDays($i)
            ]);
        }

        // Set threshold - create an admin user first
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        AttendanceThreshold::factory()->create([
            'user_id' => $admin->id,
            'batch_id' => null, // Global threshold
            'threshold_count' => 5,
            'alert_enabled' => true,
            'created_by' => $admin->id
        ]);

        $students = new Collection([$student]);
        $alerts = $this->service->checkThresholds($students);

        $this->assertGreaterThan(0, $alerts->count());
        $this->assertEquals('global', $alerts->first()['type']);
        $this->assertEquals(6, $alerts->first()['absence_count']);
        $this->assertEquals(5, $alerts->first()['threshold']);
    }

    public function test_can_get_students_exceeding_threshold()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        $owner = User::factory()->create(['branch_id' => $branch->id]);
        $owner->assignRole('owner');
        
        // Authenticate the owner user to bypass branch isolation
        $this->actingAs($owner);
        
        // Create student with many absences
        $studentWithManyAbsences = Student::factory()->active()->create(['branch_id' => $branch->id]);
        $studentWithManyAbsences->batches()->attach($batch->id, [
            'enrolled_at' => now(),
            'status' => 'active'
        ]);

        // Create 8 absence records
        for ($i = 0; $i < 8; $i++) {
            Attendance::factory()->create([
                'student_id' => $studentWithManyAbsences->id,
                'batch_id' => $batch->id,
                'status' => 'absent',
                'date' => now()->subDays($i)
            ]);
        }

        // Set threshold
        AttendanceThreshold::factory()->create([
            'user_id' => $owner->id,
            'batch_id' => null,
            'threshold_count' => 5,
            'alert_enabled' => true,
            'created_by' => $owner->id
        ]);

        $exceedingStudents = $this->service->getStudentsExceedingThreshold();

        $this->assertGreaterThanOrEqual(1, $exceedingStudents->count());
        $this->assertTrue($exceedingStudents->contains('id', $studentWithManyAbsences->id));
    }

    public function test_can_get_dashboard_alerts_for_student()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $user->assignRole('student');
        
        $student = Student::factory()->create([
            'branch_id' => $branch->id,
            'email' => $user->email
        ]);
        
        $student->batches()->attach($batch->id, [
            'enrolled_at' => now(),
            'status' => 'active'
        ]);

        // Create attendance records (6 absences)
        for ($i = 0; $i < 6; $i++) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'status' => 'absent',
                'date' => now()->subDays($i)
            ]);
        }

        // Set threshold - create an admin user first
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        AttendanceThreshold::factory()->create([
            'user_id' => $admin->id,
            'batch_id' => null,
            'threshold_count' => 5,
            'alert_enabled' => true,
            'created_by' => $admin->id
        ]);

        $alerts = $this->service->getAlertsForDashboard($user);

        $this->assertGreaterThan(0, $alerts->count());
    }

    public function test_can_get_attendance_stats()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        $owner = User::factory()->create(['branch_id' => $branch->id]);
        $owner->assignRole('owner');
        
        // Authenticate the owner user to bypass branch isolation
        $this->actingAs($owner);
        
        // Create 2 students with many absences (exceeding threshold)
        for ($i = 0; $i < 2; $i++) {
            $student = Student::factory()->active()->create(['branch_id' => $branch->id]);
            $student->batches()->attach($batch->id, [
                'enrolled_at' => now(),
                'status' => 'active'
            ]);

            // Create 8 absence records for each student
            for ($j = 0; $j < 8; $j++) {
                Attendance::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'status' => 'absent',
                    'date' => now()->subDays($j)
                ]);
            }
        }

        // Set threshold
        AttendanceThreshold::factory()->create([
            'user_id' => $owner->id,
            'batch_id' => null,
            'threshold_count' => 5,
            'alert_enabled' => true,
            'created_by' => $owner->id
        ]);

        $stats = $this->service->getAttendanceStats($batch->id);

        $this->assertEquals(2, $stats['total_students']);
        $this->assertEquals(2, $stats['students_exceeding_threshold']);
        $this->assertEquals(100.0, $stats['percentage_at_risk']);
        $this->assertEquals(5, $stats['threshold']);
    }

    public function test_validates_threshold_range()
    {
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $this->actingAs($admin);

        // Test invalid threshold (too low)
        $this->expectException(\InvalidArgumentException::class);
        $this->service->updateThreshold(null, 0);
    }

    public function test_validates_threshold_range_too_high()
    {
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $this->actingAs($admin);

        // Test invalid threshold (too high)
        $this->expectException(\InvalidArgumentException::class);
        $this->service->updateThreshold(null, 101);
    }
}