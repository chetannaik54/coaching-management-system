<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\FeeRecord;
use App\Models\Lead;
use App\Models\Branch;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class DashboardDataAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected $dashboardService;

    protected function setUp(): void
    {
        parent::setUp();
        // $this->dashboardService = app(DashboardService::class);
        
        // Create roles
        Role::create(['name' => 'owner']);
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
    }

    /**
     * Property 18: Dashboard Data Accuracy
     * 
     * Tests that dashboard statistics accurately reflect the actual data in the database.
     * This property ensures that all dashboard calculations are mathematically correct
     * and consistent with the underlying data.
     */
    public function test_owner_dashboard_statistics_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $owner = User::factory()->create(['branch_id' => $branch->id]);
        $owner->assignRole('owner');
        
        // Create students, teachers, batches
        $students = Student::factory()->count(10)->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teachers = User::factory()->count(3)->create(['branch_id' => $branch->id]);
        $teachers->each(fn($teacher) => $teacher->assignRole('teacher'));
        
        $batches = Batch::factory()->count(5)->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teachers->random()->id,
            'status' => 'active'
        ]);
        
        $leads = Lead::factory()->count(7)->create([
            'branch_id' => $branch->id,
            'status' => 'pending'
        ]);

        // Act as owner and get dashboard data
        $this->actingAs($owner);
        $dashboardData = $this->dashboardService->getOwnerDashboardData();

        // Verify statistics accuracy
        $this->assertEquals(10, $dashboardData['stats']['total_students']);
        $this->assertEquals(3, $dashboardData['stats']['total_teachers']);
        $this->assertEquals(5, $dashboardData['stats']['total_batches']);
        $this->assertEquals(1, $dashboardData['stats']['total_branches']);
        $this->assertEquals(7, $dashboardData['stats']['pending_leads']);
    }

    public function test_admin_dashboard_statistics_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        // Create branch-specific data
        $students = Student::factory()->count(8)->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teachers = User::factory()->count(2)->create(['branch_id' => $branch->id]);
        $teachers->each(fn($teacher) => $teacher->assignRole('teacher'));
        
        $batches = Batch::factory()->count(4)->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teachers->random()->id,
            'status' => 'active'
        ]);
        
        $leads = Lead::factory()->count(5)->create([
            'branch_id' => $branch->id,
            'status' => 'pending'
        ]);

        // Act as admin and get dashboard data
        $this->actingAs($admin);
        $dashboardData = $this->dashboardService->getAdminDashboardData();

        // Verify branch-specific statistics accuracy
        $this->assertEquals(8, $dashboardData['stats']['total_students']);
        $this->assertEquals(2, $dashboardData['stats']['total_teachers']);
        $this->assertEquals(4, $dashboardData['stats']['total_batches']);
        $this->assertEquals(5, $dashboardData['stats']['pending_leads']);
    }

    public function test_teacher_dashboard_statistics_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        
        // Create teacher's batches
        $batches = Batch::factory()->count(3)->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teacher->id,
            'status' => 'active'
        ]);
        
        // Create students and enroll them
        $students = Student::factory()->count(15)->create(['branch_id' => $branch->id, 'status' => 'active']);
        
        // Enroll students in batches (5 students per batch)
        foreach ($batches as $index => $batch) {
            $batchStudents = $students->slice($index * 5, 5);
            foreach ($batchStudents as $student) {
                $batch->enrollments()->create([
                    'student_id' => $student->id,
                    'enrolled_at' => now(),
                    'status' => 'active'
                ]);
            }
        }

        // Act as teacher and get dashboard data
        $this->actingAs($teacher);
        $dashboardData = $this->dashboardService->getTeacherDashboardData();

        // Verify teacher-specific statistics accuracy
        $this->assertEquals(3, count($dashboardData['my_batches']));
        
        // Verify each batch has correct student count
        foreach ($dashboardData['my_batches'] as $batchData) {
            $this->assertEquals(5, $batchData['student_count']);
        }
    }

    public function test_student_dashboard_statistics_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $user = User::factory()->create(['branch_id' => $branch->id]);
        $user->assignRole('student');
        
        $student = Student::factory()->create([
            'branch_id' => $branch->id,
            'email' => $user->email,
            'status' => 'active'
        ]);
        
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        
        // Create batches and enroll student
        $batches = Batch::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'teacher_id' => $teacher->id,
            'status' => 'active'
        ]);
        
        foreach ($batches as $batch) {
            $batch->enrollments()->create([
                'student_id' => $student->id,
                'enrolled_at' => now(),
                'status' => 'active'
            ]);
        }
        
        // Create attendance records
        foreach ($batches as $batch) {
            // Create 10 attendance records per batch (8 present, 2 absent)
            for ($i = 0; $i < 10; $i++) {
                Attendance::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'date' => now()->subDays($i),
                    'status' => $i < 8 ? 'present' : 'absent'
                ]);
            }
        }

        // Act as student and get dashboard data
        $this->actingAs($user);
        $dashboardData = $this->dashboardService->getStudentDashboardData();

        // Verify student-specific statistics accuracy
        $this->assertEquals(2, count($dashboardData['my_batches']));
        
        // Verify attendance calculations
        $this->assertEquals(20, $dashboardData['attendance_summary']['total_sessions']);
        $this->assertEquals(16, $dashboardData['attendance_summary']['present_sessions']);
        $this->assertEquals(4, $dashboardData['attendance_summary']['absent_sessions']);
        $this->assertEquals(80.0, $dashboardData['attendance_summary']['overall_percentage']);
    }

    public function test_attendance_percentage_calculations_are_accurate()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $student = Student::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $batch = Batch::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        
        // Enroll student
        $batch->enrollments()->create([
            'student_id' => $student->id,
            'enrolled_at' => now(),
            'status' => 'active'
        ]);
        
        // Create specific attendance pattern: 7 present, 3 absent = 70%
        for ($i = 0; $i < 10; $i++) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'date' => now()->subDays($i),
                'status' => $i < 7 ? 'present' : 'absent'
            ]);
        }

        // Test the calculation
        $calculatedPercentage = $student->getAttendancePercentage($batch->id);
        $this->assertEquals(70.0, $calculatedPercentage);
    }

    public function test_fee_collection_calculations_are_accurate()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $students = Student::factory()->count(5)->create(['branch_id' => $branch->id]);
        
        $currentMonth = now()->startOfMonth();
        $totalExpected = 0;
        
        // Create fee records for current month
        foreach ($students as $student) {
            $amount = rand(1000, 5000);
            $totalExpected += $amount;
            
            FeeRecord::factory()->create([
                'student_id' => $student->id,
                'amount_paid' => $amount,
                'payment_date' => $currentMonth->copy()->addDays(rand(1, 15))
            ]);
        }
        
        // Create admin user
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        // Get dashboard data
        $this->actingAs($admin);
        $dashboardData = $this->dashboardService->getAdminDashboardData();
        
        // Verify fee collection accuracy
        $this->assertEquals($totalExpected, $dashboardData['fee_collection']['collected']);
    }

    public function test_dashboard_data_consistency_across_roles()
    {
        // Create shared test data
        $branch = Branch::factory()->create();
        $students = Student::factory()->count(10)->create(['branch_id' => $branch->id, 'status' => 'active']);
        $batches = Batch::factory()->count(5)->create(['branch_id' => $branch->id, 'status' => 'active']);
        
        // Create users with different roles
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        // Get dashboard data for both roles
        $this->actingAs($owner);
        $ownerData = $this->dashboardService->getOwnerDashboardData();
        
        $this->actingAs($admin);
        $adminData = $this->dashboardService->getAdminDashboardData();
        
        // Verify consistency for branch-specific data
        $this->assertEquals($adminData['stats']['total_students'], 10);
        $this->assertEquals($adminData['stats']['total_batches'], 5);
        
        // Owner should see system-wide data (including this branch)
        $this->assertGreaterThanOrEqual($adminData['stats']['total_students'], $ownerData['stats']['total_students']);
        $this->assertGreaterThanOrEqual($adminData['stats']['total_batches'], $ownerData['stats']['total_batches']);
    }

    public function test_dashboard_handles_empty_data_gracefully()
    {
        // Create users with no associated data
        $branch = Branch::factory()->create();
        
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        
        $studentUser = User::factory()->create(['branch_id' => $branch->id]);
        $studentUser->assignRole('student');
        
        // Get dashboard data for all roles
        $this->actingAs($owner);
        $ownerData = $this->dashboardService->getOwnerDashboardData();
        
        $this->actingAs($admin);
        $adminData = $this->dashboardService->getAdminDashboardData();
        
        $this->actingAs($teacher);
        $teacherData = $this->dashboardService->getTeacherDashboardData();
        
        $this->actingAs($studentUser);
        $studentData = $this->dashboardService->getStudentDashboardData();
        
        // Verify all dashboards handle empty data without errors
        $this->assertIsArray($ownerData);
        $this->assertIsArray($adminData);
        $this->assertIsArray($teacherData);
        $this->assertIsArray($studentData);
        
        // Verify zero counts for empty data
        $this->assertEquals(0, $ownerData['stats']['total_students']);
        $this->assertEquals(0, $adminData['stats']['total_students']);
        $this->assertEquals(0, count($teacherData['my_batches']));
    }
}