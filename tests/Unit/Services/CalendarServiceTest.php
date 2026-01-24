<?php

namespace Tests\Unit\Services;

use App\Models\CalendarEvent;
use App\Models\User;
use App\Models\Batch;
use App\Repositories\CalendarEventRepository;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Tests\TestCase;

class CalendarServiceTest extends TestCase
{
    use RefreshDatabase;

    private CalendarService $calendarService;
    private $mockRepository;
    private User $testUser;
    private CalendarEvent $testEvent;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user
        $this->testUser = User::factory()->create();
        
        // Create test event
        $this->testEvent = CalendarEvent::factory()->make([
            'id' => 1,
            'user_id' => $this->testUser->id,
            'title' => 'Test Event',
            'start_date' => Carbon::now()->addDay(),
            'end_date' => Carbon::now()->addDay()->addHour(),
            'event_type' => 'class'
        ]);
        
        // Create mock repository
        $this->mockRepository = Mockery::mock(CalendarEventRepository::class);
        
        // Create service with mock repository
        $this->calendarService = new CalendarService($this->mockRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_can_get_events_for_user_in_month()
    {
        // Arrange
        $month = Carbon::now();
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getEventsForUserInMonth')
            ->once()
            ->with($this->testUser, $month)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getEventsForUser($this->testUser, $month);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals('Test Event', $result->first()->title);
    }

    public function test_it_can_get_upcoming_events_for_user()
    {
        // Arrange
        $days = 7;
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getUpcomingEventsForUser')
            ->once()
            ->with($this->testUser, $days)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getUpcomingEvents($this->testUser, $days);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals('Test Event', $result->first()->title);
    }

    public function test_it_can_get_events_for_specific_date()
    {
        // Arrange
        $date = Carbon::today();
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getEventsForUserOnDate')
            ->once()
            ->with($this->testUser, $date)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getEventsForDate($this->testUser, $date);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals('Test Event', $result->first()->title);
    }

    public function test_it_can_create_calendar_event()
    {
        // Arrange
        Auth::shouldReceive('user')->andReturn($this->testUser);
        
        $eventData = [
            'title' => 'New Event',
            'description' => 'Test description',
            'start_date' => Carbon::now()->addDay()->toDateTimeString(),
            'end_date' => Carbon::now()->addDay()->addHour()->toDateTimeString(),
            'event_type' => 'class'
        ];

        // The service will add user_id and filter fields, so we need to match that
        $this->mockRepository
            ->shouldReceive('createEvent')
            ->once()
            ->with(Mockery::subset([
                'title' => 'New Event',
                'description' => 'Test description',
                'event_type' => 'class'
            ]))
            ->andReturn($this->testEvent);

        // Act
        $result = $this->calendarService->createEvent($eventData);

        // Assert
        $this->assertInstanceOf(CalendarEvent::class, $result);
        $this->assertEquals('Test Event', $result->title);
    }

    public function test_it_validates_required_fields_when_creating_event()
    {
        // Arrange
        Auth::shouldReceive('user')->andReturn($this->testUser);
        
        $invalidEventData = [
            'title' => 'New Event'
            // Missing required fields: start_date, end_date
        ];

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required fields');
        
        $this->calendarService->createEvent($invalidEventData);
    }

    public function test_it_validates_date_order_when_creating_event()
    {
        // Arrange
        Auth::shouldReceive('user')->andReturn($this->testUser);
        
        $invalidEventData = [
            'title' => 'New Event',
            'start_date' => Carbon::now()->addDay()->toDateTimeString(),
            'end_date' => Carbon::now()->toDateTimeString(), // End date before start date
            'event_type' => 'class'
        ];

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End date must be after start date');
        
        $this->calendarService->createEvent($invalidEventData);
    }

    public function test_it_returns_role_specific_event_types_for_student()
    {
        // Arrange - Create roles for this test
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $this->testUser->assignRole('student');
        
        // Act
        $eventTypes = $this->calendarService->getRoleSpecificEventTypes($this->testUser);

        // Assert
        $this->assertIsArray($eventTypes);
        $this->assertArrayHasKey('class', $eventTypes);
        $this->assertArrayHasKey('exam', $eventTypes);
        $this->assertArrayHasKey('assignment', $eventTypes);
        $this->assertEquals('Class Session', $eventTypes['class']);
    }

    public function test_it_returns_role_specific_event_types_for_teacher()
    {
        // Arrange - Create roles for this test
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');

        // Act
        $eventTypes = $this->calendarService->getRoleSpecificEventTypes($teacher);

        // Assert
        $this->assertIsArray($eventTypes);
        $this->assertArrayHasKey('class', $eventTypes);
        $this->assertArrayHasKey('meeting', $eventTypes);
        $this->assertArrayHasKey('parent_meeting', $eventTypes);
        $this->assertEquals('Teaching Session', $eventTypes['class']);
    }

    public function test_it_returns_role_specific_event_types_for_admin()
    {
        // Arrange - Create roles for this test
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        // Act
        $eventTypes = $this->calendarService->getRoleSpecificEventTypes($admin);

        // Assert
        $this->assertIsArray($eventTypes);
        $this->assertArrayHasKey('meeting', $eventTypes);
        $this->assertArrayHasKey('audit', $eventTypes);
        $this->assertArrayHasKey('inspection', $eventTypes);
        $this->assertEquals('Administrative Meeting', $eventTypes['meeting']);
    }

    public function test_it_can_get_events_in_date_range()
    {
        // Arrange
        $startDate = Carbon::now();
        $endDate = Carbon::now()->addWeek();
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getEventsInDateRange')
            ->once()
            ->with($this->testUser, $startDate, $endDate)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getEventsInDateRange($this->testUser, $startDate, $endDate);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
    }

    public function test_it_can_get_today_events()
    {
        // Arrange
        $today = Carbon::today();
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getEventsForUserOnDate')
            ->once()
            ->with($this->testUser, $today)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getTodayEvents($this->testUser);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
    }

    public function test_it_can_get_events_for_teacher_batches()
    {
        // Arrange - Create roles for this test
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getEventsForTeacherBatches')
            ->once()
            ->with($teacher, null, null)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getEventsForTeacherBatches($teacher);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
    }

    public function test_it_returns_empty_collection_for_non_teacher_when_getting_teacher_batch_events()
    {
        // Arrange - Create roles for this test
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $this->testUser->assignRole('student');
        
        // Act
        $result = $this->calendarService->getEventsForTeacherBatches($this->testUser);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(0, $result);
    }

    public function test_it_can_get_events_for_student_batches()
    {
        // Arrange - Create roles for this test
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $student = User::factory()->create();
        $student->assignRole('student');
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getEventsForStudentBatches')
            ->once()
            ->with($student, null, null)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getEventsForStudentBatches($student);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
    }

    public function test_it_returns_empty_collection_for_non_student_when_getting_student_batch_events()
    {
        // Arrange - Create roles for this test
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);
        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');

        // Act
        $result = $this->calendarService->getEventsForStudentBatches($teacher);

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(0, $result);
    }

    public function test_it_enriches_event_data_with_additional_context()
    {
        // Arrange
        $month = Carbon::now();
        $events = new Collection([$this->testEvent]);
        
        $this->mockRepository
            ->shouldReceive('getEventsForUserInMonth')
            ->once()
            ->with($this->testUser, $month)
            ->andReturn($events);

        // Act
        $result = $this->calendarService->getEventsForUser($this->testUser, $month);

        // Assert
        $enrichedEvent = $result->first();
        $this->assertObjectHasProperty('is_today', $enrichedEvent);
        $this->assertObjectHasProperty('is_upcoming', $enrichedEvent);
        $this->assertObjectHasProperty('is_past', $enrichedEvent);
        $this->assertObjectHasProperty('user_role', $enrichedEvent);
        $this->assertObjectHasProperty('can_modify', $enrichedEvent);
    }

    public function test_it_throws_exception_when_creating_event_without_authentication()
    {
        // Arrange
        Auth::shouldReceive('user')->andReturn(null);
        
        $eventData = [
            'title' => 'New Event',
            'start_date' => Carbon::now()->addDay()->toDateTimeString(),
            'end_date' => Carbon::now()->addDay()->addHour()->toDateTimeString(),
        ];

        // Act & Assert
        $this->expectException(\UnauthorizedHttpException::class);
        $this->expectExceptionMessage('User must be authenticated to create events');
        
        $this->calendarService->createEvent($eventData);
    }

    public function test_it_validates_event_type_for_user_role()
    {
        // Arrange
        Auth::shouldReceive('user')->andReturn($this->testUser);
        
        $eventData = [
            'title' => 'New Event',
            'start_date' => Carbon::now()->addDay()->toDateTimeString(),
            'end_date' => Carbon::now()->addDay()->addHour()->toDateTimeString(),
            'event_type' => 'invalid_type' // Invalid event type for student role
        ];

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid event type for user role');
        
        $this->calendarService->createEvent($eventData);
    }
}