<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService extends BaseService
{
    protected AttendanceCalculationEngine $calculationEngine;

    public function __construct(AttendanceCalculationEngine $calculationEngine)
    {
        $this->calculationEngine = $calculationEngine;
    }

    /**
     * Calculate attendance percentage for a student
     * Delegates to the dedicated calculation engine
     *
     * @param int $studentId
     * @param int|null $batchId
     * @param Carbon|null $startDate
     * @param Carbon|null $endDate
     * @return float
     */
    public function calculateAttendancePercentage(int $studentId, ?int $batchId = null, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        return $this->calculationEngine->calculateStudentAttendancePercentage($studentId, $batchId, $startDate, $endDate);
    }

    /**
     * Calculate daily attendance percentage for a batch
     * Delegates to the dedicated calculation engine
     *
     * @param int $batchId
     * @param Carbon $date
     * @return float
     */
    public function calculateDailyAttendancePercentage(int $batchId, Carbon $date): float
    {
        return $this->calculationEngine->calculateDailyAttendancePercentage($batchId, $date);
    }

    /**
     * Calculate weekly attendance percentage for a batch
     * Delegates to the dedicated calculation engine
     *
     * @param int $batchId
     * @param Carbon $weekStart
     * @return float
     */
    public function calculateWeeklyAttendancePercentage(int $batchId, Carbon $weekStart): float
    {
        return $this->calculationEngine->calculateWeeklyAttendancePercentage($batchId, $weekStart);
    }

    /**
     * Get attendance summary for a student
     * Delegates to the dedicated calculation engine
     *
     * @param int $studentId
     * @param int|null $batchId
     * @param Carbon|null $startDate
     * @param Carbon|null $endDate
     * @return array
     */
    public function getStudentAttendanceSummary(int $studentId, ?int $batchId = null, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->calculationEngine->buildStudentAttendanceSummary($studentId, $batchId, $startDate, $endDate);
    }

    /**
     * Get batch attendance summary for a specific date
     * Delegates to the dedicated calculation engine
     *
     * @param int $batchId
     * @param Carbon $date
     * @return array
     */
    public function getBatchAttendanceSummary(int $batchId, Carbon $date): array
    {
        return $this->calculationEngine->buildDailyAttendanceSummary($batchId, $date);
    }

    /**
     * Get attendance summary for multiple batches
     * Uses the calculation engine for generating comprehensive reports
     *
     * @param array $batchIds
     * @param Carbon|null $startDate
     * @param Carbon|null $endDate
     * @return array
     */
    public function getMultipleBatchAttendanceSummary(array $batchIds, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->executeWithLogging(function () use ($batchIds, $startDate, $endDate) {
            $report = $this->calculationEngine->generateAttendanceReport($batchIds, $startDate, $endDate);
            
            // Transform the report format to match the expected legacy format
            $summary = [];
            foreach ($report['batch_summaries'] as $batchSummary) {
                $summary[$batchSummary['batch_id']] = [
                    'batch_name' => $batchSummary['batch_name'],
                    'total_sessions' => $batchSummary['total_sessions'],
                    'present_count' => $batchSummary['present_count'],
                    'absent_count' => $batchSummary['absent_count'],
                    'late_count' => $batchSummary['late_count'],
                    'excused_count' => $batchSummary['excused_count'],
                    'attendance_percentage' => $batchSummary['attendance_percentage'],
                ];
            }
            
            return $summary;
        }, 'getMultipleBatchAttendanceSummary');
    }

    /**
     * Get attendance trends for a student over time
     * Uses the calculation engine for trend analysis
     *
     * @param int $studentId
     * @param int|null $batchId
     * @param int $days
     * @return array
     */
    public function getStudentAttendanceTrends(int $studentId, ?int $batchId = null, int $days = 30): array
    {
        return $this->executeWithLogging(function () use ($studentId, $batchId, $days) {
            $endDate = Carbon::today();
            $startDate = $endDate->copy()->subDays($days);

            $query = Attendance::where('student_id', $studentId)
                ->whereBetween('date', [$startDate, $endDate])
                ->orderBy('date');

            if ($batchId) {
                $query->where('batch_id', $batchId);
            }

            $attendances = $query->get();

            $trends = [];
            $currentDate = $startDate->copy();

            while ($currentDate->lte($endDate)) {
                $dayAttendances = $attendances->where('date', $currentDate->format('Y-m-d'));
                
                $trends[] = [
                    'date' => $currentDate->format('Y-m-d'),
                    'day_name' => $currentDate->format('l'),
                    'total_sessions' => $dayAttendances->count(),
                    'present_sessions' => $dayAttendances->where('status', 'present')->count(),
                    'absent_sessions' => $dayAttendances->where('status', 'absent')->count(),
                    'attendance_percentage' => $dayAttendances->count() > 0 
                        ? round(($dayAttendances->where('status', 'present')->count() / $dayAttendances->count()) * 100, 2) 
                        : null,
                ];

                $currentDate->addDay();
            }

            return $trends;
        }, 'getStudentAttendanceTrends');
    }

    /**
     * Mark attendance with default status as present
     *
     * @param int $studentId
     * @param int $batchId
     * @param Carbon $date
     * @param string $status
     * @param int $markedBy
     * @param string|null $notes
     * @return Attendance
     */
    public function markAttendance(int $studentId, int $batchId, Carbon $date, string $status = 'present', int $markedBy, ?string $notes = null): Attendance
    {
        return $this->executeWithLogging(function () use ($studentId, $batchId, $date, $status, $markedBy, $notes) {
            // Delete existing attendance for the same student, batch, and date
            Attendance::where('student_id', $studentId)
                ->where('batch_id', $batchId)
                ->whereDate('date', $date)
                ->delete();

            // Create new attendance record with default status as present
            return Attendance::create([
                'student_id' => $studentId,
                'batch_id' => $batchId,
                'date' => $date,
                'status' => $status,
                'marked_at' => now(),
                'marked_by' => $markedBy,
                'notes' => $notes,
            ]);
        }, 'markAttendance');
    }

    /**
     * Bulk mark attendance for multiple students
     *
     * @param array $attendanceData
     * @param int $markedBy
     * @return bool
     */
    public function bulkMarkAttendance(array $attendanceData, int $markedBy): bool
    {
        return $this->executeWithLogging(function () use ($attendanceData, $markedBy) {
            DB::transaction(function () use ($attendanceData, $markedBy) {
                foreach ($attendanceData as $data) {
                    $this->validateRequiredFields($data, ['student_id', 'batch_id', 'date']);
                    
                    $this->markAttendance(
                        $data['student_id'],
                        $data['batch_id'],
                        Carbon::parse($data['date']),
                        $data['status'] ?? 'present', // Default to present
                        $markedBy,
                        $data['notes'] ?? null
                    );
                }
            });

            return true;
        }, 'bulkMarkAttendance');
    }

    /**
     * Get attendance statistics for dashboard
     *
     * @param User $user
     * @return array
     */
    public function getAttendanceStatsForDashboard(User $user): array
    {
        return $this->executeWithLogging(function () use ($user) {
            $today = Carbon::today();
            $thisWeek = Carbon::now()->startOfWeek();
            $thisMonth = Carbon::now()->startOfMonth();

            $stats = [
                'today' => [],
                'this_week' => [],
                'this_month' => [],
            ];

            if ($user->isTeacher()) {
                // Get stats for teacher's batches
                $batchIds = $user->teachingBatches()->pluck('id')->toArray();
                
                $stats['today'] = $this->getAttendanceStatsForBatches($batchIds, $today, $today);
                $stats['this_week'] = $this->getAttendanceStatsForBatches($batchIds, $thisWeek, $today);
                $stats['this_month'] = $this->getAttendanceStatsForBatches($batchIds, $thisMonth, $today);
                
            } elseif ($user->isAdmin() || $user->isOwner()) {
                // Get stats for all batches (filtered by branch for admin)
                $query = Batch::query();
                
                if ($user->isAdmin()) {
                    $query->where('branch_id', $user->branch_id);
                }
                
                $batchIds = $query->pluck('id')->toArray();
                
                $stats['today'] = $this->getAttendanceStatsForBatches($batchIds, $today, $today);
                $stats['this_week'] = $this->getAttendanceStatsForBatches($batchIds, $thisWeek, $today);
                $stats['this_month'] = $this->getAttendanceStatsForBatches($batchIds, $thisMonth, $today);
            }

            return $stats;
        }, 'getAttendanceStatsForDashboard');
    }

    /**
     * Get attendance statistics for specific batches and date range
     *
     * @param array $batchIds
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return array
     */
    private function getAttendanceStatsForBatches(array $batchIds, Carbon $startDate, Carbon $endDate): array
    {
        $attendances = Attendance::whereIn('batch_id', $batchIds)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        return [
            'total_sessions' => $attendances->count(),
            'present_count' => $attendances->where('status', 'present')->count(),
            'absent_count' => $attendances->where('status', 'absent')->count(),
            'late_count' => $attendances->where('status', 'late')->count(),
            'excused_count' => $attendances->where('status', 'excused')->count(),
            'attendance_percentage' => $attendances->count() > 0 
                ? round(($attendances->where('status', 'present')->count() / $attendances->count()) * 100, 2) 
                : 0,
        ];
    }

    /**
     * Get low attendance students
     *
     * @param float $threshold
     * @param int|null $batchId
     * @param Carbon|null $startDate
     * @param Carbon|null $endDate
     * @return Collection
     */
    public function getLowAttendanceStudents(float $threshold = 75.0, ?int $batchId = null, ?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        return $this->executeWithLogging(function () use ($threshold, $batchId, $startDate, $endDate) {
            $query = Student::active()->with(['batches']);

            if ($batchId) {
                $query->whereHas('batches', function ($q) use ($batchId) {
                    $q->where('batches.id', $batchId);
                });
            }

            $students = $query->get();
            $lowAttendanceStudents = new Collection();

            foreach ($students as $student) {
                $attendancePercentage = $this->calculationEngine->calculateStudentAttendancePercentage(
                    $student->id, 
                    $batchId, 
                    $startDate, 
                    $endDate
                );

                if ($attendancePercentage < $threshold) {
                    $student->attendance_percentage = $attendancePercentage;
                    $lowAttendanceStudents->add($student);
                }
            }

            return $lowAttendanceStudents->sortBy('attendance_percentage');
        }, 'getLowAttendanceStudents');
    }

    /**
     * Generate comprehensive attendance report
     * Uses the dedicated calculation engine
     *
     * @param array $batchIds
     * @param Carbon|null $startDate
     * @param Carbon|null $endDate
     * @return array
     */
    public function generateAttendanceReport(array $batchIds, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->calculationEngine->generateAttendanceReport($batchIds, $startDate, $endDate);
    }

    /**
     * Calculate attendance trends for a batch
     * Uses the dedicated calculation engine
     *
     * @param int $batchId
     * @param int $days
     * @return array
     */
    public function calculateBatchAttendanceTrends(int $batchId, int $days = 30): array
    {
        return $this->calculationEngine->calculateAttendanceTrends($batchId, $days);
    }
}