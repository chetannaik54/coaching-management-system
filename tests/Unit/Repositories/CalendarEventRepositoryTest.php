<?php

namespace Tests\Unit\Repositories;

use App\Models\CalendarEvent;
use App\Models\User;
use App\Models\Batch;
use App\Models\Student;
use App\Repositories\CalendarEventRepository;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CalendarEventRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private CalendarEventRepository $repository;
    private User $testUser;
    private User $teacher;
    private User $student;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
        Role::create(['name' => 'owner']);
        
        $this->repository = new CalendarEventRepository(new CalendarEvent());
        
        // Create test users
        $this->testUser = User::factory()->create();
        $this->testUser->assignRole('admin');
        
        $this->teacher = User::factory()->create();
        $this->teacher->assignRole('teacher');
        
        $this->student = User::factory()->create();
        $this->student->assignRole('student');
        
        // Create test batch
        $this->batch = Batch::factory()->create([
            'teacher_id' => $this->teacher->id
        ]);
        
        // Create student record and associate with batch
        $studentRecord = Student::factory()->create([
            'email' => $this->student->email
        ]);
        $studentRecord->batches()->attach($this->batch->id, [
            'status' => 'active',
            'enrolled_at' => now()
        ]);
    }

    /** @test */
    public function it_can_get_events_for_user_in_month()
    {
        // Arrange
        $month = Carbon::now();
        $event = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Test Event',
            'start_date' => $month->copy()->addDays(5),
            'end_date' => $month->copy()->addDays(5)->addHour(),
        ]);

        // Act
        $result = $this->repository->getEventsForUserInMonth($this->testUser, $month);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Test Event', $result->first()->title);
    }

    /** @test */
    public function it_can_get_upcoming_events_for_user()
    {
        // Arrange
        $futureEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Future Event',
            'start_date' => Carbon::now()->addDays(3),
            'end_date' => Carbon::now()->addDays(3)->addHour(),
        ]);

        $pastEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Past Event',
            'start_date' => Carbon::now()->subDays(3),
            'end_date' => Carbon::now()->subDays(3)->addHour(),
        ]);

        // Act
        $result = $this->repository->getUpcomingEventsForUser($this->testUser, 7);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Future Event', $result->first()->title);
    }

    /** @test */
    public function it_can_get_events_for_user_on_specific_date()
    {
        // Arrange
        $targetDate = Carbon::today()->addDays(2);
        
        $event = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Today Event',
            'start_date' => $targetDate->copy()->setTime(10, 0),
            'end_date' => $targetDate->copy()->setTime(11, 0),
        ]);

        $otherDayEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Other Day Event',
            'start_date' => $targetDate->copy()->addDay()->setTime(10, 0),
            'end_date' => $targetDate->copy()->addDay()->setTime(11, 0),
        ]);

        // Act
        $result = $this->repository->getEventsForUserOnDate($this->testUser, $targetDate);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Today Event', $result->first()->title);
    }

    /** @test */
    public function it_can_get_events_by_batch()
    {
        // Arrange
        $event = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => $this->batch->id,
            'title' => 'Batch Event',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now()->addDay()->addHour(),
        ]);

        $otherBatchEvent = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => null,
            'title' => 'Other Event',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now()->addDay()->addHour(),
        ]);

        // Act
        $result = $this->repository->getEventsByBatch($this->batch->id);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Batch Event', $result->first()->title);
    }

    /** @test */
    public function it_can_get_events_by_event_type()
    {
        // Arrange
        $classEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'event_type' => 'class',
            'title' => 'Class Event',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now()->addDay()->addHour(),
        ]);

        $meetingEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'event_type' => 'meeting',
            'title' => 'Meeting Event',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now()->addDay()->addHour(),
        ]);

        // Act
        $result = $this->repository->getEventsByType('class');

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Class Event', $result->first()->title);
    }

    /** @test */
    public function it_can_get_today_events_for_user()
    {
        // Arrange
        $today = Carbon::today();
        
        $todayEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Today Event',
            'start_date' => $today->copy()->setTime(10, 0),
            'end_date' => $today->copy()->setTime(11, 0),
        ]);

        $tomorrowEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Tomorrow Event',
            'start_date' => $today->copy()->addDay()->setTime(10, 0),
            'end_date' => $today->copy()->addDay()->setTime(11, 0),
        ]);

        // Act
        $result = $this->repository->getTodayEventsForUser($this->testUser);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Today Event', $result->first()->title);
    }

    /** @test */
    public function it_can_create_event_with_validation()
    {
        // Arrange
        $eventData = [
            'user_id' => $this->testUser->id,
            'title' => 'New Event',
            'description' => 'Test description',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now()->addDay()->addHour(),
            'event_type' => 'meeting',
        ];

        // Act
        $result = $this->repository->createEvent($eventData);

        // Assert
        $this->assertInstanceOf(CalendarEvent::class, $result);
        $this->assertEquals('New Event', $result->title);
        $this->assertEquals('Test description', $result->description);
        $this->assertEquals('meeting', $result->event_type);
        $this->assertDatabaseHas('calendar_events', [
            'title' => 'New Event',
            'user_id' => $this->testUser->id,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_event()
    {
        // Arrange
        $invalidData = [
            'title' => 'New Event',
            // Missing required fields
        ];

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required fields');
        
        $this->repository->createEvent($invalidData);
    }

    /** @test */
    public function it_validates_date_order_when_creating_event()
    {
        // Arrange
        $invalidData = [
            'user_id' => $this->testUser->id,
            'title' => 'New Event',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now(), // End date before start date
        ];

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End date must be after start date');
        
        $this->repository->createEvent($invalidData);
    }

    /** @test */
    public function it_can_update_event()
    {
        // Arrange
        $event = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Original Title',
        ]);

        $updateData = [
            'title' => 'Updated Title',
            'description' => 'Updated description',
        ];

        // Act
        $result = $this->repository->updateEvent($event->id, $updateData);

        // Assert
        $this->assertTrue($result);
        $this->assertDatabaseHas('calendar_events', [
            'id' => $event->id,
            'title' => 'Updated Title',
            'description' => 'Updated description',
        ]);
    }

    /** @test */
    public function it_can_get_events_in_date_range()
    {
        // Arrange
        $startDate = Carbon::now();
        $endDate = Carbon::now()->addWeek();
        
        $inRangeEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'In Range Event',
            'start_date' => $startDate->copy()->addDays(3),
            'end_date' => $startDate->copy()->addDays(3)->addHour(),
        ]);

        $outOfRangeEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Out of Range Event',
            'start_date' => $endDate->copy()->addDays(5),
            'end_date' => $endDate->copy()->addDays(5)->addHour(),
        ]);

        // Act
        $result = $this->repository->getEventsInDateRange($this->testUser, $startDate, $endDate);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('In Range Event', $result->first()->title);
    }

    /** @test */
    public function it_can_get_events_by_multiple_batches()
    {
        // Arrange
        $batch2 = Batch::factory()->create(['teacher_id' => $this->teacher->id]);
        
        $batch1Event = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => $this->batch->id,
            'title' => 'Batch 1 Event',
        ]);

        $batch2Event = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => $batch2->id,
            'title' => 'Batch 2 Event',
        ]);

        $otherEvent = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => null,
            'title' => 'Other Event',
        ]);

        // Act
        $result = $this->repository->getEventsByBatches([$this->batch->id, $batch2->id]);

        // Assert
        $this->assertCount(2, $result);
        $titles = $result->pluck('title')->toArray();
        $this->assertContains('Batch 1 Event', $titles);
        $this->assertContains('Batch 2 Event', $titles);
        $this->assertNotContains('Other Event', $titles);
    }

    /** @test */
    public function it_can_get_events_for_teacher_batches()
    {
        // Arrange
        $event = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => $this->batch->id,
            'title' => 'Teacher Batch Event',
        ]);

        $otherTeacherEvent = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'batch_id' => $this->batch->id,
            'title' => 'Other Teacher Event',
        ]);

        // Act
        $result = $this->repository->getEventsForTeacherBatches($this->teacher);

        // Assert
        $this->assertCount(2, $result); // Both events for the batch
        $titles = $result->pluck('title')->toArray();
        $this->assertContains('Teacher Batch Event', $titles);
        $this->assertContains('Other Teacher Event', $titles);
    }

    /** @test */
    public function it_returns_empty_collection_for_non_teacher_when_getting_teacher_batch_events()
    {
        // Act
        $result = $this->repository->getEventsForTeacherBatches($this->student);

        // Assert
        $this->assertCount(0, $result);
    }

    /** @test */
    public function it_can_get_events_for_student_batches()
    {
        // Arrange
        $event = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => $this->batch->id,
            'title' => 'Student Batch Event',
        ]);

        $otherBatchEvent = CalendarEvent::factory()->create([
            'user_id' => $this->teacher->id,
            'batch_id' => null,
            'title' => 'Other Batch Event',
        ]);

        // Act
        $result = $this->repository->getEventsForStudentBatches($this->student);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Student Batch Event', $result->first()->title);
    }

    /** @test */
    public function it_returns_empty_collection_for_non_student_when_getting_student_batch_events()
    {
        // Act
        $result = $this->repository->getEventsForStudentBatches($this->teacher);

        // Assert
        $this->assertCount(0, $result);
    }

    /** @test */
    public function it_applies_search_filter_correctly()
    {
        // Arrange
        $event1 = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Math Class',
            'description' => 'Advanced mathematics',
        ]);

        $event2 = CalendarEvent::factory()->create([
            'user_id' => $this->testUser->id,
            'title' => 'Science Lab',
            'description' => 'Physics experiment',
        ]);

        // Act
        $result = $this->repository->getFiltered(['search' => 'Math']);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('Math Class', $result->first()->title);
    }
}