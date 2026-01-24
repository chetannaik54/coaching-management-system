<?php

namespace App\Livewire;

use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class DashboardCalendarWidget extends Component
{
    /**
     * Current month being displayed
     */
    public Carbon $currentMonth;

    /**
     * Calendar events for the current month
     */
    public $events = [];

    /**
     * Widget size (compact, medium, large)
     */
    public string $size = 'compact';

    /**
     * Show only upcoming events
     */
    public bool $upcomingOnly = false;

    /**
     * Maximum number of events to show in upcoming list
     */
    public int $maxUpcomingEvents = 5;

    /**
     * Component initialization
     */
    public function mount($size = 'compact', $upcomingOnly = false, $maxUpcomingEvents = 5)
    {
        $this->size = $size;
        $this->upcomingOnly = $upcomingOnly;
        $this->maxUpcomingEvents = $maxUpcomingEvents;
        $this->currentMonth = Carbon::now()->startOfMonth();
        $this->loadEvents();
    }

    /**
     * Get calendar service instance
     */
    protected function getCalendarService(): CalendarService
    {
        return app(CalendarService::class);
    }

    /**
     * Navigate to previous month
     */
    public function previousMonth()
    {
        $this->currentMonth = $this->currentMonth->copy()->subMonth();
        $this->loadEvents();
    }

    /**
     * Navigate to next month
     */
    public function nextMonth()
    {
        $this->currentMonth = $this->currentMonth->copy()->addMonth();
        $this->loadEvents();
    }

    /**
     * Navigate to current month
     */
    public function goToCurrentMonth()
    {
        $this->currentMonth = Carbon::now()->startOfMonth();
        $this->loadEvents();
    }

    /**
     * Load events for the current month
     */
    protected function loadEvents()
    {
        $user = Auth::user();
        if (!$user) {
            $this->events = [];
            return;
        }

        try {
            $calendarService = $this->getCalendarService();
            
            if ($this->upcomingOnly) {
                // Get upcoming events for the next 30 days
                $events = $calendarService->getUpcomingEvents($user, 30);
                $this->events = $events->take($this->maxUpcomingEvents)->toArray();
            } else {
                // Get events for the current month
                $events = $calendarService->getEventsForUser($user, $this->currentMonth);
                
                // Group events by date for easier calendar rendering
                $this->events = $events->groupBy(function ($event) {
                    return Carbon::parse($event->start_date)->format('Y-m-d');
                })->toArray();
            }
            
        } catch (\Exception $e) {
            \Log::error('Error loading dashboard calendar events: ' . $e->getMessage());
            $this->events = [];
        }
    }

    /**
     * Get today's events
     */
    public function getTodayEvents()
    {
        $today = Carbon::today()->format('Y-m-d');
        return $this->events[$today] ?? [];
    }

    /**
     * Get upcoming events (next 7 days)
     */
    public function getUpcomingEvents()
    {
        if ($this->upcomingOnly) {
            return $this->events;
        }

        $upcomingEvents = [];
        $today = Carbon::today();
        
        for ($i = 0; $i < 7; $i++) {
            $date = $today->copy()->addDays($i);
            $dateString = $date->format('Y-m-d');
            
            if (isset($this->events[$dateString])) {
                foreach ($this->events[$dateString] as $event) {
                    $upcomingEvents[] = array_merge($event, ['date' => $date]);
                }
            }
        }
        
        return array_slice($upcomingEvents, 0, $this->maxUpcomingEvents);
    }

    /**
     * Get mini calendar grid (for compact view)
     */
    public function getMiniCalendarGrid()
    {
        if ($this->size !== 'compact') {
            return [];
        }

        $startOfMonth = $this->currentMonth->copy()->startOfMonth();
        $endOfMonth = $this->currentMonth->copy()->endOfMonth();
        
        // Start from the beginning of the week containing the first day of the month
        $startDate = $startOfMonth->copy()->startOfWeek(Carbon::SUNDAY);
        
        // End at the end of the week containing the last day of the month
        $endDate = $endOfMonth->copy()->endOfWeek(Carbon::SATURDAY);
        
        $calendar = [];
        $currentDate = $startDate->copy();
        
        while ($currentDate->lte($endDate)) {
            $week = [];
            
            for ($i = 0; $i < 7; $i++) {
                $dateString = $currentDate->format('Y-m-d');
                $dayEvents = $this->events[$dateString] ?? [];
                
                $week[] = [
                    'date' => $currentDate->copy(),
                    'day' => $currentDate->day,
                    'is_current_month' => $currentDate->month === $this->currentMonth->month,
                    'is_today' => $currentDate->isToday(),
                    'has_events' => count($dayEvents) > 0,
                    'event_count' => count($dayEvents),
                ];
                
                $currentDate->addDay();
            }
            
            $calendar[] = $week;
        }
        
        return $calendar;
    }

    /**
     * Get formatted month/year for display
     */
    public function getFormattedMonth()
    {
        return $this->currentMonth->format('F Y');
    }

    /**
     * Get event type color class
     */
    public function getEventTypeColor($eventType)
    {
        $colors = [
            'class' => 'bg-blue-100 text-blue-800',
            'exam' => 'bg-red-100 text-red-800',
            'assignment' => 'bg-yellow-100 text-yellow-800',
            'event' => 'bg-green-100 text-green-800',
            'holiday' => 'bg-purple-100 text-purple-800',
            'meeting' => 'bg-indigo-100 text-indigo-800',
            'training' => 'bg-pink-100 text-pink-800',
            'parent_meeting' => 'bg-orange-100 text-orange-800',
            'evaluation' => 'bg-teal-100 text-teal-800',
        ];

        return $colors[$eventType] ?? 'bg-gray-100 text-gray-800';
    }

    /**
     * Get event type icon
     */
    public function getEventTypeIcon($eventType)
    {
        $icons = [
            'class' => '📚',
            'exam' => '📝',
            'assignment' => '📋',
            'event' => '🎉',
            'holiday' => '🏖️',
            'meeting' => '👥',
            'training' => '🎓',
            'parent_meeting' => '👨‍👩‍👧‍👦',
            'evaluation' => '📊',
        ];

        return $icons[$eventType] ?? '📅';
    }

    /**
     * Format event time
     */
    public function formatEventTime($event)
    {
        $startTime = Carbon::parse($event['start_date']);
        $endTime = Carbon::parse($event['end_date']);
        
        if ($event['is_all_day'] ?? false) {
            return 'All Day';
        }
        
        if ($startTime->format('Y-m-d') === $endTime->format('Y-m-d')) {
            return $startTime->format('g:i A') . ' - ' . $endTime->format('g:i A');
        }
        
        return $startTime->format('M j, g:i A') . ' - ' . $endTime->format('M j, g:i A');
    }

    /**
     * Check if user can create events
     */
    public function canCreateEvents()
    {
        $user = Auth::user();
        return $user && ($user->isOwner() || $user->isAdmin() || $user->isTeacher());
    }

    /**
     * Render the component
     */
    public function render()
    {
        return view('livewire.dashboard-calendar-widget', [
            'miniCalendarGrid' => $this->getMiniCalendarGrid(),
            'todayEvents' => $this->getTodayEvents(),
            'upcomingEvents' => $this->getUpcomingEvents(),
            'formattedMonth' => $this->getFormattedMonth(),
            'canCreateEvents' => $this->canCreateEvents(),
        ]);
    }
}