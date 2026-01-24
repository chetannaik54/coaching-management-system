<?php

namespace Tests\Unit\Components;

use App\Livewire\CalendarWidgetComponent;
use App\Models\CalendarEvent;
use App\Models\User;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarWidgetComponentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected CalendarService $calendarService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->calendarService = app(CalendarService::class);
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_render_calendar_widget_component()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $component->assertStatus(200);
        $component->assertSee('Calendar');
    }

    /** @test */
    public function it_initializes_with_current_month()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $currentMonth = Carbon::now()->startOfMonth();
        $this->assertEquals($currentMonth->format('Y-m'), $component->get('currentMonth')->format('Y-m'));
    }

    /** @test */
    public function it_can_navigate_to_previous_month()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $initialMonth = $component->get('currentMonth');
        $component->call('previousMonth');
        
        $newMonth = $component->get('currentMonth');
        $this->assertEquals($initialMonth->copy()->subMonth()->format('Y-m'), $newMonth->format('Y-m'));
    }

    /** @test */
    public function it_can_navigate_to_next_month()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $initialMonth = $component->get('currentMonth');
        $component->call('nextMonth');
        
        $newMonth = $component->get('currentMonth');
        $this->assertEquals($initialMonth->copy()->addMonth()->format('Y-m'), $newMonth->format('Y-m'));
    }

    /** @test */
    public function it_can_go_to_current_month()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        // Navigate away from current month
        $component->call('nextMonth');
        $component->call('nextMonth');
        
        // Go back to current month
        $component->call('goToCurrentMonth');
        
        $currentMonth = Carbon::now()->startOfMonth();
        $this->assertEquals($currentMonth->format('Y-m'), $component->get('currentMonth')->format('Y-m'));
    }

    /** @test */
    public function it_can_select_a_date()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $testDate = '2024-01-15';
        $component->call('selectDate', $testDate);
        
        $this->assertEquals($testDate, $component->get('selectedDate'));
    }

    /** @test */
    public function it_can_clear_selected_date()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        // Select a date first
        $component->call('selectDate', '2024-01-15');
        $this->assertNotNull($component->get('selectedDate'));
        
        // Clear the selection
        $component->call('clearSelectedDate');
        $this->assertNull($component->get('selectedDate'));
    }

    /** @test */
    public function it_loads_events_for_current_month()
    {
        // Create a test event for the current month
        $event = CalendarEvent::factory()->create([
            'user_id' => $this->user->id,
            'title' => 'Test Event',
            'start_date' => Carbon::now()->addDays(5),
            'end_date' => Carbon::now()->addDays(5)->addHours(2),
            'event_type' => 'meeting',
        ]);

        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $events = $component->get('events');
        $this->assertIsArray($events);
        
        // Check if the event is in the events array
        $eventDate = $event->start_date->format('Y-m-d');
        $this->assertArrayHasKey($eventDate, $events);
    }

    /** @test */
    public function it_generates_calendar_grid_correctly()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $calendarGrid = $component->call('getCalendarGrid');
        
        // Calendar grid should be an array of weeks
        $this->assertIsArray($calendarGrid);
        
        // Each week should have 7 days
        foreach ($calendarGrid as $week) {
            $this->assertCount(7, $week);
            
            // Each day should have required properties
            foreach ($week as $day) {
                $this->assertArrayHasKey('date', $day);
                $this->assertArrayHasKey('day', $day);
                $this->assertArrayHasKey('is_current_month', $day);
                $this->assertArrayHasKey('is_today', $day);
                $this->assertArrayHasKey('is_selected', $day);
                $this->assertArrayHasKey('events', $day);
                $this->assertArrayHasKey('event_count', $day);
                $this->assertArrayHasKey('has_events', $day);
            }
        }
    }

    /** @test */
    public function it_formats_month_correctly()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        $formattedMonth = $component->call('getFormattedMonth');
        
        $expectedFormat = Carbon::now()->format('F Y');
        $this->assertEquals($expectedFormat, $formattedMonth);
    }

    /** @test */
    public function it_returns_correct_event_type_colors()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        // Test known event types
        $this->assertEquals('bg-blue-500', $component->call('getEventTypeColor', 'class'));
        $this->assertEquals('bg-red-500', $component->call('getEventTypeColor', 'exam'));
        $this->assertEquals('bg-yellow-500', $component->call('getEventTypeColor', 'assignment'));
        $this->assertEquals('bg-green-500', $component->call('getEventTypeColor', 'event'));
        
        // Test unknown event type (should return default)
        $this->assertEquals('bg-gray-400', $component->call('getEventTypeColor', 'unknown'));
    }

    /** @test */
    public function it_checks_user_permissions_for_creating_events()
    {
        // Test with regular user (should not be able to create events)
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser);
        
        $component = Livewire::test(CalendarWidgetComponent::class);
        $this->assertFalse($component->call('canCreateEvents'));
        
        // Test with teacher (should be able to create events)
        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');
        $this->actingAs($teacher);
        
        $component = Livewire::test(CalendarWidgetComponent::class);
        $this->assertTrue($component->call('canCreateEvents'));
    }

    /** @test */
    public function it_loads_selected_date_events()
    {
        $testDate = Carbon::now()->addDays(3);
        
        // Create events for the test date
        CalendarEvent::factory()->create([
            'user_id' => $this->user->id,
            'title' => 'Morning Event',
            'start_date' => $testDate->copy()->setTime(9, 0),
            'end_date' => $testDate->copy()->setTime(10, 0),
            'event_type' => 'meeting',
        ]);
        
        CalendarEvent::factory()->create([
            'user_id' => $this->user->id,
            'title' => 'Afternoon Event',
            'start_date' => $testDate->copy()->setTime(14, 0),
            'end_date' => $testDate->copy()->setTime(15, 0),
            'event_type' => 'class',
        ]);

        $component = Livewire::test(CalendarWidgetComponent::class);
        
        // Select the test date
        $component->call('selectDate', $testDate->format('Y-m-d'));
        
        $selectedDateEvents = $component->get('selectedDateEvents');
        $this->assertCount(2, $selectedDateEvents);
    }

    /** @test */
    public function it_clears_selected_date_when_navigating_months()
    {
        $component = Livewire::test(CalendarWidgetComponent::class);
        
        // Select a date
        $component->call('selectDate', '2024-01-15');
        $this->assertNotNull($component->get('selectedDate'));
        
        // Navigate to next month
        $component->call('nextMonth');
        
        // Selected date should be cleared
        $this->assertNull($component->get('selectedDate'));
        $this->assertEmpty($component->get('selectedDateEvents'));
    }
}