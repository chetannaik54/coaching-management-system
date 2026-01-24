<?php

namespace App\Contracts;

use App\Models\User;
use App\Models\Batch;

interface ScheduleServiceInterface
{
    /**
     * Get teacher's schedule
     *
     * @param User $teacher
     * @return array
     */
    public function getTeacherSchedule(User $teacher): array;

    /**
     * Get student's schedule
     *
     * @param User $student
     * @return array
     */
    public function getStudentSchedule(User $student): array;

    /**
     * Get schedule for a specific batch
     *
     * @param Batch $batch
     * @return array
     */
    public function getBatchSchedule(Batch $batch): array;

    /**
     * Get current or next upcoming class for a user
     *
     * @param User $user
     * @return array|null
     */
    public function getCurrentOrNextClass(User $user): ?array;

    /**
     * Detect schedule conflicts
     *
     * @param array $scheduleData
     * @return array
     */
    public function detectConflicts(array $scheduleData): array;

    /**
     * Format schedule data for tabular display
     *
     * @param array $scheduleData
     * @return array
     */
    public function formatForTable(array $scheduleData): array;
}