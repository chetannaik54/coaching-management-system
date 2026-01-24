<?php

namespace Tests\Unit\Components;

use Tests\TestCase;
use App\Components\ScheduleTableComponent;
use App\Models\User;
use App\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Spatie\Permission\Models\Role;
use Carbon\Carbon;

class ScheduleTableComponentTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private User $teacher;
    private User $student;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
        
        // Create test users
        $this->teacher = User::factory()->create([
            'name' => 'Test Teacher',
            'email' => 'teacher@test.com'
        ]);
        $this->teacher->assignRole('teacher');
        
        $this->student = User::factory()->create([
            'name' => 'Test Student',
            'email' => 'student@test.com'
        ]);
        $this->student->assignRole('student');
        
        // Create test batch
        $this->batch = Batch::factory()->create([
            'name' => 'Test Batch',
            'subject' => 'Mathematics',
            'teacher_id' => $this->teacher->id,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'days_of_week' => json_encode(['monday', 'wednesday', 'friday']),
            'room' => 'Room 101',
            'status' => 'active'
        ]);
    }

    /** @test */
    public function it_can_be_instantiated_with_required_parameters()
    {
        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $this->assertInstanceOf(ScheduleTableComponent::class, $component);
        $this->assertEquals($tableData, $component->tableData);
        $this->assertEquals($scheduleData, $component->scheduleData);
        $this->assertEquals($this->teacher, $component->user);
        $this->assertFalse($component->hasConflicts);
    }

    /** @test */
    public function it_detects_conflicts_correctly()
    {
        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => [
                [
                    'day' => 'monday',
                    'class1' => ['name' => 'Math', 'start_time' => '09:00', 'end_time' => '10:00'],
                    'class2' => ['name' => 'Physics', 'start_time' => '09:30', 'end_time' => '10:30'],
                    'type' => 'time_overlap'
                ]
            ]
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $this->assertTrue($component->hasConflicts);
        $this->assertTrue($component->hasConflictAt('09:00 - 10:00', 'monday'));
    }

    /** @test */
    public function it_identifies_current_class_correctly()
    {
        $now = now();
        $currentBatch = Batch::factory()->create([
            'name' => 'Current Class',
            'start_time' => $now->copy()->subMinutes(30)->format('H:i:s'),
            'end_time' => $now->copy()->addMinutes(30)->format('H:i:s'),
            'teacher_id' => $this->teacher->id
        ]);

        $currentClass = [
            'batch' => $currentBatch,
            'is_current' => true,
            'start_time' => $now->copy()->subMinutes(30),
            'end_time' => $now->copy()->addMinutes(30)
        ];

        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher, $currentClass);

        $currentDay = strtolower($now->format('l'));
        $timeSlot = $now->copy()->subMinutes(30)->format('H:i') . ' - ' . $now->copy()->addMinutes(30)->format('H:i');
        
        $this->assertTrue($component->isCurrentClass($timeSlot, $currentDay));
    }

    /** @test */
    public function it_identifies_next_class_correctly()
    {
        $nextClassTime = now()->addHours(2);
        $nextBatch = Batch::factory()->create([
            'name' => 'Next Class',
            'start_time' => $nextClassTime->format('H:i:s'),
            'end_time' => $nextClassTime->copy()->addHour()->format('H:i:s'),
            'teacher_id' => $this->teacher->id
        ]);

        $nextClass = [
            'batch' => $nextBatch,
            'is_current' => false,
            'start_time' => $nextClassTime,
            'end_time' => $nextClassTime->copy()->addHour()
        ];

        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher, $nextClass);

        $nextDay = strtolower($nextClassTime->format('l'));
        $timeSlot = $nextClassTime->format('H:i') . ' - ' . $nextClassTime->copy()->addHour()->format('H:i');
        
        $this->assertTrue($component->isNextClass($timeSlot, $nextDay));
    }

    /** @test */
    public function it_returns_correct_cell_classes()
    {
        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $cellClasses = $component->getCellClasses('09:00 - 10:00', 'monday');
        
        $this->assertStringContainsString('schedule-cell', $cellClasses);
        $this->assertStringContainsString('p-2', $cellClasses);
        $this->assertStringContainsString('border', $cellClasses);
        $this->assertStringContainsString('border-gray-200', $cellClasses);
    }

    /** @test */
    public function it_identifies_today_correctly()
    {
        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $today = strtolower(now()->format('l'));
        $this->assertTrue($component->isToday($today));
        
        // Test a different day
        $tomorrow = strtolower(now()->addDay()->format('l'));
        $this->assertFalse($component->isToday($tomorrow));
    }

    /** @test */
    public function it_formats_day_information_correctly()
    {
        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $dayInfo = $component->getFormattedDay('monday');
        
        $this->assertEquals('Monday', $dayInfo['name']);
        $this->assertArrayHasKey('date', $dayInfo);
        $this->assertArrayHasKey('is_today', $dayInfo);
        $this->assertIsBool($dayInfo['is_today']);
    }

    /** @test */
    public function it_calculates_summary_stats_correctly()
    {
        $scheduleData = [
            'schedule' => [
                'monday' => [
                    ['start_time' => '09:00', 'end_time' => '10:00'],
                    ['start_time' => '11:00', 'end_time' => '12:00']
                ],
                'tuesday' => [
                    ['start_time' => '14:00', 'end_time' => '15:00']
                ],
                'wednesday' => []
            ],
            'user_type' => 'teacher',
            'conflicts' => [
                ['type' => 'time_overlap']
            ]
        ];

        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $stats = $component->getSummaryStats();
        
        $this->assertEquals(3, $stats['total_classes']);
        $this->assertEquals(3, $stats['total_hours']); // 3 one-hour classes
        $this->assertEquals(2, $stats['days_with_classes']); // Monday and Tuesday
        $this->assertEquals(1, $stats['conflicts_count']);
    }

    /** @test */
    public function it_gets_classes_at_specific_time_and_day()
    {
        $scheduleData = [
            'schedule' => [
                'monday' => [
                    [
                        'name' => 'Mathematics',
                        'start_time' => '09:00',
                        'end_time' => '10:00',
                        'room' => 'Room 101'
                    ],
                    [
                        'name' => 'Physics',
                        'start_time' => '11:00',
                        'end_time' => '12:00',
                        'room' => 'Room 102'
                    ]
                ]
            ],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $classes = $component->getClassesAt('09:00 - 10:00', 'monday');
        
        $this->assertCount(1, $classes);
        $this->assertEquals('Mathematics', $classes[0]['name']);
        $this->assertEquals('Room 101', $classes[0]['room']);

        // Test time slot with no classes
        $emptyClasses = $component->getClassesAt('13:00 - 14:00', 'monday');
        $this->assertCount(0, $emptyClasses);
    }

    /** @test */
    public function it_returns_correct_status_badge_for_current_class()
    {
        $now = now();
        $currentBatch = Batch::factory()->create([
            'start_time' => $now->copy()->subMinutes(30)->format('H:i:s'),
            'end_time' => $now->copy()->addMinutes(30)->format('H:i:s'),
        ]);

        $currentClass = [
            'batch' => $currentBatch,
            'is_current' => true
        ];

        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher, $currentClass);

        $currentDay = strtolower($now->format('l'));
        $timeSlot = $now->copy()->subMinutes(30)->format('H:i') . ' - ' . $now->copy()->addMinutes(30)->format('H:i');
        
        $badge = $component->getStatusBadge($timeSlot, $currentDay);
        
        $this->assertNotNull($badge);
        $this->assertEquals('Current', $badge['text']);
        $this->assertStringContainsString('bg-green-500', $badge['classes']);
    }

    /** @test */
    public function it_renders_the_correct_view()
    {
        $tableData = ['header' => ['Time', 'Monday'], 'rows' => []];
        $scheduleData = [
            'schedule' => ['monday' => []],
            'user_type' => 'teacher',
            'conflicts' => []
        ];

        $component = new ScheduleTableComponent($tableData, $scheduleData, $this->teacher);

        $view = $component->render();
        
        $this->assertEquals('components.schedule-table', $view->name());
    }
}