<?php

namespace App\Services;

use App\Contracts\CalendarServiceInterface;
use App\Models\CalendarEvent;
use App\Models\User;
use App\Repositories\CalendarEventRepository;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CalendarService extends BaseService implements CalendarServiceInterface
{
    /**
     * Cache key prefix for calendar service
     */
    protected string $cachePrefix = 'calendar';

    /**
     * Cache TTL for calendar data (30 minutes)
     */
    protected int $cacheTtl = 1800;

    /**
     * Calendar event repository
     */
    private CalendarEventRepository $calendarEventRepository;

    /**
     * Role-specific event types mapping
     */
    private array $roleEventTypes = [
        'student' => [
            'class' => 'Class Session',
            'exam' => 'Examination',
            'assignment' => 'Assignment Due',
            'event' => 'School Event',
            'holiday' => 'Holiday',
            'meeting' => 'Meeting'
        ],
        'teacher' => [
            'class' => 'Teaching Session',
            'exam' => 'Examination',
            'meeting' => 'Staff Meeting',
            'training' => 'Training Session',
            'event' => 'School Event',
            'holiday' => 'Holiday',
            'parent_meeting' => 'Parent Meeting',
            'evaluation' => 'Student Evaluation'
        ],
        'admin' => [
            'meeting' => 'Administrative Meeting',
            'event' => 'School Event',
            'training' => 'Staff Training',
            'audit' => 'System Audit',
            'holiday' => 'Holiday',
            'parent_meeting' => 'Parent Meeting',
            'inspection' => 'Inspection',
            'conference' => 'Conference'
        ],
        'owner' => [
            'meeting' => 'Board Meeting',
            'event' => 'School Event',
            'training' => 'Staff Training',
            'audit' => 'System Audit',
            'holiday' => 'Holiday',
            'inspection' => 'Inspection',
            'conference' => 'Conference',
            'review' => 'Performance Review',
            'planning' => 'Strategic Planning'
        ]
    ];

    /**
     * Create a new calendar service instance
     */
    public function __construct(CalendarEventRepository $calendarEventRepository)
    {
        $this->calendarEventRepository = $calendarEventRepository;
    }

    /**
     * Get events for a user for a specific month with role-based filtering
     */
    public function getEventsForUser(User $user, Carbon $month): Collection
    {
        return $this->executeWithLogging(function () use ($user, $month) {
            $cacheKey = "user_{$user->id}_month_{$month->format('Y-m')}";
            
            // Try to get from cache first
            $cachedEvents = $this->getCachedData($cacheKey);
            if ($cachedEvents !== null) {
                $this->logInfo("Retrieved cached events for user {$user->id} for month {$month->format('Y-m')}");
                return collect($cachedEvents);
            }

            // Get events from repository with role-based filtering
            $events = $this->calendarEventRepository->getEventsForUserInMonth($user, $month);
            
            // Add additional context for each event
            $enrichedEvents = $events->map(function ($event) use ($user) {
                return $this->enrichEventData($event, $user);
            });

            // Cache the results
            $this->cacheData($cacheKey, $enrichedEvents->toArray());
            
            $this->logInfo("Retrieved {$enrichedEvents->count()} events for user {$user->id} for month {$month->format('Y-m')}");
            
            return $enrichedEvents;
        }, 'getEventsForUser');
    }

    /**
     * Get upcoming events for a user for dashboard widgets
     */
    public function getUpcomingEvents(User $user, int $days = 7): Collection
    {
        return $this->executeWithLogging(function () use ($user, $days) {
            $cacheKey = "user_{$user->id}_upcoming_{$days}";
            
            // Try to get from cache first
            $cachedEvents = $this->getCachedData($cacheKey);
            if ($cachedEvents !== null) {
                $this->logInfo("Retrieved cached upcoming events for user {$user->id}");
                return collect($cachedEvents);
            }

            // Get upcoming events from repository
            $events = $this->calendarEventRepository->getUpcomingEventsForUser($user, $days);
            
            // Add additional context for each event
            $enrichedEvents = $events->map(function ($event) use ($user) {
                return $this->enrichEventData($event, $user);
            });

            // Cache the results with shorter TTL for upcoming events (10 minutes)
            $this->cacheData($cacheKey, $enrichedEvents->toArray(), 600);
            
            $this->logInfo("Retrieved {$enrichedEvents->count()} upcoming events for user {$user->id}");
            
            return $enrichedEvents;
        }, 'getUpcomingEvents');
    }

    /**
     * Create a new calendar event with validation and role-based permissions
     */
    public function createEvent(array $eventData): CalendarEvent
    {
        return $this->executeWithLogging(function () use ($eventData) {
            // Validate user permissions
            $user = Auth::user();
            if (!$user) {
                throw new \UnauthorizedHttpException('User must be authenticated to create events');
            }

            // Validate and sanitize event data
            $validatedData = $this->validateAndSanitizeEventData($eventData, $user);
            
            // Create the event
            $event = $this->calendarEventRepository->createEvent($validatedData);
            
            // Clear relevant caches
            $this->clearUserEventCaches($user->id);
            
            $this->logInfo("Created calendar event {$event->id} for user {$user->id}");
            
            return $event;
        }, 'createEvent');
    }

    /**
     * Get events for a specific date
     */
    public function getEventsForDate(User $user, Carbon $date): Collection
    {
        return $this->executeWithLogging(function () use ($user, $date) {
            $cacheKey = "user_{$user->id}_date_{$date->format('Y-m-d')}";
            
            // Try to get from cache first
            $cachedEvents = $this->getCachedData($cacheKey);
            if ($cachedEvents !== null) {
                $this->logInfo("Retrieved cached events for user {$user->id} for date {$date->format('Y-m-d')}");
                return collect($cachedEvents);
            }

            // Get events from repository
            $events = $this->calendarEventRepository->getEventsForUserOnDate($user, $date);
            
            // Add additional context for each event
            $enrichedEvents = $events->map(function ($event) use ($user) {
                return $this->enrichEventData($event, $user);
            });

            // Cache the results
            $this->cacheData($cacheKey, $enrichedEvents->toArray());
            
            $this->logInfo("Retrieved {$enrichedEvents->count()} events for user {$user->id} for date {$date->format('Y-m-d')}");
            
            return $enrichedEvents;
        }, 'getEventsForDate');
    }

    /**
     * Get role-specific event types
     */
    public function getRoleSpecificEventTypes(User $user): array
    {
        $role = $user->getRoleNames()->first() ?? 'student';
        
        return $this->roleEventTypes[$role] ?? $this->roleEventTypes['student'];
    }

    /**
     * Get events in date range for a user
     */
    public function getEventsInDateRange(User $user, Carbon $startDate, Carbon $endDate): Collection
    {
        return $this->executeWithLogging(function () use ($user, $startDate, $endDate) {
            $cacheKey = "user_{$user->id}_range_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}";
            
            // Try to get from cache first
            $cachedEvents = $this->getCachedData($cacheKey);
            if ($cachedEvents !== null) {
                return collect($cachedEvents);
            }

            // Get events from repository
            $events = $this->calendarEventRepository->getEventsInDateRange($user, $startDate, $endDate);
            
            // Add additional context for each event
            $enrichedEvents = $events->map(function ($event) use ($user) {
                return $this->enrichEventData($event, $user);
            });

            // Cache the results
            $this->cacheData($cacheKey, $enrichedEvents->toArray());
            
            return $enrichedEvents;
        }, 'getEventsInDateRange');
    }

    /**
     * Get today's events for a user
     */
    public function getTodayEvents(User $user): Collection
    {
        return $this->getEventsForDate($user, Carbon::today());
    }

    /**
     * Get events for teacher's batches
     */
    public function getEventsForTeacherBatches(User $teacher, Carbon $startDate = null, Carbon $endDate = null): Collection
    {
        if (!$teacher->isTeacher()) {
            return collect();
        }

        return $this->executeWithLogging(function () use ($teacher, $startDate, $endDate) {
            $events = $this->calendarEventRepository->getEventsForTeacherBatches($teacher, $startDate, $endDate);
            
            return $events->map(function ($event) use ($teacher) {
                return $this->enrichEventData($event, $teacher);
            });
        }, 'getEventsForTeacherBatches');
    }

    /**
     * Get events for student's batches
     */
    public function getEventsForStudentBatches(User $student, Carbon $startDate = null, Carbon $endDate = null): Collection
    {
        if (!$student->isStudent()) {
            return collect();
        }

        return $this->executeWithLogging(function () use ($student, $startDate, $endDate) {
            $events = $this->calendarEventRepository->getEventsForStudentBatches($student, $startDate, $endDate);
            
            return $events->map(function ($event) use ($student) {
                return $this->enrichEventData($event, $student);
            });
        }, 'getEventsForStudentBatches');
    }

    /**
     * Update an existing calendar event
     */
    public function updateEvent(int $eventId, array $eventData): bool
    {
        return $this->executeWithLogging(function () use ($eventId, $eventData) {
            $user = Auth::user();
            if (!$user) {
                throw new \UnauthorizedHttpException('User must be authenticated to update events');
            }

            // Get the existing event to check permissions
            $existingEvent = $this->calendarEventRepository->findOrFail($eventId);
            
            // Check if user can update this event
            if (!$this->canUserModifyEvent($user, $existingEvent)) {
                throw new \UnauthorizedHttpException('User does not have permission to update this event');
            }

            // Validate and sanitize event data
            $validatedData = $this->validateAndSanitizeEventData($eventData, $user, $existingEvent);
            
            // Update the event
            $result = $this->calendarEventRepository->updateEvent($eventId, $validatedData);
            
            // Clear relevant caches
            $this->clearUserEventCaches($existingEvent->user_id);
            if ($existingEvent->user_id !== $user->id) {
                $this->clearUserEventCaches($user->id);
            }
            
            $this->logInfo("Updated calendar event {$eventId}");
            
            return $result;
        }, 'updateEvent');
    }

    /**
     * Delete a calendar event
     */
    public function deleteEvent(int $eventId): bool
    {
        return $this->executeWithLogging(function () use ($eventId) {
            $user = Auth::user();
            if (!$user) {
                throw new \UnauthorizedHttpException('User must be authenticated to delete events');
            }

            // Get the existing event to check permissions
            $existingEvent = $this->calendarEventRepository->findOrFail($eventId);
            
            // Check if user can delete this event
            if (!$this->canUserModifyEvent($user, $existingEvent)) {
                throw new \UnauthorizedHttpException('User does not have permission to delete this event');
            }
            
            // Delete the event
            $result = $this->calendarEventRepository->delete($eventId);
            
            // Clear relevant caches
            $this->clearUserEventCaches($existingEvent->user_id);
            
            $this->logInfo("Deleted calendar event {$eventId}");
            
            return $result;
        }, 'deleteEvent');
    }

    /**
     * Get a calendar event by ID
     */
    public function getEventById(int $eventId): ?CalendarEvent
    {
        return $this->executeWithLogging(function () use ($eventId) {
            $event = $this->calendarEventRepository->find($eventId);
            
            if ($event) {
                $user = Auth::user();
                return $this->enrichEventData($event, $user);
            }
            
            return null;
        }, 'getEventById');
    }

    /**
     * Enrich event data with additional context
     */
    private function enrichEventData(CalendarEvent $event, User $user): CalendarEvent
    {
        // Add computed properties
        $event->is_today = $event->isToday();
        $event->is_upcoming = $event->isUpcoming();
        $event->is_past = $event->isPast();
        $event->duration_minutes = $event->getDurationInMinutes();
        $event->formatted_date_range = $event->getFormattedDateRange();
        
        // Add role-specific context
        $role = $user->getRoleNames()->first() ?? 'student';
        $event->user_role = $role;
        $event->can_modify = $this->canUserModifyEvent($user, $event);
        
        return $event;
    }

    /**
     * Validate and sanitize event data
     */
    private function validateAndSanitizeEventData(array $eventData, User $user, CalendarEvent $existingEvent = null): array
    {
        // Set default user_id if not provided
        if (!isset($eventData['user_id'])) {
            $eventData['user_id'] = $user->id;
        }

        // Validate required fields
        $requiredFields = ['title', 'start_date', 'end_date'];
        $this->validateRequiredFields($eventData, $requiredFields);

        // Validate dates
        $startDate = Carbon::parse($eventData['start_date']);
        $endDate = Carbon::parse($eventData['end_date']);
        
        if ($endDate->lt($startDate)) {
            throw new \InvalidArgumentException('End date must be after start date');
        }

        // Validate event type
        $roleEventTypes = $this->getRoleSpecificEventTypes($user);
        if (isset($eventData['event_type']) && !array_key_exists($eventData['event_type'], $roleEventTypes)) {
            throw new \InvalidArgumentException('Invalid event type for user role');
        }

        // Validate batch access if batch_id is provided
        if (isset($eventData['batch_id']) && $eventData['batch_id']) {
            $this->validateBatchAccess($user, $eventData['batch_id']);
        }

        // Filter allowed fields based on user role
        $allowedFields = $this->getAllowedFieldsForRole($user);
        $sanitizedData = $this->filterAllowedFields($eventData, $allowedFields);

        return $sanitizedData;
    }

    /**
     * Get allowed fields for user role
     */
    private function getAllowedFieldsForRole(User $user): array
    {
        $baseFields = ['title', 'description', 'start_date', 'end_date', 'event_type', 'is_all_day', 'location'];
        
        $role = $user->getRoleNames()->first() ?? 'student';
        
        switch ($role) {
            case 'owner':
            case 'admin':
                return array_merge($baseFields, ['user_id', 'batch_id', 'color']);
            case 'teacher':
                return array_merge($baseFields, ['batch_id', 'color']);
            case 'student':
            default:
                return $baseFields;
        }
    }

    /**
     * Check if user can modify an event
     */
    private function canUserModifyEvent(User $user, CalendarEvent $event): bool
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
     * Validate batch access for user
     */
    private function validateBatchAccess(User $user, int $batchId): void
    {
        // Owners and admins have access to all batches
        if ($user->isOwner() || $user->isAdmin()) {
            return;
        }

        // Teachers can only access their assigned batches
        if ($user->isTeacher()) {
            $teacherBatchIds = $user->teachingBatches()->pluck('id')->toArray();
            if (!in_array($batchId, $teacherBatchIds)) {
                throw new \UnauthorizedHttpException('User does not have access to this batch');
            }
            return;
        }

        // Students can only access their enrolled batches
        if ($user->isStudent() && $user->student) {
            $studentBatchIds = $user->student->batches()
                ->wherePivot('status', 'active')
                ->pluck('batches.id')
                ->toArray();
            if (!in_array($batchId, $studentBatchIds)) {
                throw new \UnauthorizedHttpException('User does not have access to this batch');
            }
            return;
        }

        throw new \UnauthorizedHttpException('User does not have access to this batch');
    }

    /**
     * Clear user-specific event caches
     */
    private function clearUserEventCaches(int $userId): void
    {
        // This is a simplified cache clearing - in production you might want to use cache tags
        $patterns = [
            "user_{$userId}_month_",
            "user_{$userId}_upcoming_",
            "user_{$userId}_date_",
            "user_{$userId}_range_"
        ];

        foreach ($patterns as $pattern) {
            // Note: This is a simplified implementation
            // In production, you might want to use Redis SCAN or cache tags
            $this->clearCache($pattern);
        }
    }
}