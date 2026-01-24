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
use App\Events\AttendanceMarked;
use App\Events\StudentEnrolled;
use App\Events\FeePaymentReceived;
use App\Events\LeadStatusChanged;
use App\Services\RealTimeService;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Cache;

/**
 * **Feature: education-management-system, Property 1: Real-time Data Consistency**
 * 
 * For any system action that modifies data, all related views and portals should 
 * reflect the changes immediately without requiring manual refresh.
 * **Validates: Requirements 1.2, 4.2, 15.4**
 */
class RealTimeDataConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected $realTimeService;
    protected $dashboardService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->realTimeService = app(RealTimeService::class);
        // $this->dashboardService = app(DashboardService::class);
        
        // Create test branch and users
        $this->branch = Branch::factory()->create();
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
        
        $this->teacher = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->teacher->assignRole('teacher');
    }

    /**
     * Test that attendance marking triggers real-time updates
     */
    public function test_attendance_marking_triggers_realtime_updates()
    {
        Event::fake();
        
        // Create test data
        $student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id
        ]);
        
        // Mark attendance
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'date' => now()->format('Y-m-d'),
            'status' => 'present',
            'marked_by' => $this->teacher->id,
        ]);
        
        // Verify event was dispatched
        Event::assertDispatched(AttendanceMarked::class, function ($event) use ($attendance) {
            return $event->attendance->id === $attendance->id;
        });
        
        // Verify cache is cleared for affected users
        $this->assertNull(Cache::get('admin_dashboard_data_' . $this->branch->id));
        $this->assertNull(Cache::get('teacher_dashboard_data_' . $this->teacher->id));
    }

    /**
     * Test that student enrollment triggers real-time updates
     */
    public function test_student_enrollment_triggers_realtime_updates()
    {
        Event::fake();
        
        // Create test data
        $student = Student::factory()->create(['branch_id' => $this->branch->id]);
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id
        ]);
        
        // Enroll student
        $enrollment = $student->batches()->attach($batch->id, [
            'enrolled_at' => now(),
            'status' => 'active'
        ]);
        
        // Create enrollment model to trigger event
        $enrollmentModel = \App\Models\Enrollment::create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'enrolled_at' => now(),
            'status' => 'active'
        ]);
        
        // Verify event was dispatched
        Event::assertDispatched(StudentEnrolled::class);
    }

    /**
     * Test that fee payment triggers real-time updates
     */
    public function test_fee_payment_triggers_realtime_updates()
    {
        Event::fake();
        
        // Create test data
        $student = Student::factory()->create(['branch_id' => $this->branch->id]);
        
        // Create fee record and update payment
        $feeRecord = FeeRecord::factory()->create([
            'student_id' => $student->id,
            'amount' => 1000,
            'paid_amount' => 0,
            'status' => 'pending'
        ]);
        
        // Update payment amount (should trigger event)
        $feeRecord->update(['paid_amount' => 500]);
        
        // Verify event was dispatched
        Event::assertDispatched(FeePaymentReceived::class);
    }

    /**
     * Test that lead status change triggers real-time updates
     */
    public function test_lead_status_change_triggers_realtime_updates()
    {
        Event::fake();
        
        // Create test lead
        $lead = Lead::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'new'
        ]);
        
        // Change status
        $lead->update(['status' => 'converted']);
        
        // Verify event was dispatched
        Event::assertDispatched(LeadStatusChanged::class, function ($event) use ($lead) {
            return $event->lead->id === $lead->id && 
                   $event->oldStatus === 'new' && 
                   $event->newStatus === 'converted';
        });
    }

    /**
     * Test that dashboard data is consistent across different user roles
     */
    public function test_dashboard_data_consistency_across_roles()
    {
        // Create test data
        $students = Student::factory()->count(5)->create(['branch_id' => $this->branch->id]);
        $batches = Batch::factory()->count(3)->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id
        ]);
        
        // Get dashboard data for different roles
        $this->actingAs($this->owner);
        $ownerData = $this->realTimeService->getDashboardData($this->owner);
        
        $this->actingAs($this->admin);
        $adminData = $this->realTimeService->getDashboardData($this->admin);
        
        $this->actingAs($this->teacher);
        $teacherData = $this->realTimeService->getDashboardData($this->teacher);
        
        // Verify data consistency
        $this->assertIsArray($ownerData);
        $this->assertIsArray($adminData);
        $this->assertIsArray($teacherData);
        
        // Owner should see system-wide data
        $this->assertArrayHasKey('stats', $ownerData);
        
        // Admin should see branch-specific data
        $this->assertArrayHasKey('stats', $adminData);
        
        // Teacher should see their specific data
        $this->assertArrayHasKey('my_batches', $teacherData);
    }

    /**
     * Test that live statistics are accurate and up-to-date
     */
    public function test_live_statistics_accuracy()
    {
        // Create test data
        $students = Student::factory()->count(10)->create(['branch_id' => $this->branch->id]);
        $batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id
        ]);
        
        // Create attendance records
        foreach ($students->take(7) as $student) {
            Attendance::create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'date' => now()->format('Y-m-d'),
                'status' => 'present',
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        // Create fee records
        $totalCollection = 0;
        foreach ($students->take(5) as $student) {
            $amount = rand(1000, 5000);
            $totalCollection += $amount;
            
            FeeRecord::create([
                'student_id' => $student->id,
                'amount' => $amount,
                'paid_amount' => $amount,
                'payment_date' => now()->startOfMonth()->addDays(rand(1, 15)),
                'status' => 'paid'
            ]);
        }
        
        // Get live statistics
        $stats = $this->realTimeService->getLiveStats($this->branch->id);
        
        // Verify accuracy
        $this->assertEquals(10, $stats['total_students']);
        $this->assertEquals(70, $stats['attendance_percentage']); // 7 out of 10 present
        $this->assertEquals($totalCollection, $stats['monthly_collection']);
        $this->assertArrayHasKey('last_updated', $stats);
    }

    /**
     * Test that cache invalidation works correctly
     */
    public function test_cache_invalidation_on_data_changes()
    {
        // Pre-populate cache
        $this->actingAs($this->admin);
        $initialData = $this->dashboardService->getAdminDashboardData();
        
        // Verify cache exists
        $this->assertNotNull(Cache::get('admin_dashboard_data_' . $this->branch->id));
        
        // Create new student (should invalidate cache)
        $student = Student::factory()->create(['branch_id' => $this->branch->id]);
        
        // Trigger cache invalidation
        $this->realTimeService->broadcastEnrollmentUpdate($this->branch->id);
        
        // Verify cache is cleared
        $this->assertNull(Cache::get('admin_dashboard_data_' . $this->branch->id));
        
        // Get fresh data
        $newData = $this->dashboardService->getAdminDashboardData();
        
        // Verify data is different (new student count)
        $this->assertNotEquals(
            $initialData['stats']['total_students'] ?? 0,
            $newData['stats']['total_students'] ?? 0
        );
    }

    /**
     * Test that real-time notifications are sent correctly
     */
    public function test_realtime_notifications()
    {
        Event::fake();
        
        // Send test notification
        $channels = ['branch.' . $this->branch->id];
        $type = 'test_notification';
        $message = 'This is a test notification';
        $data = ['test' => true];
        
        $this->realTimeService->sendNotification($channels, $type, $message, $data);
        
        // Verify notification event was dispatched
        Event::assertDispatched(\App\Events\DashboardDataUpdated::class, function ($event) use ($type, $message) {
            return $event->type === 'notification' && 
                   $event->data['type'] === $type && 
                   $event->data['message'] === $message;
        });
    }
}