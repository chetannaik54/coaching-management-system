<?php

namespace Tests\Unit\Repositories;

use Tests\TestCase;
use App\Repositories\TimetableRepository;
use App\Models\Batch;
use App\Models\User;
use App\Models\Student;
use App\Models\Branch;
use App\Models\CalendarEvent;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Spatie\Permission\Models\Role;

class TimetableRepositoryTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private TimetableRepository $repository;
    private User $teacher;
    private User $student;
    private Student $studentRecord;
    private Branch $branch;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->repository = new TimetableRepository(new Batch());
        
        // Create roles
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
        
        // Create branch
        $this->branch = Branch::factory()->create();
        
        // Create teacher
        $this->teacher = User::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        $this->teacher->assignRole('teacher');
        
        // Create student user and record
        $this->student = User::factory()->create([
            'branch_id' => $this->branch->id,
        ]);
        $this->student->assignRole('student');
        
        $this->studentRecord = Student::factory()->create([
            'email' => $this->student->email,
            'branch_id' => $this->branch->id,
        ]);
        
        // Create batch
        $this->batch = Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'start_time' => Carbon::parse('09:00'),
            'end_time' => Carbon::parse('10:00'),
            'days_of_week' => ['monday', 'wednesday', 'friday'],
            'room' => 'Room A'
        ]);
        
        // Enroll student in batch
        $this->batch->students()->attach($this->studentRecord->id, [
            'enrolled_at' => now(),
            'status' => 'active'
        ]);
    }

    public function test_get_teacher_batches_returns_correct_data()
    {
        $batches = $this->repository->getTeacherBatches($this->teacher);
        
        $this->assertCount(1, $batches);
        $this->assertEquals($this->batch->id, $batches->first()->id);
        $this->assertTrue($batches->first()->relationLoaded('students'));
        $this->assertTrue($batches->first()->relationLoaded('branch'));
    }

    public function test_get_teacher_batches_with_filters()
    {
        // Create another batch with different room
        $batch2 = Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'room' => 'Room B'
        ]);

        $filters = ['room' => 'Room A'];
        $batches = $this->repository->getTeacherBatches($this->teacher, $filters);
        
        $this->assertCount(1, $batches);
        $this->assertEquals('Room A', $batches->first()->room);
    }

    public function test_get_student_batches_returns_correct_data()
    {
        $batches = $this->repository->getStudentBatches($this->student);
        
        $this->assertCount(1, $batches);
        $this->assertEquals($this->batch->id, $batches->first()->id);
        $this->assertTrue($batches->first()->relationLoaded('teacher'));
        $this->assertTrue($batches->first()->relationLoaded('branch'));
    }

    public function test_get_student_batches_returns_empty_for_non_student()
    {
        $nonStudent = User::factory()->create();
        $batches = $this->repository->getStudentBatches($nonStudent);
        
        $this->assertCount(0, $batches);
    }

    public function test_get_batch_schedule_details_returns_complete_data()
    {
        $details = $this->repository->getBatchScheduleDetails($this->batch);
        
        $this->assertArrayHasKey('batch', $details);
        $this->assertArrayHasKey('schedule_data', $details);
        $this->assertArrayHasKey('conflicts', $details);
        $this->assertArrayHasKey('upcoming_events', $details);
        $this->assertArrayHasKey('performance_metrics', $details);
        
        $this->assertEquals($this->batch->id, $details['batch']->id);
        $this->assertIsArray($details['schedule_data']);
        $this->assertIsArray($details['conflicts']);
    }

    public function test_find_schedule_conflicts_detects_teacher_conflicts()
    {
        // Create conflicting batch for same teacher
        $conflictingBatch = Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'start_time' => Carbon::parse('09:30'),
            'end_time' => Carbon::parse('10:30'),
            'days_of_week' => ['monday', 'wednesday'],
            'room' => 'Room B'
        ]);

        $timeSlot = [
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday', 'wednesday', 'friday']
        ];

        $conflicts = $this->repository->findScheduleConflicts($timeSlot, $this->batch->id, $this->teacher->id);
        
        $this->assertCount(1, $conflicts);
        $this->assertEquals($conflictingBatch->id, $conflicts->first()->id);
    }

    public function test_find_schedule_conflicts_excludes_specified_batch()
    {
        $timeSlot = [
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday', 'wednesday', 'friday']
        ];

        $conflicts = $this->repository->findScheduleConflicts($timeSlot, $this->batch->id, $this->teacher->id);
        
        $this->assertCount(0, $conflicts);
    }

    public function test_get_batches_by_time_period()
    {
        $startTime = Carbon::parse('08:00');
        $endTime = Carbon::parse('11:00');
        
        $batches = $this->repository->getBatchesByTimePeriod($startTime, $endTime);
        
        $this->assertCount(1, $batches);
        $this->assertEquals($this->batch->id, $batches->first()->id);
    }

    public function test_get_batches_by_day()
    {
        $batches = $this->repository->getBatchesByDay('monday');
        
        $this->assertCount(1, $batches);
        $this->assertEquals($this->batch->id, $batches->first()->id);
    }

    public function test_get_batches_by_day_returns_empty_for_non_scheduled_day()
    {
        $batches = $this->repository->getBatchesByDay('tuesday');
        
        $this->assertCount(0, $batches);
    }

    public function test_get_current_active_classes()
    {
        // Mock current time to match batch schedule
        Carbon::setTestNow(Carbon::parse('Monday 09:30'));
        
        $classes = $this->repository->getCurrentActiveClasses();
        
        $this->assertCount(1, $classes);
        $this->assertEquals($this->batch->id, $classes->first()->id);
        
        Carbon::setTestNow(); // Reset
    }

    public function test_get_upcoming_classes()
    {
        // Mock current time to be before batch time
        Carbon::setTestNow(Carbon::parse('Monday 08:00'));
        
        $classes = $this->repository->getUpcomingClasses(2); // Next 2 hours
        
        $this->assertGreaterThanOrEqual(1, $classes->count());
        
        Carbon::setTestNow(); // Reset
    }

    public function test_detect_multiple_batch_conflicts()
    {
        // Create conflicting batch
        $conflictingBatch = Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'start_time' => Carbon::parse('09:30'),
            'end_time' => Carbon::parse('10:30'),
            'days_of_week' => ['monday'],
            'room' => 'Room C'
        ]);

        $batches = collect([$this->batch, $conflictingBatch]);
        $conflicts = $this->repository->detectMultipleBatchConflicts($batches);
        
        $this->assertCount(1, $conflicts);
        $this->assertEquals('teacher_conflict', $conflicts[0]['conflict_type']);
    }

    public function test_get_teacher_workload()
    {
        $workload = $this->repository->getTeacherWorkload($this->teacher);
        
        $this->assertArrayHasKey('total_batches', $workload);
        $this->assertArrayHasKey('total_students', $workload);
        $this->assertArrayHasKey('weekly_hours', $workload);
        $this->assertArrayHasKey('daily_breakdown', $workload);
        $this->assertArrayHasKey('conflicts', $workload);
        $this->assertArrayHasKey('peak_hours', $workload);
        
        $this->assertEquals(1, $workload['total_batches']);
        $this->assertEquals(1, $workload['total_students']);
        $this->assertEquals(3.0, $workload['weekly_hours']); // 3 days * 1 hour
    }

    public function test_get_room_utilization()
    {
        $utilization = $this->repository->getRoomUtilization('Room A');
        
        $this->assertArrayHasKey('Room A', $utilization);
        $this->assertArrayHasKey('total_batches', $utilization['Room A']);
        $this->assertArrayHasKey('weekly_hours', $utilization['Room A']);
        $this->assertArrayHasKey('utilization_percentage', $utilization['Room A']);
        
        $this->assertEquals(1, $utilization['Room A']['total_batches']);
    }

    public function test_get_room_utilization_all_rooms()
    {
        // Create batch in different room
        Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'room' => 'Room B'
        ]);

        $utilization = $this->repository->getRoomUtilization();
        
        $this->assertCount(2, $utilization);
        $this->assertArrayHasKey('Room A', $utilization);
        $this->assertArrayHasKey('Room B', $utilization);
    }

    public function test_apply_schedule_filters_with_branch_filter()
    {
        $anotherBranch = Branch::factory()->create();
        $anotherTeacher = User::factory()->create(['branch_id' => $anotherBranch->id]);
        $anotherTeacher->assignRole('teacher');
        
        Batch::factory()->create([
            'teacher_id' => $anotherTeacher->id,
            'branch_id' => $anotherBranch->id,
            'status' => 'active'
        ]);

        $filters = ['branch_id' => $this->branch->id];
        $batches = $this->repository->getTeacherBatches($this->teacher, $filters);
        
        $this->assertCount(1, $batches);
        $this->assertEquals($this->branch->id, $batches->first()->branch_id);
    }

    public function test_apply_schedule_filters_with_time_filters()
    {
        // Create batch with different time
        Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'start_time' => Carbon::parse('14:00'),
            'end_time' => Carbon::parse('15:00'),
        ]);

        $filters = [
            'time_from' => '08:00',
            'time_to' => '12:00'
        ];
        
        $batches = $this->repository->getTeacherBatches($this->teacher, $filters);
        
        $this->assertCount(1, $batches);
        $this->assertEquals('09:00', $batches->first()->start_time->format('H:i'));
    }

    public function test_conflict_detection_with_room_conflicts()
    {
        // Create batch with same room and overlapping time
        $conflictingBatch = Batch::factory()->create([
            'teacher_id' => User::factory()->create(['branch_id' => $this->branch->id])->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'start_time' => Carbon::parse('09:30'),
            'end_time' => Carbon::parse('10:30'),
            'days_of_week' => ['monday'],
            'room' => 'Room A' // Same room as original batch
        ]);

        $details = $this->repository->getBatchScheduleDetails($this->batch);
        $conflicts = $details['conflicts'];
        
        $roomConflicts = array_filter($conflicts, function ($conflict) {
            return $conflict['type'] === 'room_conflict';
        });
        
        $this->assertCount(1, $roomConflicts);
    }

    public function test_time_conflict_detection_edge_cases()
    {
        // Test exact time boundaries (no conflict)
        $nonConflictingBatch = Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'start_time' => Carbon::parse('10:00'), // Starts when original ends
            'end_time' => Carbon::parse('11:00'),
            'days_of_week' => ['monday'],
            'room' => 'Room B'
        ]);

        $timeSlot = [
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday']
        ];

        $conflicts = $this->repository->findScheduleConflicts($timeSlot, $this->batch->id, $this->teacher->id);
        
        // Should not include the non-conflicting batch
        $this->assertCount(0, $conflicts);
    }

    public function test_weekly_hours_calculation()
    {
        // Create additional batch
        $batch2 = Batch::factory()->create([
            'teacher_id' => $this->teacher->id,
            'branch_id' => $this->branch->id,
            'status' => 'active',
            'start_time' => Carbon::parse('14:00'),
            'end_time' => Carbon::parse('16:00'), // 2 hours
            'days_of_week' => ['tuesday', 'thursday'], // 2 days
        ]);

        $workload = $this->repository->getTeacherWorkload($this->teacher);
        
        // Original batch: 3 days * 1 hour = 3 hours
        // New batch: 2 days * 2 hours = 4 hours
        // Total: 7 hours
        $this->assertEquals(7.0, $workload['weekly_hours']);
    }

    public function test_daily_breakdown_calculation()
    {
        $workload = $this->repository->getTeacherWorkload($this->teacher);
        $breakdown = $workload['daily_breakdown'];
        
        $this->assertEquals(1, $breakdown['monday']['batch_count']);
        $this->assertEquals(1, $breakdown['wednesday']['batch_count']);
        $this->assertEquals(1, $breakdown['friday']['batch_count']);
        $this->assertEquals(0, $breakdown['tuesday']['batch_count']);
        
        $this->assertEquals(1.0, $breakdown['monday']['total_hours']);
        $this->assertEquals(1, $breakdown['monday']['student_count']);
    }
}