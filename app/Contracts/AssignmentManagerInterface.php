<?php

namespace App\Contracts;

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface AssignmentManagerInterface
{
    /**
     * Get assignments for grading by teacher
     */
    public function getAssignmentsForGrading(User $teacher): Collection;

    /**
     * Update grades for assignment submissions
     */
    public function updateGrades(Assignment $assignment, array $grades): bool;

    /**
     * Notify students about grade updates
     */
    public function notifyStudents(Assignment $assignment): void;

    /**
     * Get submissions with grading status
     */
    public function getSubmissionsWithGradingStatus(Assignment $assignment): Collection;

    /**
     * Perform bulk grading operations
     */
    public function performBulkGrading(Assignment $assignment, array $gradingData): bool;
}