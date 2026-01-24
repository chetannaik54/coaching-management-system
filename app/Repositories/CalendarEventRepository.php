<?php

namespace App\Repositories;

use App\Models\CalendarEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CalendarEventRepository extends BaseRepository
{
    /**
     * Create a new repository instance
     */
    public function __construct(CalendarEvent $model)
    {
        parent::__construct($model);
    }

    /**
     * Get events for a user in a specific month
     */
    public function getEventsForUserInMonth(User $user, Carbon $month): Collection
    {
        $role = $user->getRoleNames()->first() ?? 'user';
        
        return $this->model
            ->forRole($role, $user->id)
            ->inMonth($month->year, $month->month)
            ->with(['user', 'batch'])
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Get upcoming events for a user
     */
    public function getUpcomingEventsForUser(User $user, int $days = 7): Collection
    {
        $role = $user->getRoleNames()->first() ?? 'user';
        
        return $this->model
            ->forRole($role, $user->id)
            ->upcoming($days)
            ->with(['user', 'batch'])
            ->get();
    }

    /**
     * Get events for a specific date
     */
    public function getEventsForUserOnDate(User $user, Carbon $date): Collection
    {
        $role = $user->getRoleNames()->first() ?? 'user';
        $startOfDay = $date->copy()->startOfDay();
        $endOfDay = $date->copy()->endOfDay();
        
        return $this->model
            ->forRole($role, $user->id)
            ->where(function ($query) use ($startOfDay, $endOfDay) {
                $query->whereBetween('start_date', [$startOfDay, $endOfDay])
                      ->orWhereBetween('end_date', [$startOfDay, $endOfDay])
                      ->orWhere(function ($q) use ($startOfDay, $endOfDay) {
                          $q->where('start_date', '<=', $startOfDay)
                            ->where('end_date', '>=', $endOfDay);
                      });
            })
            ->with(['user', 'batch'])
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Get events by batch
     */
    public function getEventsByBatch(int $batchId, Carbon $startDate = null, Carbon $endDate = null): Collection
    {
        $query = $this->model->byBatch($batchId);
        
        if ($startDate && $endDate) {
            $query->inDateRange($startDate, $endDate);
        }
        
        return $query->with(['user', 'batch'])
                    ->orderBy('start_date')
                    ->get();
    }

    /**
     * Get events by event type
     */
    public function getEventsByType(string $eventType, Carbon $startDate = null, Carbon $endDate = null): Collection
    {
        $query = $this->model->byEventType($eventType);
        
        if ($startDate && $endDate) {
            $query->inDateRange($startDate, $endDate);
        }
        
        return $query->with(['user', 'batch'])
                    ->orderBy('start_date')
                    ->get();
    }

    /**
     * Get today's events for a user
     */
    public function getTodayEventsForUser(User $user): Collection
    {
        $role = $user->getRoleNames()->first() ?? 'user';
        
        return $this->model
            ->forRole($role, $user->id)
            ->today()
            ->with(['user', 'batch'])
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Create event with validation
     */
    public function createEvent(array $data): CalendarEvent
    {
        $this->logOperation('Creating calendar event', ['data' => $data]);
        
        try {
            // Validate required fields
            $this->validateEventData($data);
            
            // Create the event
            $event = $this->model->create($data);
            
            $this->logOperation('Calendar event created successfully', ['event_id' => $event->id]);
            
            return $event->load(['user', 'batch']);
        } catch (\Exception $e) {
            $this->handleException($e, 'createEvent');
        }
    }

    /**
     * Update event
     */
    public function updateEvent(int $id, array $data): bool
    {
        $this->logOperation('Updating calendar event', ['id' => $id, 'data' => $data]);
        
        try {
            $event = $this->findOrFail($id);
            $result = $event->update($data);
            
            $this->logOperation('Calendar event updated successfully', ['event_id' => $id]);
            
            return $result;
        } catch (\Exception $e) {
            $this->handleException($e, 'updateEvent');
        }
    }

    /**
     * Get events in date range with role filtering
     */
    public function getEventsInDateRange(User $user, Carbon $startDate, Carbon $endDate): Collection
    {
        $role = $user->getRoleNames()->first() ?? 'user';
        
        return $this->model
            ->forRole($role, $user->id)
            ->inDateRange($startDate, $endDate)
            ->with(['user', 'batch'])
            ->orderBy('start_date')
            ->get();
    }

    /**
     * Get events by multiple batches
     */
    public function getEventsByBatches(array $batchIds, Carbon $startDate = null, Carbon $endDate = null): Collection
    {
        $query = $this->model->whereIn('batch_id', $batchIds);
        
        if ($startDate && $endDate) {
            $query->inDateRange($startDate, $endDate);
        }
        
        return $query->with(['user', 'batch'])
                    ->orderBy('start_date')
                    ->get();
    }

    /**
     * Get events for teacher's batches
     */
    public function getEventsForTeacherBatches(User $teacher, Carbon $startDate = null, Carbon $endDate = null): Collection
    {
        if (!$teacher->isTeacher()) {
            return new Collection();
        }
        
        $batchIds = $teacher->teachingBatches()->pluck('id')->toArray();
        
        if (empty($batchIds)) {
            return new Collection();
        }
        
        return $this->getEventsByBatches($batchIds, $startDate, $endDate);
    }

    /**
     * Get events for student's batches
     */
    public function getEventsForStudentBatches(User $user, Carbon $startDate = null, Carbon $endDate = null): Collection
    {
        if (!$user->isStudent() || !$user->student) {
            return new Collection();
        }
        
        $batchIds = $user->student->batches()
            ->wherePivot('status', 'active')
            ->pluck('batches.id')
            ->toArray();
        
        if (empty($batchIds)) {
            return new Collection();
        }
        
        return $this->getEventsByBatches($batchIds, $startDate, $endDate);
    }

    /**
     * Apply search filter for calendar events
     */
    protected function applySearchFilter(Builder $query, string $search): void
    {
        $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('event_type', 'like', "%{$search}%");
        });
    }

    /**
     * Validate event data
     */
    private function validateEventData(array $data): void
    {
        $required = ['title', 'start_date', 'end_date', 'user_id'];
        $missing = array_diff($required, array_keys($data));
        
        if (!empty($missing)) {
            throw new \InvalidArgumentException(
                "Missing required fields: " . implode(', ', $missing)
            );
        }
        
        // Validate dates
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);
        
        if ($endDate->lt($startDate)) {
            throw new \InvalidArgumentException('End date must be after start date');
        }
    }
}