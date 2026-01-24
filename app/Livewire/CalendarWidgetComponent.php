<?php

namespace App\Livewire;

use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CalendarWidgetComponent extends Component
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
     * Selected date for event details
     */
    public $selectedDate = null;

    /**
     * Events for the selected date
     */
    public $selectedDateEvents = [];

    /**
     * Current event filter
     */
    public $eventFilter = 'all';

    /**
     * Available event filters
     */
    public $availableFilters = [
        'all' => 'All Events',
        'class' => 'Classes',
        'exam' => 'Exams',
        'assignment' => 'Assignments',
        'holiday' => 'Holidays',
        'meeting' => 'Meetings',
        'event' => 'Events'
    ];

    /**
     * Component initialization
     */
    public function mount()
    {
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
        $this->clearSelectedDate();
    }

    /**
     * Navigate to next month
     */
    public function nextMonth()
    {
        $this->currentMonth = $this->currentMonth->copy()->addMonth();
        $this->loadEvents();
        $this->clearSelectedDate();
    }

    /**
     * Navigate to current month
     */
    public function goToCurrentMonth()
    {
        $this->currentMonth = Carbon::now()->startOfMonth();
        $this->loadEvents();
        $this->clearSelectedDate();
    }

    /**
     * Select a specific date to view events
     */
    public function selectDate($date)
    {
        $this->selectedDate = $date;
        $this->loadSelectedDateEvents();
    }

    /**
     * Clear selected date
     */
    public function clearSelectedDate()
    {
        $this->selectedDate = null;
        $this->selectedDateEvents = [];
    }

    /**
     * Set event filter
     */
    public function setEventFilter($filter)
    {
        $this->eventFilter = $filter;
        $this->loadEvents();
        $this->clearSelectedDate();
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
            $events = $calendarService->getEventsForUser($user, $this->currentMonth);
            
            // Apply filter if not 'all'
            if ($this->eventFilter !== 'all') {
                $events = $events->filter(function ($event) {
                    return $event->event_type === $this->eventFilter;
                });
            }
            
            // Group events by date for easier calendar rendering
            $this->events = $events->groupBy(function ($event) {
                return Carbon::parse($event->start_date)->format('Y-m-d');
            })->toArray();
            
        } catch (\Exception $e) {
            \Log::error('Error loading calendar events: ' . $e->getMessage());
            $this->events = [];
        }
    }

    /**
     * Load events for the selected date
     */
    protected function loadSelectedDateEvents()
    {
        if (!$this->selectedDate) {
            $this->selectedDateEvents = [];
            return;
        }

        $user = Auth::user();
        if (!$user) {
            $this->selectedDateEvents = [];
            return;
        }

        try {
            $calendarService = $this->getCalendarService();
            $date = Carbon::parse($this->selectedDate);
            $events = $calendarService->getEventsForDate($user, $date);
            $this->selectedDateEvents = $events->toArray();
            
        } catch (\Exception $e) {
            \Log::error('Error loading events for selected date: ' . $e->getMessage());
            $this->selectedDateEvents = [];
        }
    }

    /**
     * Get calendar grid data
     */
    public function getCalendarGrid()
    {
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
                    'is_selected' => $this->selectedDate === $dateString,
                    'events' => $dayEvents,
                    'event_count' => count($dayEvents),
                    'has_events' => count($dayEvents) > 0,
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
            'class' => 'bg-blue-500',
            'exam' => 'bg-red-500',
            'assignment' => 'bg-yellow-500',
            'event' => 'bg-green-500',
            'holiday' => 'bg-purple-500',
            'meeting' => 'bg-indigo-500',
            'training' => 'bg-pink-500',
            'parent_meeting' => 'bg-orange-500',
            'evaluation' => 'bg-teal-500',
            'audit' => 'bg-gray-500',
            'inspection' => 'bg-cyan-500',
            'conference' => 'bg-lime-500',
            'review' => 'bg-amber-500',
            'planning' => 'bg-emerald-500',
        ];

        return $colors[$eventType] ?? 'bg-gray-400';
    }

    /**
     * Get event detail URL
     */
    public function getEventDetailUrl($event)
    {
        // This would typically route to a detailed event view
        // For now, return a placeholder
        return route('calendar.event', ['id' => $event['id'] ?? 0]);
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
     * Get upcoming events for the next 7 days
     */
    public function getUpcomingEvents()
    {
        $user = Auth::user();
        if (!$user) {
            return collect([]);
        }

        try {
            $calendarService = $this->getCalendarService();
            $startDate = Carbon::now();
            $endDate = Carbon::now()->addDays(7);
            
            $events = $calendarService->getEventsInDateRange($user, $startDate, $endDate);
            
            // Apply filter if not 'all'
            if ($this->eventFilter !== 'all') {
                $events = $events->filter(function ($event) {
                    return $event->event_type === $this->eventFilter;
                });
            }
            
            return $events->sortBy('start_date')->take(5);
            
        } catch (\Exception $e) {
            \Log::error('Error loading upcoming events: ' . $e->getMessage());
            return collect([]);
        }
    }

    /**
     * Render the component
     */
    public function render()
    {
        return view('livewire.calendar-widget-component', [
            'calendarGrid' => $this->getCalendarGrid(),
            'formattedMonth' => $this->getFormattedMonth(),
            'canCreateEvents' => $this->canCreateEvents(),
            'upcomingEvents' => $this->getUpcomingEvents(),
        ]);
    }
}