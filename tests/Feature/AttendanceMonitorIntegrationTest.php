<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\AttendanceMonitorService;
use App\Repositories\AttendanceThresholdRepository;
use App\View\Components\AttendanceAlertComponent;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\AttendanceThreshold;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class AttendanceMonitorIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceMonitorService $service;
    protected User $admin;
    protected User $teacher;
    protected User $studentUser;
    protected Student $student;
    protected Batch $batch;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
        Role::create(['name' => 'owner']);

        // Create test data
        $this->branch = Branch::factory()->create();
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
        
        $this->teacher = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->teacher->assignRole('teacher');
        
        $this->studentUser = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->studentUser->assignRole('student');
        
        $this->student = Student::factory()->create([
            'branch_id' => $this->branch->id,
            'email' => $this->studentUser->email
        ]);
        
        $this->batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id
        ]);
        
        // Initialize service
        $this->service = app(AttendanceMonitorService::class);
    }

    public function test_attendance_monitoring_integration()
    {
        // Create attendance threshold
        $threshold = AttendanceThreshold::factory()->create([
            'user_id' => $this->admin->id,
            'batch_id' => $this->batch->id,
            'absence_limit' => 3,
            'is_enabled' => true
        ]);
        
        // Create attendance records that exceed threshold
        for ($i = 0; $i < 4; $i++) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => now()->subDays($i),
                'status' => 'absent'
            ]);
        }
        
        // Test monitoring service
        $alerts = $this->service->getAttendanceAlerts($this->batch->id);
        
        $this->assertNotEmpty($alerts);
        $this->assertEquals($this->student->id, $alerts[0]['student_id']);
    }

    public function test_attendance_alert_component_integration()
    {
        // Create threshold and attendance data
        AttendanceThreshold::factory()->create([
            'user_id' => $this->admin->id,
            'batch_id' => $this->batch->id,
            'absence_limit' => 2,
            'is_enabled' => true
        ]);
        
        // Create attendance that exceeds threshold
        for ($i = 0; $i < 3; $i++) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => now()->subDays($i),
                'status' => 'absent'
            ]);
        }
        
        // Test component
        $component = new AttendanceAlertComponent();
        $alerts = $component->getAlerts();
        
        $this->assertNotEmpty($alerts);
    }
}