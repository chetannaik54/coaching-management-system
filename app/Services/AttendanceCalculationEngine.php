<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dedicated service class for attendance percentage calculations and reporting
 * 
 * This engine focuses specifically on attendance calculations, summaries, and reporting
 * functionality as required by task 7.3 and requirement 5.4.
 */
class AttendanceCalculationEngine extends BaseService
{
    /**
     * Calculate attendance percentage for a student
     *
     * @param int $studentId
     * @param int|null $batchId Optional batch filter
     * @param Carbon|null $startDate Optional start date filter
     * @param Carbon|null $endDate Optional end date filter
     * @return float Attendance percentage (0-100)
     */
    public function calculateStudentAttendancePercentage(int $studentId, ?int $batchId = null, ?Carbon $startDate = null, ?Carbon $endDate = null): float
    {
        return $this->executeWithLogging(function () use ($studentId, $batchId, $startDate, $endDate) {
            $query = Attendance::where('student_id', $studentId);

            if ($batchId) {
                $query->where('batch_id', $batchId);
            }

            if ($startDate) {
                $query->where('date', '>=', $startDate);
            }

            if ($endDate) {
                $query->where('date', '<=', $endDate);
            }

            $totalSessions = $query->count();
            $presentSessions = $query->where('status', 'present')->count();

            return $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : 0.0;
        }, 'calculateStudentAttendancePercentage');
    }

    /**
     * Calculate daily attendance percentage for a batch
     *
     * @param int $batchId
     * @param Carbon $date
     * @return float Daily attendance percentage (0-100)
     */
    public function calculateDailyAttendancePercentage(int $batchId, Carbon $date): float
    {
        return $this->executeWithLogging(function () use ($batchId, $date) {
            $totalStudents = Attendance::where('batch_id', $batchId)
                ->whereDate('date', $date)
                ->count();

            $presentStudents = Attendance::where('batch_id', $batchId)
                ->whereDate('date', $date)
                ->where('status', 'present')
                ->count();

            return $totalStudents > 0 ? round(($presentStudents / $totalStudents) * 100, 2) : 0.0;
        }, 'calculateDailyAttendancePercentage');
    }

    /**
     * Calculate weekly attendance percentage for a batch
     *
     * @param int $batchId
     * @param Carbon $weekStart Start of the week
     * @return float Weekly attendance percentage (0-100)
     */
    public function calculateWeeklyAttendancePercentage(int $batchId, Carbon $weekStart): float
    {
        return $this->executeWithLogging(function () use ($batchId, $weekStart) {
            $weekEnd = $weekStart->copy()->endOfWeek();

            $totalSessions = Attendance::where('batch_id', $batchId)
                ->whereBetween('date', [$weekStart, $weekEnd])
                ->count();

            $presentSessions = Attendance::where('batch_id', $batchId)
                ->whereBetween('date', [$weekStart, $weekEnd])
                ->where('status', 'present')
                ->count();

            return $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : 0.0;
        }, 'calculateWeeklyAttendancePercentage');
    }

    /**
     * Calculate monthly attendance percentage for a batch
     *
     * @param int $batchId
     * @param Carbon $monthStart Start of the month
     * @return float Monthly attendance percentage (0-100)
     */
    public function calculateMonthlyAttendancePercentage(int $batchId, Carbon $monthStart): float
    {
        return $this->executeWithLogging(function () use ($batchId, $monthStart) {
            $monthEnd = $monthStart->copy()->endOfMonth();

            $totalSessions = Attendance::where('batch_id', $batchId)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->count();

            $presentSessions = Attendance::where('batch_id', $batchId)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->where('status', 'present')
                ->count();

            return $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : 0.0;
        }, 'calculateMonthlyAttendancePercentage');
    }

    /**
     * Build daily attendance summary for a batch
     *
     * @param int $batchId
     * @param Carbon $date
     * @return array Daily attendance summary with counts and percentage
     */
    public function buildDailyAttendanceSummary(int $batchId, Carbon $date): array
    {
        return $this->executeWithLogging(function () use ($batchId, $date) {
            $attendances = Attendance::where('batch_id', $batchId)
                ->whereDate('date', $date)
                ->with(['student', 'batch'])
                ->get();

            $summary = [
                'batch_id' => $batchId,
                'batch_name' => $attendances->first()?->batch?->name ?? "Batch #{$batchId}",
                'date' => $date->format('Y-m-d'),
                'day_name' => $date->format('l'),
                'total_students' => $attendances->count(),
                'present_count' => $attendances->where('status', 'present')->count(),
                'absent_count' => $attendances->where('status', 'absent')->count(),
                'late_count' => $attendances->where('status', 'late')->count(),
                'excused_count' => $attendances->where('status', 'excused')->count(),
            ];

            $summary['attendance_percentage'] = $summary['total_students'] > 0 
                ? round(($summary['present_count'] / $summary['total_students']) * 100, 2) 
                : 0.0;

            $summary['students'] = $attendances->map(function ($attendance) {
                return [
                    'student_id' => $attendance->student_id,
                    'student_name' => $attendance->student?->name ?? 'Unknown',
                    'status' => $attendance->status,
                    'marked_at' => $attendance->marked_at?->format('H:i'),
                    'notes' => $attendance->notes,
                ];
            })->toArray();

            return $summary;
        }, 'buildDailyAttendanceSummary');
    }

    /**
     * Build weekly attendance summary for a batch
     *
     * @param int $batchId
     * @param Carbon $weekStart Start of the week
     * @return array Weekly attendance summary with daily breakdowns
     */
    public function buildWeeklyAttendanceSummary(int $batchId, Carbon $weekStart): array
    {
        return $this->executeWithLogging(function () use ($batchId, $weekStart) {
            $weekEnd = $weekStart->copy()->endOfWeek();
            
            $attendances = Attendance::where('batch_id', $batchId)
                ->whereBetween('date', [$weekStart, $weekEnd])
                ->with(['student', 'batch'])
                ->orderBy('date')
                ->get();

            $batch = $attendances->first()?->batch;

            $summary = [
                'batch_id' => $batchId,
                'batch_name' => $batch?->name ?? "Batch #{$batchId}",
                'week_start' => $weekStart->format('Y-m-d'),
                'week_end' => $weekEnd->format('Y-m-d'),
                'total_sessions' => $attendances->count(),
                'present_count' => $attendances->where('status', 'present')->count(),
                'absent_count' => $attendances->where('status', 'absent')->count(),
                'late_count' => $attendances->where('status', 'late')->count(),
                'excused_count' => $attendances->where('status', 'excused')->count(),
            ];

            $summary['attendance_percentage'] = $summary['total_sessions'] > 0 
                ? round(($summary['present_count'] / $summary['total_sessions']) * 100, 2) 
                : 0.0;

            // Build daily breakdown
            $summary['daily_breakdown'] = [];
            $currentDate = $weekStart->copy();
            
            while ($currentDate->lte($weekEnd)) {
                $dayAttendances = $attendances->where('date', $currentDate->format('Y-m-d'));
                
                $summary['daily_breakdown'][] = [
                    'date' => $currentDate->format('Y-m-d'),
                    'day_name' => $currentDate->format('l'),
                    'total_students' => $dayAttendances->count(),
                    'present_count' => $dayAttendances->where('status', 'present')->count(),
                    'absent_count' => $dayAttendances->where('status', 'absent')->count(),
                    'late_count' => $dayAttendances->where('status', 'late')->count(),
                    'excused_count' => $dayAttendances->where('status', 'excused')->count(),
                    'attendance_percentage' => $dayAttendances->count() > 0 
                        ? round(($dayAttendances->where('status', 'present')->count() / $dayAttendances->count()) * 100, 2) 
                        : 0.0,
                ];

                $currentDate->addDay();
            }

            return $summary;
        }, 'buildWeeklyAttendanceSummary');
    }

    /**
     * Build comprehensive student attendance summary
     *
     * @param int $studentId
     * @param int|null $batchId Optional batch filter
     * @param Carbon|null $startDate Optional start date filter
     * @param Carbon|null $endDate Optional end date filter
     * @return array Comprehensive student attendance summary
     */
    public function buildStudentAttendanceSummary(int $studentId, ?int $batchId = null, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->executeWithLogging(function () use ($studentId, $batchId, $startDate, $endDate) {
            $query = Attendance::where('student_id', $studentId)
                ->with(['student', 'batch']);

            if ($batchId) {
                $query->where('batch_id', $batchId);
            }

            if ($startDate) {
                $query->where('date', '>=', $startDate);
            }

            if ($endDate) {
                $query->where('date', '<=', $endDate);
            }

            $attendances = $query->orderBy('date', 'desc')->get();
            $student = $attendances->first()?->student;

            $summary = [
                'student_id' => $studentId,
                'student_name' => $student?->name ?? 'Unknown Student',
                'batch_id' => $batchId,
                'batch_name' => $batchId ? ($attendances->first()?->batch?->name ?? "Batch #{$batchId}") : 'All Batches',
                'period_start' => $startDate?->format('Y-m-d'),
                'period_end' => $endDate?->format('Y-m-d'),
                'total_sessions' => $attendances->count(),
                'present_sessions' => $attendances->where('status', 'present')->count(),
                'absent_sessions' => $attendances->where('status', 'absent')->count(),
                'late_sessions' => $attendances->where('status', 'late')->count(),
                'excused_sessions' => $attendances->where('status', 'excused')->count(),
            ];

            $summary['attendance_percentage'] = $summary['total_sessions'] > 0 
                ? round(($summary['present_sessions'] / $summary['total_sessions']) * 100, 2) 
                : 0.0;

            // Calculate attendance status
            $summary['attendance_status'] = $this->determineAttendanceStatus($summary['attendance_percentage']);

            // Recent attendance records
            $summary['recent_attendance'] = $attendances->take(10)->map(function ($attendance) {
                return [
                    'date' => $attendance->date->format('Y-m-d'),
                    'day_name' => $attendance->date->format('l'),
                    'batch_name' => $attendance->batch?->name ?? 'Unknown',
                    'status' => $attendance->status,
                    'marked_at' => $attendance->marked_at?->format('H:i'),
                    'notes' => $attendance->notes,
                ];
            })->toArray();

            return $summary;
        }, 'buildStudentAttendanceSummary');
    }

    /**
     * Generate attendance report for multiple batches
     *
     * @param array $batchIds Array of batch IDs
     * @param Carbon|null $startDate Optional start date filter
     * @param Carbon|null $endDate Optional end date filter
     * @return array Comprehensive attendance report
     */
    public function generateAttendanceReport(array $batchIds, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        return $this->executeWithLogging(function () use ($batchIds, $startDate, $endDate) {
            $query = Attendance::whereIn('batch_id', $batchIds)
                ->with(['student', 'batch']);

            if ($startDate) {
                $query->where('date', '>=', $startDate);
            }

            if ($endDate) {
                $query->where('date', '<=', $endDate);
            }

            $attendances = $query->orderBy('date', 'desc')->get();

            $report = [
                'report_generated_at' => now()->format('Y-m-d H:i:s'),
                'period_start' => $startDate?->format('Y-m-d'),
                'period_end' => $endDate?->format('Y-m-d'),
                'total_batches' => count($batchIds),
                'total_sessions' => $attendances->count(),
                'overall_stats' => [
                    'total_sessions' => $attendances->count(),
                    'present_count' => $attendances->where('status', 'present')->count(),
                    'absent_count' => $attendances->where('status', 'absent')->count(),
                    'late_count' => $attendances->where('status', 'late')->count(),
                    'excused_count' => $attendances->where('status', 'excused')->count(),
                ],
                'batch_summaries' => [],
                'low_attendance_students' => [],
            ];

            $report['overall_stats']['attendance_percentage'] = $report['overall_stats']['total_sessions'] > 0 
                ? round(($report['overall_stats']['present_count'] / $report['overall_stats']['total_sessions']) * 100, 2) 
                : 0.0;

            // Generate batch-wise summaries
            foreach ($batchIds as $batchId) {
                $batchAttendances = $attendances->where('batch_id', $batchId);
                $batch = $batchAttendances->first()?->batch;

                $batchSummary = [
                    'batch_id' => $batchId,
                    'batch_name' => $batch?->name ?? "Batch #{$batchId}",
                    'total_sessions' => $batchAttendances->count(),
                    'present_count' => $batchAttendances->where('status', 'present')->count(),
                    'absent_count' => $batchAttendances->where('status', 'absent')->count(),
                    'late_count' => $batchAttendances->where('status', 'late')->count(),
                    'excused_count' => $batchAttendances->where('status', 'excused')->count(),
                ];

                $batchSummary['attendance_percentage'] = $batchSummary['total_sessions'] > 0 
                    ? round(($batchSummary['present_count'] / $batchSummary['total_sessions']) * 100, 2) 
                    : 0.0;

                $report['batch_summaries'][] = $batchSummary;
            }

            // Identify low attendance students (below 75%)
            $studentAttendanceMap = [];
            foreach ($attendances as $attendance) {
                $studentId = $attendance->student_id;
                if (!isset($studentAttendanceMap[$studentId])) {
                    $studentAttendanceMap[$studentId] = [
                        'student_name' => $attendance->student?->name ?? 'Unknown',
                        'total' => 0,
                        'present' => 0,
                    ];
                }
                $studentAttendanceMap[$studentId]['total']++;
                if ($attendance->status === 'present') {
                    $studentAttendanceMap[$studentId]['present']++;
                }
            }

            foreach ($studentAttendanceMap as $studentId => $data) {
                $percentage = $data['total'] > 0 ? round(($data['present'] / $data['total']) * 100, 2) : 0.0;
                if ($percentage < 75.0) {
                    $report['low_attendance_students'][] = [
                        'student_id' => $studentId,
                        'student_name' => $data['student_name'],
                        'total_sessions' => $data['total'],
                        'present_sessions' => $data['present'],
                        'attendance_percentage' => $percentage,
                    ];
                }
            }

            // Sort low attendance students by percentage (lowest first)
            usort($report['low_attendance_students'], function ($a, $b) {
                return $a['attendance_percentage'] <=> $b['attendance_percentage'];
            });

            return $report;
        }, 'generateAttendanceReport');
    }

    /**
     * Calculate attendance trends over time for analysis
     *
     * @param int $batchId
     * @param int $days Number of days to analyze
     * @return array Attendance trends data
     */
    public function calculateAttendanceTrends(int $batchId, int $days = 30): array
    {
        return $this->executeWithLogging(function () use ($batchId, $days) {
            $endDate = Carbon::today();
            $startDate = $endDate->copy()->subDays($days - 1);

            $attendances = Attendance::where('batch_id', $batchId)
                ->whereBetween('date', [$startDate, $endDate])
                ->with('batch')
                ->orderBy('date')
                ->get();

            $batch = $attendances->first()?->batch;

            $trends = [
                'batch_id' => $batchId,
                'batch_name' => $batch?->name ?? "Batch #{$batchId}",
                'analysis_period' => $days,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'daily_trends' => [],
                'weekly_averages' => [],
                'overall_trend' => 'stable', // Will be calculated
            ];

            // Build daily trends
            $currentDate = $startDate->copy();
            $dailyPercentages = [];

            while ($currentDate->lte($endDate)) {
                $dayAttendances = $attendances->where('date', $currentDate->format('Y-m-d'));
                
                $dailyData = [
                    'date' => $currentDate->format('Y-m-d'),
                    'day_name' => $currentDate->format('l'),
                    'total_students' => $dayAttendances->count(),
                    'present_count' => $dayAttendances->where('status', 'present')->count(),
                    'attendance_percentage' => $dayAttendances->count() > 0 
                        ? round(($dayAttendances->where('status', 'present')->count() / $dayAttendances->count()) * 100, 2) 
                        : null,
                ];

                $trends['daily_trends'][] = $dailyData;
                
                if ($dailyData['attendance_percentage'] !== null) {
                    $dailyPercentages[] = $dailyData['attendance_percentage'];
                }

                $currentDate->addDay();
            }

            // Calculate weekly averages
            $weeklyData = [];
            $currentWeekStart = $startDate->copy()->startOfWeek();
            
            while ($currentWeekStart->lte($endDate)) {
                $weekEnd = $currentWeekStart->copy()->endOfWeek();
                if ($weekEnd->gt($endDate)) {
                    $weekEnd = $endDate->copy();
                }

                $weekAttendances = $attendances->filter(function ($attendance) use ($currentWeekStart, $weekEnd) {
                    $attendanceDate = Carbon::parse($attendance->date);
                    return $attendanceDate->gte($currentWeekStart) && $attendanceDate->lte($weekEnd);
                });

                $weeklyPercentage = $weekAttendances->count() > 0 
                    ? round(($weekAttendances->where('status', 'present')->count() / $weekAttendances->count()) * 100, 2) 
                    : 0.0;

                $weeklyData[] = [
                    'week_start' => $currentWeekStart->format('Y-m-d'),
                    'week_end' => $weekEnd->format('Y-m-d'),
                    'total_sessions' => $weekAttendances->count(),
                    'present_count' => $weekAttendances->where('status', 'present')->count(),
                    'attendance_percentage' => $weeklyPercentage,
                ];

                $currentWeekStart->addWeek();
            }

            $trends['weekly_averages'] = $weeklyData;

            // Determine overall trend
            if (count($dailyPercentages) >= 2) {
                $firstHalf = array_slice($dailyPercentages, 0, intval(count($dailyPercentages) / 2));
                $secondHalf = array_slice($dailyPercentages, intval(count($dailyPercentages) / 2));
                
                $firstAvg = array_sum($firstHalf) / count($firstHalf);
                $secondAvg = array_sum($secondHalf) / count($secondHalf);
                
                $difference = $secondAvg - $firstAvg;
                
                if ($difference > 5) {
                    $trends['overall_trend'] = 'improving';
                } elseif ($difference < -5) {
                    $trends['overall_trend'] = 'declining';
                } else {
                    $trends['overall_trend'] = 'stable';
                }
            }

            return $trends;
        }, 'calculateAttendanceTrends');
    }

    /**
     * Determine attendance status based on percentage
     *
     * @param float $percentage
     * @return string Status: excellent, good, average, poor, critical
     */
    private function determineAttendanceStatus(float $percentage): string
    {
        if ($percentage >= 95) {
            return 'excellent';
        } elseif ($percentage >= 85) {
            return 'good';
        } elseif ($percentage >= 75) {
            return 'average';
        } elseif ($percentage >= 60) {
            return 'poor';
        } else {
            return 'critical';
        }
    }
}