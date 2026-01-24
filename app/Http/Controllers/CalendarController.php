<?php

namespace App\Http\Controllers;

use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CalendarController extends Controller
{
    /**
     * Calendar service instance
     */
    protected CalendarService $calendarService;

    /**
     * Create a new controller instance
     */
    public function __construct(CalendarService $calendarService)
    {
        $this->calendarService = $calendarService;
    }

    /**
     * Display the calendar index page
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $currentMonth = $request->get('month') ? Carbon::parse($request->get('month')) : Carbon::now();
        
        // Get events for the current month
        $events = $this->calendarService->getEventsForUser($user, $currentMonth);
        
        // Get upcoming events for the sidebar
        $upcomingEvents = $this->calendarService->getUpcomingEvents($user, 7);
        
        return view('calendar.index', [
            'events' => $events,
            'upcomingEvents' => $upcomingEvents,
            'currentMonth' => $currentMonth,
            'canCreateEvents' => $user->isOwner() || $user->isAdmin() || $user->isTeacher(),
        ]);
    }

    /**
     * Show the form for creating a new event
     */
    public function create()
    {
        $user = Auth::user();
        
        // Check permissions
        if (!($user->isOwner() || $user->isAdmin() || $user->isTeacher())) {
            abort(403, 'You do not have permission to create events.');
        }
        
        // Get role-specific event types
        $eventTypes = $this->calendarService->getRoleSpecificEventTypes($user);
        
        // Get available batches for the user
        $batches = $this->getAvailableBatches($user);
        
        return view('calendar.create', [
            'eventTypes' => $eventTypes,
            'batches' => $batches,
        ]);
    }

    /**
     * Store a newly created event
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        
        // Check permissions
        if (!($user->isOwner() || $user->isAdmin() || $user->isTeacher())) {
            abort(403, 'You do not have permission to create events.');
        }
        
        // Validate the request
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'event_type' => 'required|string',
            'location' => 'nullable|string|max:255',
            'batch_id' => 'nullable|exists:batches,id',
            'is_all_day' => 'boolean',
            'color' => 'nullable|string|max:7',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $eventData = $request->only([
                'title', 'description', 'start_date', 'end_date', 
                'event_type', 'location', 'batch_id', 'is_all_day', 'color'
            ]);
            
            $event = $this->calendarService->createEvent($eventData);
            
            return redirect()->route('calendar.index')
                ->with('success', 'Event created successfully!');
                
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to create event: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Display the specified event
     */
    public function show($id)
    {
        $user = Auth::user();
        
        try {
            $event = $this->calendarService->getEventById($id);
            
            if (!$event) {
                abort(404, 'Event not found.');
            }
            
            // Check if user can view this event
            if (!$this->canUserViewEvent($user, $event)) {
                abort(403, 'You do not have permission to view this event.');
            }
            
            return view('calendar.show', [
                'event' => $event,
                'canModify' => $this->canUserModifyEvent($user, $event),
            ]);
            
        } catch (\Exception $e) {
            abort(404, 'Event not found.');
        }
    }

    /**
     * Show the form for editing the specified event
     */
    public function edit($id)
    {
        $user = Auth::user();
        
        try {
            $event = $this->calendarService->getEventById($id);
            
            if (!$event) {
                abort(404, 'Event not found.');
            }
            
            // Check permissions
            if (!$this->canUserModifyEvent($user, $event)) {
                abort(403, 'You do not have permission to edit this event.');
            }
            
            // Get role-specific event types
            $eventTypes = $this->calendarService->getRoleSpecificEventTypes($user);
            
            // Get available batches for the user
            $batches = $this->getAvailableBatches($user);
            
            return view('calendar.edit', [
                'event' => $event,
                'eventTypes' => $eventTypes,
                'batches' => $batches,
            ]);
            
        } catch (\Exception $e) {
            abort(404, 'Event not found.');
        }
    }

    /**
     * Update the specified event
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        
        try {
            $event = $this->calendarService->getEventById($id);
            
            if (!$event) {
                abort(404, 'Event not found.');
            }
            
            // Check permissions
            if (!$this->canUserModifyEvent($user, $event)) {
                abort(403, 'You do not have permission to edit this event.');
            }
            
            // Validate the request
            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'description' => 'nullable|string|max:1000',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'event_type' => 'required|string',
                'location' => 'nullable|string|max:255',
                'batch_id' => 'nullable|exists:batches,id',
                'is_all_day' => 'boolean',
                'color' => 'nullable|string|max:7',
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $eventData = $request->only([
                'title', 'description', 'start_date', 'end_date', 
                'event_type', 'location', 'batch_id', 'is_all_day', 'color'
            ]);
            
            $this->calendarService->updateEvent($id, $eventData);
            
            return redirect()->route('calendar.show', $id)
                ->with('success', 'Event updated successfully!');
                
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update event: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Remove the specified event
     */
    public function destroy($id)
    {
        $user = Auth::user();
        
        try {
            $event = $this->calendarService->getEventById($id);
            
            if (!$event) {
                abort(404, 'Event not found.');
            }
            
            // Check permissions
            if (!$this->canUserModifyEvent($user, $event)) {
                abort(403, 'You do not have permission to delete this event.');
            }
            
            $this->calendarService->deleteEvent($id);
            
            return redirect()->route('calendar.index')
                ->with('success', 'Event deleted successfully!');
                
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete event: ' . $e->getMessage()]);
        }
    }

    /**
     * Get events for API (used by calendar widget)
     */
    public function getEvents(Request $request)
    {
        $user = Auth::user();
        
        $start = $request->get('start') ? Carbon::parse($request->get('start')) : Carbon::now()->startOfMonth();
        $end = $request->get('end') ? Carbon::parse($request->get('end')) : Carbon::now()->endOfMonth();
        
        try {
            $events = $this->calendarService->getEventsInDateRange($user, $start, $end);
            
            // Format events for calendar display
            $formattedEvents = $events->map(function ($event) {
                return [
                    'id' => $event->id,
                    'title' => $event->title,
                    'start' => $event->start_date->toISOString(),
                    'end' => $event->end_date->toISOString(),
                    'allDay' => $event->is_all_day ?? false,
                    'color' => $event->color ?? $this->getEventTypeColor($event->event_type),
                    'url' => route('calendar.event', $event->id),
                    'extendedProps' => [
                        'description' => $event->description,
                        'location' => $event->location,
                        'event_type' => $event->event_type,
                        'batch_name' => $event->batch ? $event->batch->name : null,
                    ],
                ];
            });
            
            return response()->json($formattedEvents);
            
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to load events'], 500);
        }
    }

    /**
     * Get available batches for the user
     */
    protected function getAvailableBatches($user)
    {
        if ($user->isOwner() || $user->isAdmin()) {
            return \App\Models\Batch::all();
        }
        
        if ($user->isTeacher()) {
            return $user->teachingBatches ?? collect();
        }
        
        if ($user->isStudent() && $user->student) {
            return $user->student->batches()->wherePivot('status', 'active')->get();
        }
        
        return collect();
    }

    /**
     * Check if user can view an event
     */
    protected function canUserViewEvent($user, $event)
    {
        // Owners and admins can view all events
        if ($user->isOwner() || $user->isAdmin()) {
            return true;
        }
        
        // Users can view their own events
        if ($event->user_id === $user->id) {
            return true;
        }
        
        // Teachers can view events for their batches
        if ($user->isTeacher() && $event->batch_id) {
            $teacherBatchIds = $user->teachingBatches()->pluck('id')->toArray();
            return in_array($event->batch_id, $teacherBatchIds);
        }
        
        // Students can view events for their batches
        if ($user->isStudent() && $user->student && $event->batch_id) {
            $studentBatchIds = $user->student->batches()
                ->wherePivot('status', 'active')
                ->pluck('batches.id')
                ->toArray();
            return in_array($event->batch_id, $studentBatchIds);
        }
        
        return false;
    }

    /**
     * Check if user can modify an event
     */
    protected function canUserModifyEvent($user, $event)
    {
        // Owners and admins can modify any event
        if ($user->isOwner() || $user->isAdmin()) {
            return true;
        }

        // Users can modify their own events
        if ($event->user_id === $user->id) {
            return true;
        }

        // Teachers can modify events for their batches
        if ($user->isTeacher() && $event->batch_id) {
            $teacherBatchIds = $user->teachingBatches()->pluck('id')->toArray();
            return in_array($event->batch_id, $teacherBatchIds);
        }

        return false;
    }

    /**
     * Get event type color
     */
    protected function getEventTypeColor($eventType)
    {
        $colors = [
            'class' => '#3b82f6',
            'exam' => '#ef4444',
            'assignment' => '#f59e0b',
            'event' => '#10b981',
            'holiday' => '#8b5cf6',
            'meeting' => '#6366f1',
            'training' => '#ec4899',
            'parent_meeting' => '#f97316',
            'evaluation' => '#14b8a6',
            'audit' => '#6b7280',
            'inspection' => '#06b6d4',
            'conference' => '#84cc16',
            'review' => '#f59e0b',
            'planning' => '#059669',
        ];

        return $colors[$eventType] ?? '#6b7280';
    }
}