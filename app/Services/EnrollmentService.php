<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EnrollmentService extends BaseService
{
    /**
     * Enroll a student in a batch with validation
     */
    public function enrollStudent(Student $student, Batch $batch, array $options = []): array
    {
        return DB::transaction(function () use ($student, $batch, $options) {
            // Validate enrollment
            $validation = $this->validateEnrollment($student, $batch);
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'message' => $validation['message'],
                    'enrollment' => null
                ];
            }

            // Create enrollment
            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'enrolled_at' => $options['enrolled_at'] ?? now()->toDateString(),
                'status' => $options['status'] ?? 'active',
                'notes' => $options['notes'] ?? null,
            ]);

            return [
                'success' => true,
                'message' => 'Student enrolled successfully',
                'enrollment' => $enrollment
            ];
        });
    }

    /**
     * Bulk enroll students with detailed results
     */
    public function bulkEnrollStudents(Collection $students, Batch $batch, array $options = []): array
    {
        $results = [
            'total_attempted' => $students->count(),
            'successful' => 0,
            'failed' => 0,
            'skipped' => 0,
            'capacity_exceeded' => 0,
            'enrollments' => [],
            'errors' => [],
            'details' => []
        ];

        $currentEnrollments = $batch->getCurrentEnrollmentCount();

        foreach ($students as $student) {
            $studentResult = [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'status' => '',
                'message' => ''
            ];

            // Check if already enrolled
            $existing = Enrollment::where('student_id', $student->id)
                ->where('batch_id', $batch->id)
                ->where('status', 'active')
                ->first();

            if ($existing) {
                $studentResult['status'] = 'skipped';
                $studentResult['message'] = 'Already enrolled';
                $results['skipped']++;
                $results['details'][] = $studentResult;
                continue;
            }

            // Check capacity
            if ($batch->max_students && ($currentEnrollments + $results['successful']) >= $batch->max_students) {
                $studentResult['status'] = 'capacity_exceeded';
                $studentResult['message'] = 'Batch at full capacity';
                $results['capacity_exceeded']++;
                $results['details'][] = $studentResult;
                continue;
            }

            // Validate enrollment
            $validation = $this->validateEnrollment($student, $batch);
            if (!$validation['valid']) {
                $studentResult['status'] = 'failed';
                $studentResult['message'] = $validation['message'];
                $results['failed']++;
                $results['errors'][] = $studentResult;
                $results['details'][] = $studentResult;
                continue;
            }

            try {
                $enrollment = Enrollment::create([
                    'student_id' => $student->id,
                    'batch_id' => $batch->id,
                    'enrolled_at' => $options['enrolled_at'] ?? now()->toDateString(),
                    'status' => $options['status'] ?? 'active',
                    'notes' => $options['notes'] ?? null,
                ]);

                $studentResult['status'] = 'success';
                $studentResult['message'] = 'Enrolled successfully';
                $studentResult['enrollment_id'] = $enrollment->id;
                $results['successful']++;
                $results['enrollments'][] = $enrollment;
                $results['details'][] = $studentResult;

            } catch (\Exception $e) {
                $studentResult['status'] = 'failed';
                $studentResult['message'] = 'Database error: ' . $e->getMessage();
                $results['failed']++;
                $results['errors'][] = $studentResult;
                $results['details'][] = $studentResult;
            }
        }

        return $results;
    }

    /**
     * Validate if a student can be enrolled in a batch
     */
    public function validateEnrollment(Student $student, Batch $batch): array
    {
        // Check if student is active
        if ($student->status !== 'active') {
            return [
                'valid' => false,
                'message' => 'Student is not active'
            ];
        }

        // Check if batch is active
        if ($batch->status !== 'active') {
            return [
                'valid' => false,
                'message' => 'Batch is not active'
            ];
        }

        // Check if student is in the same branch as batch
        if ($student->branch_id !== $batch->branch_id) {
            return [
                'valid' => false,
                'message' => 'Student and batch must be in the same branch'
            ];
        }

        // Check if already enrolled
        $existing = Enrollment::where('student_id', $student->id)
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->first();

        if ($existing) {
            return [
                'valid' => false,
                'message' => 'Student is already enrolled in this batch'
            ];
        }

        // Check batch capacity
        if ($batch->max_students) {
            $currentEnrollments = $batch->getCurrentEnrollmentCount();
            if ($currentEnrollments >= $batch->max_students) {
                return [
                    'valid' => false,
                    'message' => 'Batch is at full capacity'
                ];
            }
        }

        return [
            'valid' => true,
            'message' => 'Enrollment is valid'
        ];
    }

    /**
     * Transfer student from one batch to another
     */
    public function transferStudent(Student $student, Batch $fromBatch, Batch $toBatch, array $options = []): array
    {
        return DB::transaction(function () use ($student, $fromBatch, $toBatch, $options) {
            // Find current enrollment
            $currentEnrollment = Enrollment::where('student_id', $student->id)
                ->where('batch_id', $fromBatch->id)
                ->where('status', 'active')
                ->first();

            if (!$currentEnrollment) {
                return [
                    'success' => false,
                    'message' => 'Student is not enrolled in the source batch',
                    'enrollment' => null
                ];
            }

            // Validate new batch enrollment
            $validation = $this->validateEnrollment($student, $toBatch);
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'message' => $validation['message'],
                    'enrollment' => null
                ];
            }

            // Update current enrollment status
            $currentEnrollment->update([
                'status' => 'transferred',
                'completed_at' => now()->toDateString(),
                'notes' => ($currentEnrollment->notes ?? '') . "\nTransferred to {$toBatch->name} on " . now()->format('Y-m-d')
            ]);

            // Create new enrollment
            $newEnrollment = Enrollment::create([
                'student_id' => $student->id,
                'batch_id' => $toBatch->id,
                'enrolled_at' => $options['enrolled_at'] ?? now()->toDateString(),
                'status' => 'active',
                'notes' => $options['notes'] ?? "Transferred from {$fromBatch->name}",
            ]);

            return [
                'success' => true,
                'message' => 'Student transferred successfully',
                'enrollment' => $newEnrollment,
                'previous_enrollment' => $currentEnrollment
            ];
        });
    }

    /**
     * Get enrollment statistics for a batch
     */
    public function getBatchEnrollmentStats(Batch $batch): array
    {
        $enrollments = Enrollment::where('batch_id', $batch->id)->get();

        return [
            'total_enrollments' => $enrollments->count(),
            'active_enrollments' => $enrollments->where('status', 'active')->count(),
            'completed_enrollments' => $enrollments->where('status', 'completed')->count(),
            'dropped_enrollments' => $enrollments->where('status', 'dropped')->count(),
            'transferred_enrollments' => $enrollments->where('status', 'transferred')->count(),
            'capacity_utilization' => $batch->max_students ? 
                round(($enrollments->where('status', 'active')->count() / $batch->max_students) * 100, 2) : null,
            'available_spots' => $batch->max_students ? 
                max(0, $batch->max_students - $enrollments->where('status', 'active')->count()) : null,
            'enrollment_trend' => $this->getEnrollmentTrend($batch),
        ];
    }

    /**
     * Get enrollment trend for a batch over the last 30 days
     */
    private function getEnrollmentTrend(Batch $batch): array
    {
        $thirtyDaysAgo = Carbon::now()->subDays(30);
        
        $enrollments = Enrollment::where('batch_id', $batch->id)
            ->where('enrolled_at', '>=', $thirtyDaysAgo)
            ->selectRaw('DATE(enrolled_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return $enrollments->pluck('count', 'date')->toArray();
    }

    /**
     * Get students eligible for enrollment in a batch
     */
    public function getEligibleStudents(Batch $batch): Collection
    {
        return Student::where('branch_id', $batch->branch_id)
            ->where('status', 'active')
            ->whereDoesntHave('enrollments', function ($query) use ($batch) {
                $query->where('batch_id', $batch->id)
                      ->where('status', 'active');
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Check if batch has capacity for additional enrollments
     */
    public function hasCapacity(Batch $batch, int $additionalStudents = 1): bool
    {
        if (!$batch->max_students || $batch->max_students > 100000) {
            return true; // Unlimited capacity (null or very large number)
        }

        $currentEnrollments = $batch->getCurrentEnrollmentCount();
        return ($currentEnrollments + $additionalStudents) <= $batch->max_students;
    }

    /**
     * Get enrollment history for a student
     */
    public function getStudentEnrollmentHistory(Student $student): Collection
    {
        return Enrollment::where('student_id', $student->id)
            ->with(['batch.teacher', 'batch.branch'])
            ->orderBy('enrolled_at', 'desc')
            ->get();
    }

    /**
     * Generate enrollment report for a date range
     */
    public function generateEnrollmentReport(Carbon $startDate, Carbon $endDate, ?int $branchId = null): array
    {
        $query = Enrollment::whereBetween('enrolled_at', [$startDate, $endDate])
            ->with(['student', 'batch']);

        if ($branchId) {
            $query->whereHas('batch', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        $enrollments = $query->get();

        return [
            'period' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'summary' => [
                'total_enrollments' => $enrollments->count(),
                'active_enrollments' => $enrollments->where('status', 'active')->count(),
                'completed_enrollments' => $enrollments->where('status', 'completed')->count(),
                'dropped_enrollments' => $enrollments->where('status', 'dropped')->count(),
                'transferred_enrollments' => $enrollments->where('status', 'transferred')->count(),
            ],
            'by_batch' => $enrollments->groupBy('batch.name')->map(function ($batchEnrollments) {
                return [
                    'count' => $batchEnrollments->count(),
                    'active' => $batchEnrollments->where('status', 'active')->count(),
                ];
            }),
            'daily_trend' => $enrollments->groupBy(function ($enrollment) {
                return $enrollment->enrolled_at->format('Y-m-d');
            })->map->count(),
            'enrollments' => $enrollments,
        ];
    }
}