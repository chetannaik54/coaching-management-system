<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface TeacherAttendanceInterface
{
    /**
     * Mark teacher as present
     *
     * @param User $teacher
     * @return mixed
     */
    public function markPresent(User $teacher);

    /**
     * Get pending attendance approvals
     *
     * @return Collection
     */
    public function getPendingApprovals(): Collection;

    /**
     * Approve teacher attendance
     *
     * @param mixed $attendanceRecord
     * @return bool
     */
    public function approveAttendance($attendanceRecord): bool;

    /**
     * Reject teacher attendance with reason
     *
     * @param mixed $attendanceRecord
     * @param string $reason
     * @return bool
     */
    public function rejectAttendance($attendanceRecord, string $reason): bool;

    /**
     * Process end-of-day automatic absence marking
     *
     * @return int Number of teachers marked absent
     */
    public function processEndOfDayAbsences(): int;

    /**
     * Get teacher attendance history
     *
     * @param User $teacher
     * @param array $filters
     * @return Collection
     */
    public function getAttendanceHistory(User $teacher, array $filters = []): Collection;
}