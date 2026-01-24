<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\ScheduleService;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ScheduleServiceIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles for testing
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        \Spatie\Permission\Models\Role::create(['name' => 'student']);
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'owner']);
    }

    /** @test */
    public function teacher_can_access_schedule_service_through_controller()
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
            'name' => 'Math Class',
            'days_of_week' => ['monday', 'wednesday'],
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'status' => 'active'
        ]);

        // Login as teacher
        $this->actingAs($teacher);

        // Access teacher schedule page
        $response = $this->get(route('teacher.schedule'));

        $response->assertStatus(200);
        $response->assertViewIs('teacher.schedule');
        $response->assertViewHas('schedule');
        
        // Verify schedule data structure
        $schedule = $response->viewData('schedule');
        $this->assertIsArray($schedule);
        $this->assertArrayHasKey('monday', $schedule);
        $this->assertArrayHasKey('wednesday', $schedule);
        $this->assertCount(1, $schedule['monday']);
        $this->assertCount(1, $schedule['wednesday']);
    }

    /** @test */
    public function student_can_access_schedule_service_through_controller()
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

        // Login as student
        $this->actingAs($studentUser);

        // Access student schedule page
        $response = $this->get(route('student.schedule'));

        $response->assertStatus(200);
        $response->assertViewIs('student.schedule');
        $response->assertViewHas('schedule');
        
        // Verify schedule data structure
        $schedule = $response->viewData('schedule');
        $this->assertIsArray($schedule);
        $this->assertArrayHasKey('tuesday', $schedule);
        $this->assertArrayHasKey('thursday', $schedule);
        $this->assertCount(1, $schedule['tuesday']);
        $this->assertCount(1, $schedule['thursday']);
    }

    /** @test */
    public function schedule_service_can_be_resolved_from_container()
    {
        $scheduleService = app(\App\Contracts\ScheduleServiceInterface::class);
        
        $this->assertInstanceOf(ScheduleService::class, $scheduleService);
    }

    /** @test */
    public function schedule_service_integrates_with_existing_batch_model_methods()
    {
        // Create branch and teacher
        $branch = Branch::factory()->create();
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');

        // Create batch with specific time
        $batch = Batch::factory()->create([
            'teacher_id' => $teacher->id,
            'branch_id' => $branch->id,
            'days_of_week' => ['monday'],
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'status' => 'active'
        ]);

        $scheduleService = app(\App\Contracts\ScheduleServiceInterface::class);
        
        // Test that the service works with existing Batch model methods
        $this->assertEquals('09:00 - 10:30', $batch->getTimeSlot());
        
        // Test that the service can generate schedule for this batch
        $batchSchedule = $scheduleService->getBatchSchedule($batch);
        $this->assertArrayHasKey('schedule', $batchSchedule);
        $this->assertEquals('09:00 - 10:30', $batchSchedule['time_slot']);
    }
}