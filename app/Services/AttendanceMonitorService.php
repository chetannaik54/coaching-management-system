<?php

namespace App\Services;

use App\Contracts\AttendanceMonitorInterface;
use App\Models\User;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\AttendanceThreshold;
use App\Repositories\AttendanceThresholdRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;
use Carbon\Carbon;

class AttendanceMonitorService extends BaseService implements AttendanceMonitorInterface
{
    protected AttendanceThresholdRepository $thresholdRepository;

    /**
     * Cache key prefix for attendance monitoring
     */
    protected string $cachePrefix = 'attendance_monitor';

    /**
     * Cache TTL for attendance data (30 minutes)
     */
    protected int $cacheTtl = 1800;

    public function __construct(AttendanceThresholdRepository $thresholdRepository)
    {
        $this->thresholdRepository = $thresholdRepository;
    }

    /**
     * Check attendance thresholds for a collection of students
     *
     * @param Collection $students
     * @return SupportCollection
     */
    public function checkThresholds(Collection $students): SupportCollection
    {
        return $this->executeWithLogging(function () use ($students) {
            $alerts = collect();

            foreach ($students as $student) {
                $studentAlerts = $this->checkStudentThresholds($student);
                if ($studentAlerts->isNotEmpty()) {
                    $alerts = $alerts->merge($studentAlerts);
                }
            }

            return $alerts;
        }, 'checkThresholds');
    }

    /**
     * Get attendance alerts for dashboard display
     *
     * @param User $user
     * @return SupportCollection
     */
    public function getAlertsForDashboard(User $user): SupportCollection
    {
        $cacheKey = "dashboard_alerts_{$user->id}";
        
        return $this->getCachedData($cacheKey) ?? $this->cacheData($cacheKey, 
            $this->executeWithLogging(function () use ($user) {
                $alerts = collect();

                if ($user->isStudent()) {
                    // Get alerts for the student user
                    $student = $user->student;
                    if ($student) {
                        $alerts = $this->checkStudentThresholds($student);
                    }
                } elseif ($user->isTeacher()) {
                    // Get alerts for all students in teacher's batches
                    $alerts = $this->getTeacherBatchAlerts($user);
                } elseif ($user->isAdmin() || $user->isOwner()) {
                    // Get all alerts for admin/owner
                    $alerts = $this->getAllSystemAlerts($user);
                }

                return $alerts;
            }, 'getAlertsForDashboard')
        );
    }

    /**
     * Update attendance threshold for a batch or globally
     *
     * @param int|null $batchId
     * @param int $threshold
     * @return bool
     */
    public function updateThreshold(?int $batchId, int $threshold): bool
    {
        return $this->executeWithLogging(function () use ($batchId, $threshold) {
            $user = auth()->user();
            if (!$user) {
                throw new AuthorizationException('User not authenticated');
            }

            // Validate threshold value
            if ($threshold < 1 || $threshold > 100) {
                throw new \InvalidArgumentException('Threshold must be between 1 and 100');
            }

            // Check permissions
            if (!$user->isAdmin() && !$user->isOwner()) {
                throw new AuthorizationException('Insufficient permissions to update thresholds');
            }

            $this->thresholdRepository->createOrUpdateThreshold(
                $batchId,
                $threshold,
                $user->id
            );

            // Clear related cache
            $this->clearThresholdCache($batchId);

            $this->logInfo("Threshold updated", [
                'batch_id' => $batchId,
                'threshold' => $threshold,
                'updated_by' => $user->id
            ]);

            return true;
        }, 'updateThreshold');
    }

    /**
     * Get current threshold for a batch or global default
     *
     * @param int|null $batchId
     * @return int
     */
    public function getThreshold(?int $batchId): int
    {
        // Disable caching for testing
        return $this->executeWithLogging(function () use ($batchId) {
            $threshold = $this->thresholdRepository->getThreshold($batchId);
            
            return $threshold ? $threshold->threshold_count : $this->thresholdRepository->getDefaultThreshold();
        }, 'getThreshold');
    }

    /**
     * Get students exceeding attendance threshold
     *
     * @param int|null $batchId
     * @return Collection
     */
    public function getStudentsExceedingThreshold(?int $batchId = null): Collection
    {
        // Disable caching for testing
        return $this->executeWithLogging(function () use ($batchId) {
            $query = Student::active()->with(['user', 'batches']);

            if ($batchId) {
                $query->whereHas('batches', function ($q) use ($batchId) {
                    $q->where('batches.id', $batchId);
                });
            }

            $students = $query->get();
            $exceedingStudents = new Collection();

            foreach ($students as $student) {
                if ($this->studentExceedsThreshold($student, $batchId)) {
                    $exceedingStudents->add($student);
                }
            }

            return $exceedingStudents;
        }, 'getStudentsExceedingThreshold');
    }

    /**
     * Check thresholds for a specific student
     */
    protected function checkStudentThresholds(Student $student): SupportCollection
    {
        $alerts = collect();

        // Check global threshold
        $globalAlert = $this->checkGlobalThreshold($student);
        if ($globalAlert) {
            $alerts->push($globalAlert);
        }

        // Check batch-specific thresholds
        foreach ($student->batches as $batch) {
            $batchAlert = $this->checkBatchThreshold($student, $batch->id);
            if ($batchAlert) {
                $alerts->push($batchAlert);
            }
        }

        return $alerts;
    }

    /**
     * Check global threshold for a student
     */
    protected function checkGlobalThreshold(Student $student): ?array
    {
        $threshold = $this->getThreshold(null);
        $absenceCount = $this->getStudentAbsenceCount($student);

        if ($absenceCount > $threshold) {
            return [
                'type' => 'global',
                'student_id' => $student->id,
                'student_name' => $student->name,
                'student_email' => $student->email,
                'batch_id' => null,
                'batch_name' => null,
                'absence_count' => $absenceCount,
                'threshold' => $threshold,
                'severity' => $this->calculateSeverity($absenceCount, $threshold),
                'message' => "Student has {$absenceCount} absences (threshold: {$threshold})",
                'created_at' => now(),
            ];
        }

        return null;
    }

    /**
     * Check batch-specific threshold for a student
     */
    protected function checkBatchThreshold(Student $student, int $batchId): ?array
    {
        $threshold = $this->getThreshold($batchId);
        $absenceCount = $this->getStudentAbsenceCount($student, $batchId);

        if ($absenceCount > $threshold) {
            $batch = $student->batches->find($batchId);
            
            return [
                'type' => 'batch',
                'student_id' => $student->id,
                'student_name' => $student->name,
                'student_email' => $student->email,
                'batch_id' => $batchId,
                'batch_name' => $batch ? $batch->name : "Batch #{$batchId}",
                'absence_count' => $absenceCount,
                'threshold' => $threshold,
                'severity' => $this->calculateSeverity($absenceCount, $threshold),
                'message' => "Student has {$absenceCount} absences in " . ($batch ? $batch->name : "batch") . " (threshold: {$threshold})",
                'created_at' => now(),
            ];
        }

        return null;
    }

    /**
     * Get alerts for all students in teacher's batches
     */
    protected function getTeacherBatchAlerts(User $teacher): SupportCollection
    {
        $alerts = collect();
        $batches = $teacher->teachingBatches()->with('students')->get();

        foreach ($batches as $batch) {
            foreach ($batch->students as $student) {
                $batchAlert = $this->checkBatchThreshold($student, $batch->id);
                if ($batchAlert) {
                    $alerts->push($batchAlert);
                }
            }
        }

        return $alerts;
    }

    /**
     * Get all system alerts for admin/owner
     */
    protected function getAllSystemAlerts(User $user): SupportCollection
    {
        $alerts = collect();
        
        // Get all active students
        $query = Student::active()->with(['batches', 'user']);
        
        // Apply branch filtering for non-owners
        if (!$user->isOwner()) {
            $query->where('branch_id', $user->branch_id);
        }
        
        $students = $query->get();

        foreach ($students as $student) {
            $studentAlerts = $this->checkStudentThresholds($student);
            if ($studentAlerts->isNotEmpty()) {
                $alerts = $alerts->merge($studentAlerts);
            }
        }

        return $alerts->sortByDesc('severity')->values();
    }

    /**
     * Check if a student exceeds threshold
     */
    protected function studentExceedsThreshold(Student $student, ?int $batchId = null): bool
    {
        $threshold = $this->getThreshold($batchId);
        $absenceCount = $this->getStudentAbsenceCount($student, $batchId);

        return $absenceCount > $threshold;
    }

    /**
     * Get student absence count
     */
    protected function getStudentAbsenceCount(Student $student, ?int $batchId = null): int
    {
        // Disable caching for testing
        return $student->getAbsenceCount($batchId);
    }

    /**
     * Calculate severity level based on how much threshold is exceeded
     */
    protected function calculateSeverity(int $absenceCount, int $threshold): string
    {
        $ratio = $absenceCount / $threshold;

        if ($ratio >= 2.0) {
            return 'critical';
        } elseif ($ratio >= 1.5) {
            return 'high';
        } elseif ($ratio >= 1.2) {
            return 'medium';
        } else {
            return 'low';
        }
    }

    /**
     * Clear threshold-related cache
     */
    protected function clearThresholdCache(?int $batchId = null): void
    {
        $keys = [
            "threshold_" . ($batchId ?? 'global'),
            "exceeding_students_" . ($batchId ?? 'all'),
        ];

        foreach ($keys as $key) {
            $this->clearCache($key);
        }

        // Clear dashboard alerts cache for all users
        // In a real implementation, you might want to be more selective
        $this->clearCache('dashboard_alerts_*');
    }

    /**
     * Get attendance statistics for dashboard
     */
    public function getAttendanceStats(?int $batchId = null): array
    {
        return $this->executeWithLogging(function () use ($batchId) {
            $query = Student::active();

            if ($batchId) {
                $query->whereHas('batches', function ($q) use ($batchId) {
                    $q->where('batches.id', $batchId);
                });
            }

            $totalStudents = $query->count();
            $studentsExceedingThreshold = $this->getStudentsExceedingThreshold($batchId)->count();

            return [
                'total_students' => $totalStudents,
                'students_exceeding_threshold' => $studentsExceedingThreshold,
                'percentage_at_risk' => $totalStudents > 0 ? round(($studentsExceedingThreshold / $totalStudents) * 100, 2) : 0,
                'threshold' => $this->getThreshold($batchId),
            ];
        }, 'getAttendanceStats');
    }

    /**
     * Get detailed attendance report for a student
     */
    public function getStudentAttendanceReport(int $studentId, ?int $batchId = null, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->executeWithLogging(function () use ($studentId, $batchId, $startDate, $endDate) {
            $student = Student::findOrFail($studentId);
            
            $query = $student->attendances();
            
            if ($batchId) {
                $query->where('batch_id', $batchId);
            }
            
            if ($startDate) {
                $query->where('date', '>=', $startDate);
            }
            
            if ($endDate) {
                $query->where('date', '<=', $endDate);
            }

            $attendances = $query->with('batch')->orderBy('date', 'desc')->get();
            
            $stats = [
                'total_sessions' => $attendances->count(),
                'present_sessions' => $attendances->where('status', 'present')->count(),
                'absent_sessions' => $attendances->where('status', 'absent')->count(),
                'late_sessions' => $attendances->where('status', 'late')->count(),
                'excused_sessions' => $attendances->where('status', 'excused')->count(),
            ];
            
            $stats['attendance_percentage'] = $stats['total_sessions'] > 0 
                ? round(($stats['present_sessions'] / $stats['total_sessions']) * 100, 2) 
                : 0;

            return [
                'student' => $student,
                'attendances' => $attendances,
                'stats' => $stats,
                'threshold' => $this->getThreshold($batchId),
                'exceeds_threshold' => $stats['absent_sessions'] > $this->getThreshold($batchId),
                'alerts' => $this->checkStudentThresholds($student),
            ];
        }, 'getStudentAttendanceReport');
    }

    /**
     * Bulk update thresholds for multiple batches
     */
    public function bulkUpdateThresholds(array $thresholds): bool
    {
        return $this->executeWithLogging(function () use ($thresholds) {
            $user = auth()->user();
            if (!$user || (!$user->isAdmin() && !$user->isOwner())) {
                throw new AuthorizationException('Insufficient permissions');
            }

            DB::transaction(function () use ($thresholds, $user) {
                foreach ($thresholds as $thresholdData) {
                    $this->validateRequiredFields($thresholdData, ['batch_id', 'threshold']);
                    
                    $this->thresholdRepository->createOrUpdateThreshold(
                        $thresholdData['batch_id'],
                        $thresholdData['threshold'],
                        $user->id,
                        $thresholdData['alert_enabled'] ?? true
                    );
                }
            });

            // Clear all threshold cache
            $this->clearAllCache();

            return true;
        }, 'bulkUpdateThresholds');
    }
}