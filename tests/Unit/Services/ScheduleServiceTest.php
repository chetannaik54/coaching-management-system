<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\ScheduleService;
use App\Repositories\TimetableRepository;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Carbon\Carbon;

class ScheduleServiceTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private ScheduleService $scheduleService;
    private TimetableRepository $timetableRepository;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create TimetableRepository instance
        $this->timetableRepository = new TimetableRepository(new Batch());
        
        // Create ScheduleService with dependency injection
        $this->scheduleService = new ScheduleService($this->timetableRepository);
        
        // Create roles for testing
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        \Spatie\Permission\Models\Role::create(['name' => 'student']);
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'owner']);
    }

    /** @test */
    public function it_returns_empty_schedule_for_non_teacher_user()
    {
        $user = User::factory()->create();
        $user->assignRole('student');

        $result = $this->scheduleService->getTeacherSchedule($user);

        $this->assertArrayHasKey('schedule', $result);
        $this->assertArrayHasKey('user_type', $result);
        $this->assertEquals('unknown', $result['user_type']);
        $this->assertEquals(0, $result['total_batches']);
    }

    /** @test */
    public function it_generates_teacher_schedule_correctly()
    {
        // Create branch
        $branch = Branch::factory()->create();
        
        // Create teacher
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');

        // Create batch with specific days and times
        $batch = Batch::factory()->create([
            'teacher_id' => $teacher->id,
            'branch_id' => $branch->id,
            'name' => 'Math Class',
            'subject' => 'Mathematics',
            'days_of_week' => ['monday', 'wednesday', 'friday'],
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'status' => 'active'
        ]);

        $result = $this->scheduleService->getTeacherSchedule($teacher);

        $this->assertArrayHasKey('schedule', $result);
        $this->assertEquals('teacher', $result['user_type']);
        $this->assertEquals(1, $result['total_batches']);
        
        // Check that the batch appears on the correct days
        $this->assertCount(1, $result['schedule']['monday']);
        $this->assertCount(1, $result['schedule']['wednesday']);
        $this->assertCount(1, $result['schedule']['friday']);
        $this->assertCount(0, $result['schedule']['tuesday']);
        
        // Check batch details
        $mondayClass = $result['schedule']['monday'][0];
        $this->assertEquals('Math Class', $mondayClass['name']);
        $this->assertEquals('Mathematics', $mondayClass['subject']);
        $this->assertEquals('09:00', $mondayClass['start_time']);
        $this->assertEquals('10:30', $mondayClass['end_time']);
    }

    /** @test */
    public function it_returns_empty_schedule_for_non_student_user()
    {
        $user = User::factory()->create();
        $user->assignRole('teacher');

        $result = $this->scheduleService->getStudentSchedule($user);

        $this->assertArrayHasKey('schedule', $result);
        $this->assertEquals('unknown', $result['user_type']);
        $this->assertEquals(0, $result['total_batches']);
    }

    /** @test */
    public function it_generates_student_schedule_correctly()
    {
        // Create branch
        $branch = Branch::factory()->create();
        
        // Create teacher
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        
        // Create student user
        $studentUser = User::factory()->create(['branch_id' => $branch->id]);
        $studentUser->assignRole('student');
        
        // Create student record
        $student = Student::factory()->create([
            'email' => $studentUser->email,
            'branch_id' => $branch->id
        ]);

        // Create batch
        $batch = Batch::factory()->create([
            'teacher_id' => $teacher->id,
            'branch_id' => $branch->id,
            'name' => 'Physics Class',
            'subject' => 'Physics',
            'days_of_week' => ['tuesday', 'thursday'],
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
            'status' => 'active'
        ]);

        // Enroll student in batch
        $student->batches()->attach($batch->id, [
            'enrolled_at' => now(),
            'status' => 'active'
        ]);

        $result = $this->scheduleService->getStudentSchedule($studentUser);

        $this->assertArrayHasKey('schedule', $result);
        $this->assertEquals('student', $result['user_type']);
        $this->assertEquals(1, $result['total_batches']);
        
        // Check that the batch appears on the correct days
        $this->assertCount(1, $result['schedule']['tuesday']);
        $this->assertCount(1, $result['schedule']['thursday']);
        $this->assertCount(0, $result['schedule']['monday']);
        
        // Check batch details
        $tuesdayClass = $result['schedule']['tuesday'][0];
        $this->assertEquals('Physics Class', $tuesdayClass['name']);
        $this->assertEquals('Physics', $tuesdayClass['subject']);
        $this->assertEquals('14:00', $tuesdayClass['start_time']);
        $this->assertEquals('15:30', $tuesdayClass['end_time']);
        $this->assertEquals($teacher->name, $tuesdayClass['teacher_name']);
    }

    /** @test */
    public function it_generates_batch_schedule_correctly()
    {
        // Create branch
        $branch = Branch::factory()->create();
        
        // Create teacher
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');

        // Create batch
        $batch = Batch::factory()->create([
            'teacher_id' => $teacher->id,
            'branch_id' => $branch->id,
            'name' => 'Chemistry Class',
            'subject' => 'Chemistry',
            'days_of_week' => ['monday', 'wednesday', 'friday'],
            'start_time' => '11:00:00',
            'end_time' => '12:30:00',
            'status' => 'active'
        ]);

        $result = $this->scheduleService->getBatchSchedule($batch);

        $this->assertArrayHasKey('schedule', $result);
        $this->assertEquals('batch', $result['user_type']);
        $this->assertArrayHasKey('batch', $result);
        $this->assertEquals($batch->id, $result['batch']->id);
        
        // Check that the batch appears on the correct days
        $this->assertCount(1, $result['schedule']['monday']);
        $this->assertCount(1, $result['schedule']['wednesday']);
        $this->assertCount(1, $result['schedule']['friday']);
        
        // Check time slot formatting
        $this->assertEquals('11:00 - 12:30', $result['time_slot']);
    }

    /** @test */
    public function it_detects_schedule_conflicts()
    {
        $scheduleData = [
            'monday' => [
                [
                    'id' => 1,
                    'name' => 'Math',
                    'start_time' => '09:00',
                    'end_time' => '10:30'
                ],
                [
                    'id' => 2,
                    'name' => 'Physics',
                    'start_time' => '10:00',
                    'end_time' => '11:30'
                ]
            ],
            'tuesday' => []
        ];

        $conflicts = $this->scheduleService->detectConflicts($scheduleData);

        $this->assertCount(1, $conflicts);
        $this->assertEquals('monday', $conflicts[0]['day']);
        $this->assertEquals('time_overlap', $conflicts[0]['type']);
    }

    /** @test */
    public function it_finds_current_class_correctly()
    {
        // Create branch and teacher
        $branch = Branch::factory()->create();
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');

        // Create a batch that should be happening now
        $now = Carbon::now();
        $currentDay = strtolower($now->format('l'));
        
        $batch = Batch::factory()->create([
            'teacher_id' => $teacher->id,
            'branch_id' => $branch->id,
            'days_of_week' => [$currentDay],
            'start_time' => $now->copy()->subMinutes(30)->format('H:i:s'),
            'end_time' => $now->copy()->addMinutes(30)->format('H:i:s'),
            'status' => 'active'
        ]);

        $result = $this->scheduleService->getCurrentOrNextClass($teacher);

        $this->assertNotNull($result);
        $this->assertEquals('current', $result['type']);
        $this->assertTrue($result['is_current']);
        $this->assertEquals($batch->id, $result['batch']->id);
    }

    /** @test */
    public function it_formats_schedule_for_table_display()
    {
        $scheduleData = [
            'schedule' => [
                'monday' => [
                    [
                        'id' => 1,
                        'name' => 'Math',
                        'subject' => 'Mathematics',
                        'start_time' => '09:00',
                        'end_time' => '10:30',
                        'room' => 'Room 101',
                        'teacher_name' => 'John Doe',
                        'student_count' => 25,
                        'view_type' => 'student'
                    ]
                ],
                'tuesday' => []
            ]
        ];

        $table = $this->scheduleService->formatForTable($scheduleData);

        $this->assertArrayHasKey('header', $table);
        $this->assertArrayHasKey('rows', $table);
        
        // Check header
        $expectedHeader = ['Time', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $this->assertEquals($expectedHeader, $table['header']);
        
        // Check that we have at least one row
        $this->assertGreaterThan(0, count($table['rows']));
    }

    /** @test */
    public function it_handles_different_days_of_week_formats()
    {
        // Create branch and teacher
        $branch = Branch::factory()->create();
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');

        // Test JSON format
        $batch1 = Batch::factory()->create([
            'teacher_id' => $teacher->id,
            'branch_id' => $branch->id,
            'days_of_week' => json_encode(['monday', 'wednesday']),
            'status' => 'active'
        ]);

        // Test comma-separated string format
        $batch2 = Batch::factory()->create([
            'teacher_id' => $teacher->id,
            'branch_id' => $branch->id,
            'days_of_week' => 'tuesday,thursday',
            'status' => 'active'
        ]);

        $result = $this->scheduleService->getTeacherSchedule($teacher);

        $this->assertEquals(2, $result['total_batches']);
        $this->assertCount(1, $result['schedule']['monday']);
        $this->assertCount(1, $result['schedule']['tuesday']);
        $this->assertCount(1, $result['schedule']['wednesday']);
        $this->assertCount(1, $result['schedule']['thursday']);
    }
}