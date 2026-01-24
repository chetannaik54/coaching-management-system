<?php

namespace App\Services;

use App\Contracts\AssignmentManagerInterface;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use App\Events\AssignmentGraded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AssignmentGraded as AssignmentGradedNotification;

class AssignmentGradingService extends BaseService implements AssignmentManagerInterface
{
    /**
     * Cache key prefix for assignment grading service
     */
    protected string $cachePrefix = 'assignment_grading';

    /**
     * Cache TTL for assignment data (15 minutes)
     */
    protected int $cacheTtl = 900;

    /**
     * Get assignments for grading by teacher
     */
    public function getAssignmentsForGrading(User $teacher): Collection
    {
        return $this->executeWithLogging(function () use ($teacher) {
            $cacheKey = "teacher_{$teacher->id}_assignments_for_grading";
            
            // Try to get from cache first
            $cachedAssignments = $this->getCachedData($cacheKey);
            if ($cachedAssignments !== null) {
                $this->logInfo("Retrieved cached assignments for grading for teacher {$teacher->id}");
                return collect($cachedAssignments);
            }

            // Get assignments with submissions
            $assignments = Assignment::where('teacher_id', $teacher->id)
                ->with([
                    'batch:id,name,subject',
                    'submissions' => function ($query) {
                        $query->with('student:id,name,email')
                              ->orderBy('submitted_at', 'desc');
                    }
                ])
                ->orderBy('due_date', 'desc')
                ->get();

            // Add grading statistics
            $enrichedAssignments = $assignments->map(function ($assignment) {
                return $this->enrichAssignmentWithGradingStats($assignment);
            });

            // Cache the results
            $this->cacheData($cacheKey, $enrichedAssignments->toArray());
            
            $this->logInfo("Retrieved {$enrichedAssignments->count()} assignments for grading for teacher {$teacher->id}");
            
            return $enrichedAssignments;
        }, 'getAssignmentsForGrading');
    }

    /**
     * Update grades for assignment submissions
     */
    public function updateGrades(Assignment $assignment, array $grades): bool
    {
        return $this->executeWithLogging(function () use ($assignment, $grades) {
            DB::beginTransaction();
            
            try {
                $updatedCount = 0;
                $notificationData = [];

                foreach ($grades as $submissionId => $gradeData) {
                    $submission = AssignmentSubmission::find($submissionId);
                    
                    if (!$submission || $submission->assignment_id !== $assignment->id) {
                        continue;
                    }

                    // Validate grade data
                    $validatedData = $this->validateGradeData($gradeData, $assignment);
                    
                    // Update submission
                    $oldGrade = $submission->grade;
                    $submission->update([
                        'grade' => $validatedData['grade'],
                        'feedback' => $validatedData['feedback'] ?? $submission->feedback,
                        'graded_at' => now(),
                        'graded_by' => auth()->id()
                    ]);

                    $updatedCount++;
                    
                    // Prepare notification data if grade changed
                    if ($oldGrade !== $validatedData['grade']) {
                        $notificationData[] = [
                            'submission' => $submission,
                            'old_grade' => $oldGrade,
                            'new_grade' => $validatedData['grade']
                        ];
                    }
                }

                // Fire assignment graded event
                if ($updatedCount > 0) {
                    event(new AssignmentGraded($assignment, $notificationData));
                }

                DB::commit();
                
                // Clear relevant caches
                $this->clearAssignmentCaches($assignment);
                
                $this->logInfo("Updated grades for {$updatedCount} submissions in assignment {$assignment->id}");
                
                return true;
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->handleException($e, 'updateGrades');
            }
        }, 'updateGrades');
    }

    /**
     * Notify students about grade updates
     */
    public function notifyStudents(Assignment $assignment): void
    {
        $this->executeWithLogging(function () use ($assignment) {
            $gradedSubmissions = $assignment->submissions()
                ->whereNotNull('grade')
                ->whereNotNull('graded_at')
                ->with('student.user')
                ->get();

            foreach ($gradedSubmissions as $submission) {
                if ($submission->student && $submission->student->user) {
                    try {
                        $submission->student->user->notify(
                            new AssignmentGradedNotification($assignment, $submission)
                        );
                        
                        $this->logInfo("Sent grade notification to student {$submission->student->id} for assignment {$assignment->id}");
                    } catch (\Exception $e) {
                        $this->logError("Failed to send notification to student {$submission->student->id}: " . $e->getMessage());
                    }
                }
            }
            
            $this->logInfo("Sent grade notifications for assignment {$assignment->id} to {$gradedSubmissions->count()} students");
        }, 'notifyStudents');
    }

    /**
     * Get assignment grading statistics
     */
    public function getGradingStatistics(Assignment $assignment): array
    {
        return $this->executeWithLogging(function () use ($assignment) {
            $submissions = $assignment->submissions;
            
            $stats = [
                'total_submissions' => $submissions->count(),
                'graded_submissions' => $submissions->whereNotNull('grade')->count(),
                'pending_submissions' => $submissions->whereNull('grade')->count(),
                'average_grade' => 0,
                'grade_distribution' => [],
                'submission_rate' => 0
            ];

            // Calculate average grade
            $gradedSubmissions = $submissions->whereNotNull('grade');
            if ($gradedSubmissions->count() > 0) {
                $stats['average_grade'] = round($gradedSubmissions->avg('grade'), 2);
            }

            // Calculate grade distribution
            $gradeRanges = [
                'A (90-100)' => $gradedSubmissions->whereBetween('grade', [90, 100])->count(),
                'B (80-89)' => $gradedSubmissions->whereBetween('grade', [80, 89])->count(),
                'C (70-79)' => $gradedSubmissions->whereBetween('grade', [70, 79])->count(),
                'D (60-69)' => $gradedSubmissions->whereBetween('grade', [60, 69])->count(),
                'F (0-59)' => $gradedSubmissions->where('grade', '<', 60)->count()
            ];
            $stats['grade_distribution'] = $gradeRanges;

            // Calculate submission rate
            $totalStudents = $assignment->batch->students()->count();
            if ($totalStudents > 0) {
                $stats['submission_rate'] = round(($stats['total_submissions'] / $totalStudents) * 100, 1);
            }

            return $stats;
        }, 'getGradingStatistics');
    }

    /**
     * Bulk grade assignments with same grade/feedback
     */
    public function bulkGrade(Assignment $assignment, array $submissionIds, array $gradeData): bool
    {
        return $this->executeWithLogging(function () use ($assignment, $submissionIds, $gradeData) {
            DB::beginTransaction();
            
            try {
                $validatedData = $this->validateGradeData($gradeData, $assignment);
                
                $updatedCount = AssignmentSubmission::whereIn('id', $submissionIds)
                    ->where('assignment_id', $assignment->id)
                    ->update([
                        'grade' => $validatedData['grade'],
                        'feedback' => $validatedData['feedback'] ?? null,
                        'graded_at' => now(),
                        'graded_by' => auth()->id()
                    ]);

                if ($updatedCount > 0) {
                    // Fire assignment graded event
                    $submissions = AssignmentSubmission::whereIn('id', $submissionIds)->get();
                    $notificationData = $submissions->map(function ($submission) use ($validatedData) {
                        return [
                            'submission' => $submission,
                            'old_grade' => null,
                            'new_grade' => $validatedData['grade']
                        ];
                    })->toArray();

                    event(new AssignmentGraded($assignment, $notificationData));
                }

                DB::commit();
                
                // Clear relevant caches
                $this->clearAssignmentCaches($assignment);
                
                $this->logInfo("Bulk graded {$updatedCount} submissions for assignment {$assignment->id}");
                
                return true;
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->handleException($e, 'bulkGrade');
            }
        }, 'bulkGrade');
    }

    /**
     * Get pending assignments for grading
     */
    public function getPendingAssignments(User $teacher): Collection
    {
        return $this->executeWithLogging(function () use ($teacher) {
            return Assignment::where('teacher_id', $teacher->id)
                ->whereHas('submissions', function ($query) {
                    $query->whereNull('grade');
                })
                ->with([
                    'batch:id,name,subject',
                    'submissions' => function ($query) {
                        $query->whereNull('grade')
                              ->with('student:id,name,email')
                              ->orderBy('submitted_at', 'asc');
                    }
                ])
                ->orderBy('due_date', 'asc')
                ->get()
                ->map(function ($assignment) {
                    return $this->enrichAssignmentWithGradingStats($assignment);
                });
        }, 'getPendingAssignments');
    }

    /**
     * Export grades for an assignment
     */
    public function exportGrades(Assignment $assignment, string $format = 'csv'): array
    {
        return $this->executeWithLogging(function () use ($assignment, $format) {
            $submissions = $assignment->submissions()
                ->with('student:id,name,email')
                ->orderBy('student_id')
                ->get();

            $exportData = [
                'assignment' => [
                    'title' => $assignment->title,
                    'batch' => $assignment->batch->name ?? 'Unknown',
                    'due_date' => $assignment->due_date?->format('Y-m-d H:i:s'),
                    'max_marks' => $assignment->max_marks,
                    'exported_at' => now()->format('Y-m-d H:i:s')
                ],
                'submissions' => $submissions->map(function ($submission) {
                    return [
                        'student_name' => $submission->student->name ?? 'Unknown',
                        'student_email' => $submission->student->email ?? 'Unknown',
                        'submitted_at' => $submission->submitted_at?->format('Y-m-d H:i:s'),
                        'grade' => $submission->grade,
                        'feedback' => $submission->feedback,
                        'graded_at' => $submission->graded_at?->format('Y-m-d H:i:s')
                    ];
                })->toArray(),
                'statistics' => $this->getGradingStatistics($assignment)
            ];

            $this->logInfo("Exported grades for assignment {$assignment->id} in {$format} format");
            
            return $exportData;
        }, 'exportGrades');
    }

    /**
     * Enrich assignment with grading statistics
     */
    private function enrichAssignmentWithGradingStats(Assignment $assignment): Assignment
    {
        $assignment->grading_stats = $this->getGradingStatistics($assignment);
        $assignment->needs_grading = $assignment->grading_stats['pending_submissions'] > 0;
        $assignment->grading_progress = $assignment->grading_stats['total_submissions'] > 0 
            ? round(($assignment->grading_stats['graded_submissions'] / $assignment->grading_stats['total_submissions']) * 100, 1)
            : 0;
        
        return $assignment;
    }

    /**
     * Validate grade data
     */
    private function validateGradeData(array $gradeData, Assignment $assignment): array
    {
        $rules = [
            'grade' => 'required|numeric|min:0|max:' . ($assignment->max_marks ?? 100),
            'feedback' => 'nullable|string|max:1000'
        ];

        $validator = validator($gradeData, $rules);
        
        if ($validator->fails()) {
            throw new \InvalidArgumentException(
                'Invalid grade data: ' . implode(', ', $validator->errors()->all())
            );
        }

        return $validator->validated();
    }

    /**
     * Clear assignment-related caches
     */
    private function clearAssignmentCaches(Assignment $assignment): void
    {
        $patterns = [
            "teacher_{$assignment->teacher_id}_assignments_for_grading",
            "assignment_{$assignment->id}_statistics",
            "assignment_{$assignment->id}_submissions"
        ];

        foreach ($patterns as $pattern) {
            $this->clearCache($pattern);
        }
    }

    /**
     * Get submissions with grading status
     */
    public function getSubmissionsWithGradingStatus(Assignment $assignment): Collection
    {
        return $this->executeWithLogging(function () use ($assignment) {
            return $assignment->submissions()
                ->with(['student:id,name,email'])
                ->get()
                ->map(function ($submission) {
                    $submission->grading_status = $submission->grade !== null ? 'graded' : 'pending';
                    $submission->is_late = $submission->submitted_at && $submission->assignment->due_date 
                        ? $submission->submitted_at->gt($submission->assignment->due_date)
                        : false;
                    return $submission;
                });
        }, 'getSubmissionsWithGradingStatus');
    }

    /**
     * Perform bulk grading operations
     */
    public function performBulkGrading(Assignment $assignment, array $gradingData): bool
    {
        return $this->bulkGrade($assignment, $gradingData['submission_ids'] ?? [], $gradingData);
    }
}