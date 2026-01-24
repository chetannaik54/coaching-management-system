<?php

namespace App\Contracts;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

interface CalendarServiceInterface
{
    /**
     * Get events for a user for a specific month
     *
     * @param User $user
     * @param Carbon $month
     * @return Collection
     */
    public function getEventsForUser(User $user, Carbon $month): Collection;

    /**
     * Get upcoming events for a user
     *
     * @param User $user
     * @param int $days
     * @return Collection
     */
    public function getUpcomingEvents(User $user, int $days = 7): Collection;

    /**
     * Create a new calendar event
     *
     * @param array $eventData
     * @return mixed
     */
    public function createEvent(array $eventData);

    /**
     * Get events for a specific date
     *
     * @param User $user
     * @param Carbon $date
     * @return Collection
     */
    public function getEventsForDate(User $user, Carbon $date): Collection;

    /**
     * Get role-specific event types
     *
     * @param User $user
     * @return array
     */
    public function getRoleSpecificEventTypes(User $user): array;
}