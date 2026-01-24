<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface AttendanceMonitorInterface
{
    /**
     * Check attendance thresholds for a collection of students
     *
     * @param Collection $students
     * @return SupportCollection
     */
    public function checkThresholds(Collection $students): SupportCollection;

    /**
     * Get attendance alerts for dashboard display
     *
     * @param User $user
     * @return SupportCollection
     */
    public function getAlertsForDashboard(User $user): SupportCollection;

    /**
     * Update attendance threshold for a batch or globally
     *
     * @param int|null $batchId
     * @param int $threshold
     * @return bool
     */
    public function updateThreshold(?int $batchId, int $threshold): bool;

    /**
     * Get current threshold for a batch or global default
     *
     * @param int|null $batchId
     * @return int
     */
    public function getThreshold(?int $batchId): int;

    /**
     * Get students exceeding attendance threshold
     *
     * @param int|null $batchId
     * @return Collection
     */
    public function getStudentsExceedingThreshold(?int $batchId = null): Collection;
}