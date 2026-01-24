<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\FeeRecord;
use App\Models\Fee;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ReportService
{
    /**
     * Generate attendance report
     */
    public function generateAttendanceReport($startDate = null, $endDate = null, $batchId = null, $studentId = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();
        
        $query = Attendance::with(['student', 'batch'])
            ->whereBetween('date', [$startDate, $endDate]);
            
        // Apply branch scoping
        $user = Auth::user();
        if (!$user->hasRole('owner')) {
            $query->whereHas('batch', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }
        
        if ($batchId) {
            $query->where('batch_id', $batchId);
        }
        
        if ($studentId) {
            $query->where('student_id', $studentId);
        }
        
        $attendances = $query->get();
        
        return [
            'summary' => $this->calculateAttendanceSummary($attendances),
            'by_batch' => $this->groupAttendanceByBatch($attendances),
            'by_student' => $this->groupAttendanceByStudent($attendances),
            'daily_breakdown' => $this->getDailyAttendanceBreakdown($attendances, $startDate, $endDate),
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'batch_id' => $batchId,
                'student_id' => $studentId,
            ],
        ];
    }

    /**
     * Generate fee collection report
     */
    public function generateFeeCollectionReport($startDate = null, $endDate = null, $branchId = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();
        
        $query = FeeRecord::with(['student', 'fee'])
            ->whereBetween('payment_date', [$startDate, $endDate]);
            
        // Apply branch scoping
        $user = Auth::user();
        if (!$user->hasRole('owner')) {
            $query->whereHas('student', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        } elseif ($branchId) {
            $query->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        
        $feeRecords = $query->get();
        
        // Get pending fees
        $pendingFeesQuery = Fee::with(['student'])
            ->where('status', 'pending');
            
        if (!$user->hasRole('owner')) {
            $pendingFeesQuery->whereHas('student', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        } elseif ($branchId) {
            $pendingFeesQuery->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        
        $pendingFees = $pendingFeesQuery->get();
        
        // Get overdue fees
        $overdueFees = Fee::with(['student'])
            ->where('status', 'overdue');
            
        if (!$user->hasRole('owner')) {
            $overdueFees->whereHas('student', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        } elseif ($branchId) {
            $overdueFees->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        
        $overdueFees = $overdueFees->get();
        
        return [
            'summary' => $this->calculateFeeCollectionSummary($feeRecords, $pendingFees, $overdueFees),
            'collections' => $this->groupFeeCollectionsByPeriod($feeRecords, $startDate, $endDate),
            'by_student' => $this->groupFeeCollectionsByStudent($feeRecords),
            'pending_fees' => $this->formatPendingFees($pendingFees),
            'overdue_fees' => $this->formatOverdueFees($overdueFees),
            'daily_collections' => $this->getDailyFeeCollections($feeRecords, $startDate, $endDate),
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'branch_id' => $branchId,
            ],
        ];
    }

    /**
     * Generate student performance report
     */
    public function generateStudentPerformanceReport($startDate = null, $endDate = null, $batchId = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();
        
        $query = Student::with(['batches', 'attendances', 'assignmentSubmissions'])
            ->where('status', 'active');
            
        // Apply branch scoping
        $user = Auth::user();
        if (!$user->hasRole('owner')) {
            $query->where('branch_id', $user->branch_id);
        }
        
        if ($batchId) {
            $query->whereHas('batches', function ($q) use ($batchId) {
                $q->where('batches.id', $batchId);
            });
        }
        
        $students = $query->get();
        
        $performanceData = $students->map(function ($student) use ($startDate, $endDate, $batchId) {
            return [
                'student' => $student,
                'attendance_percentage' => $student->getAttendancePercentage($batchId, $startDate, $endDate),
                'assignment_submissions' => $this->getStudentAssignmentStats($student, $startDate, $endDate, $batchId),
                'grade_average' => $this->getStudentGradeAverage($student, $startDate, $endDate, $batchId),
                'doubts_count' => $this->getStudentDoubtsCount($student, $startDate, $endDate, $batchId),
            ];
        });
        
        return [
            'students' => $performanceData,
            'summary' => $this->calculatePerformanceSummary($performanceData),
            'top_performers' => $this->getTopPerformers($performanceData),
            'low_performers' => $this->getLowPerformers($performanceData),
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'batch_id' => $batchId,
            ],
        ];
    }

    /**
     * Generate teacher performance report
     */
    public function generateTeacherPerformanceReport($startDate = null, $endDate = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();
        
        $query = User::with(['teachingBatches.attendances', 'teachingBatches.students'])
            ->role('teacher');
            
        // Apply branch scoping
        $user = Auth::user();
        if (!$user->hasRole('owner')) {
            $query->where('branch_id', $user->branch_id);
        }
        
        $teachers = $query->get();
        
        $performanceData = $teachers->map(function ($teacher) use ($startDate, $endDate) {
            return [
                'teacher' => $teacher,
                'batches_count' => $teacher->teachingBatches->count(),
                'students_count' => $teacher->teachingBatches->sum(function ($batch) {
                    return $batch->getCurrentEnrollmentCount();
                }),
                'average_attendance' => $this->getTeacherAverageAttendance($teacher, $startDate, $endDate),
                'assignments_created' => $this->getTeacherAssignmentsCount($teacher, $startDate, $endDate),
                'doubts_resolved' => $this->getTeacherDoubtsResolved($teacher, $startDate, $endDate),
            ];
        });
        
        return [
            'teachers' => $performanceData,
            'summary' => $this->calculateTeacherPerformanceSummary($performanceData),
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
        ];
    }

    /**
     * Generate lead conversion report
     */
    public function generateLeadConversionReport($startDate = null, $endDate = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();
        
        $query = Lead::with(['branch', 'assignedTo'])
            ->whereBetween('created_at', [$startDate, $endDate]);
            
        // Apply branch scoping
        $user = Auth::user();
        if (!$user->hasRole('owner')) {
            $query->where('branch_id', $user->branch_id);
        }
        
        $leads = $query->get();
        
        return [
            'summary' => $this->calculateLeadConversionSummary($leads),
            'by_status' => $this->groupLeadsByStatus($leads),
            'by_source' => $this->groupLeadsBySource($leads),
            'by_assigned_to' => $this->groupLeadsByAssignedTo($leads),
            'conversion_funnel' => $this->getLeadConversionFunnel($leads),
            'daily_leads' => $this->getDailyLeadStats($leads, $startDate, $endDate),
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
        ];
    }

    // Private helper methods for attendance report
    private function calculateAttendanceSummary(Collection $attendances): array
    {
        $total = $attendances->count();
        $present = $attendances->where('status', 'present')->count();
        $absent = $attendances->where('status', 'absent')->count();
        $late = $attendances->where('status', 'late')->count();
        $excused = $attendances->where('status', 'excused')->count();
        
        return [
            'total_sessions' => $total,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'excused' => $excused,
            'attendance_percentage' => $total > 0 ? round(($present / $total) * 100, 2) : 0,
        ];
    }

    private function groupAttendanceByBatch(Collection $attendances): array
    {
        return $attendances->groupBy('batch_id')->map(function ($batchAttendances) {
            $batch = $batchAttendances->first()->batch;
            return [
                'batch' => $batch,
                'summary' => $this->calculateAttendanceSummary($batchAttendances),
            ];
        })->values()->toArray();
    }

    private function groupAttendanceByStudent(Collection $attendances): array
    {
        return $attendances->groupBy('student_id')->map(function ($studentAttendances) {
            $student = $studentAttendances->first()->student;
            return [
                'student' => $student,
                'summary' => $this->calculateAttendanceSummary($studentAttendances),
            ];
        })->values()->toArray();
    }

    private function getDailyAttendanceBreakdown(Collection $attendances, Carbon $startDate, Carbon $endDate): array
    {
        $dailyData = [];
        $current = $startDate->copy();
        
        while ($current->lte($endDate)) {
            $dayAttendances = $attendances->where('date', $current->format('Y-m-d'));
            $dailyData[] = [
                'date' => $current->format('Y-m-d'),
                'summary' => $this->calculateAttendanceSummary($dayAttendances),
            ];
            $current->addDay();
        }
        
        return $dailyData;
    }

    // Private helper methods for fee collection report
    private function calculateFeeCollectionSummary(Collection $feeRecords, Collection $pendingFees, Collection $overdueFees): array
    {
        return [
            'total_collected' => $feeRecords->sum('amount_paid'),
            'total_pending' => $pendingFees->sum('amount'),
            'total_overdue' => $overdueFees->sum('amount'),
            'collection_count' => $feeRecords->count(),
            'pending_count' => $pendingFees->count(),
            'overdue_count' => $overdueFees->count(),
        ];
    }

    private function groupFeeCollectionsByPeriod(Collection $feeRecords, Carbon $startDate, Carbon $endDate): array
    {
        return $feeRecords->groupBy(function ($record) {
            return Carbon::parse($record->payment_date)->format('Y-m');
        })->map(function ($monthRecords, $month) {
            return [
                'month' => $month,
                'total_amount' => $monthRecords->sum('amount_paid'),
                'count' => $monthRecords->count(),
            ];
        })->values()->toArray();
    }

    private function groupFeeCollectionsByStudent(Collection $feeRecords): array
    {
        return $feeRecords->groupBy('student_id')->map(function ($studentRecords) {
            $student = $studentRecords->first()->student;
            return [
                'student' => $student,
                'total_paid' => $studentRecords->sum('amount_paid'),
                'payment_count' => $studentRecords->count(),
            ];
        })->values()->toArray();
    }

    private function formatPendingFees(Collection $pendingFees): array
    {
        return $pendingFees->map(function ($fee) {
            return [
                'student' => $fee->student,
                'amount' => $fee->amount,
                'due_date' => $fee->due_date,
                'days_pending' => now()->diffInDays($fee->due_date, false),
            ];
        })->toArray();
    }

    private function formatOverdueFees(Collection $overdueFees): array
    {
        return $overdueFees->map(function ($fee) {
            return [
                'student' => $fee->student,
                'amount' => $fee->amount,
                'due_date' => $fee->due_date,
                'days_overdue' => $fee->due_date->diffInDays(now()),
            ];
        })->toArray();
    }

    private function getDailyFeeCollections(Collection $feeRecords, Carbon $startDate, Carbon $endDate): array
    {
        $dailyData = [];
        $current = $startDate->copy();
        
        while ($current->lte($endDate)) {
            $dayRecords = $feeRecords->where('payment_date', $current->format('Y-m-d'));
            $dailyData[] = [
                'date' => $current->format('Y-m-d'),
                'amount' => $dayRecords->sum('amount_paid'),
                'count' => $dayRecords->count(),
            ];
            $current->addDay();
        }
        
        return $dailyData;
    }

    // Private helper methods for student performance report
    private function getStudentAssignmentStats($student, $startDate, $endDate, $batchId): array
    {
        $query = $student->assignmentSubmissions()
            ->whereBetween('submitted_at', [$startDate, $endDate]);
            
        if ($batchId) {
            $query->whereHas('assignment', function ($q) use ($batchId) {
                $q->where('batch_id', $batchId);
            });
        }
        
        $submissions = $query->get();
        
        return [
            'submitted' => $submissions->count(),
            'graded' => $submissions->whereNotNull('grade')->count(),
            'on_time' => $submissions->where('submitted_at', '<=', function ($submission) {
                return $submission->assignment->due_date;
            })->count(),
        ];
    }

    private function getStudentGradeAverage($student, $startDate, $endDate, $batchId): float
    {
        $query = $student->assignmentSubmissions()
            ->whereNotNull('grade')
            ->whereBetween('submitted_at', [$startDate, $endDate]);
            
        if ($batchId) {
            $query->whereHas('assignment', function ($q) use ($batchId) {
                $q->where('batch_id', $batchId);
            });
        }
        
        $submissions = $query->get();
        
        if ($submissions->isEmpty()) {
            return 0;
        }
        
        return round($submissions->avg('grade'), 2);
    }

    private function getStudentDoubtsCount($student, $startDate, $endDate, $batchId): int
    {
        $query = $student->doubts()
            ->whereBetween('created_at', [$startDate, $endDate]);
            
        if ($batchId) {
            $query->where('batch_id', $batchId);
        }
        
        return $query->count();
    }

    private function calculatePerformanceSummary(Collection $performanceData): array
    {
        if ($performanceData->isEmpty()) {
            return [
                'average_attendance' => 0,
                'average_grade' => 0,
                'total_assignments' => 0,
                'total_doubts' => 0,
            ];
        }
        
        return [
            'average_attendance' => round($performanceData->avg('attendance_percentage'), 2),
            'average_grade' => round($performanceData->avg('grade_average'), 2),
            'total_assignments' => $performanceData->sum('assignment_submissions.submitted'),
            'total_doubts' => $performanceData->sum('doubts_count'),
        ];
    }

    private function getTopPerformers(Collection $performanceData): array
    {
        return $performanceData
            ->sortByDesc(function ($data) {
                return ($data['attendance_percentage'] * 0.4) + ($data['grade_average'] * 0.6);
            })
            ->take(10)
            ->values()
            ->toArray();
    }

    private function getLowPerformers(Collection $performanceData): array
    {
        return $performanceData
            ->filter(function ($data) {
                return $data['attendance_percentage'] < 75 || $data['grade_average'] < 60;
            })
            ->sortBy(function ($data) {
                return ($data['attendance_percentage'] * 0.4) + ($data['grade_average'] * 0.6);
            })
            ->take(10)
            ->values()
            ->toArray();
    }

    // Private helper methods for teacher performance report
    private function getTeacherAverageAttendance($teacher, $startDate, $endDate): float
    {
        $batchIds = $teacher->teachingBatches->pluck('id');
        
        if ($batchIds->isEmpty()) {
            return 0;
        }
        
        $attendances = Attendance::whereIn('batch_id', $batchIds)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();
            
        if ($attendances->isEmpty()) {
            return 0;
        }
        
        $presentCount = $attendances->where('status', 'present')->count();
        
        return round(($presentCount / $attendances->count()) * 100, 2);
    }

    private function getTeacherAssignmentsCount($teacher, $startDate, $endDate): int
    {
        $batchIds = $teacher->teachingBatches->pluck('id');
        
        return \App\Models\Assignment::whereIn('batch_id', $batchIds)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();
    }

    private function getTeacherDoubtsResolved($teacher, $startDate, $endDate): int
    {
        $batchIds = $teacher->teachingBatches->pluck('id');
        
        return \App\Models\Doubt::whereIn('batch_id', $batchIds)
            ->where('status', 'answered')
            ->whereBetween('updated_at', [$startDate, $endDate])
            ->count();
    }

    private function calculateTeacherPerformanceSummary(Collection $performanceData): array
    {
        if ($performanceData->isEmpty()) {
            return [
                'total_teachers' => 0,
                'average_attendance' => 0,
                'total_assignments' => 0,
                'total_doubts_resolved' => 0,
            ];
        }
        
        return [
            'total_teachers' => $performanceData->count(),
            'average_attendance' => round($performanceData->avg('average_attendance'), 2),
            'total_assignments' => $performanceData->sum('assignments_created'),
            'total_doubts_resolved' => $performanceData->sum('doubts_resolved'),
        ];
    }

    // Private helper methods for lead conversion report
    private function calculateLeadConversionSummary(Collection $leads): array
    {
        $total = $leads->count();
        $converted = $leads->where('status', 'converted')->count();
        $pending = $leads->where('status', 'pending')->count();
        $contacted = $leads->where('status', 'contacted')->count();
        $lost = $leads->where('status', 'lost')->count();
        
        return [
            'total_leads' => $total,
            'converted' => $converted,
            'pending' => $pending,
            'contacted' => $contacted,
            'lost' => $lost,
            'conversion_rate' => $total > 0 ? round(($converted / $total) * 100, 2) : 0,
        ];
    }

    private function groupLeadsByStatus(Collection $leads): array
    {
        return $leads->groupBy('status')->map(function ($statusLeads, $status) {
            return [
                'status' => $status,
                'count' => $statusLeads->count(),
                'percentage' => round(($statusLeads->count() / $leads->count()) * 100, 2),
            ];
        })->values()->toArray();
    }

    private function groupLeadsBySource(Collection $leads): array
    {
        return $leads->groupBy('source')->map(function ($sourceLeads, $source) {
            return [
                'source' => $source ?: 'Unknown',
                'count' => $sourceLeads->count(),
                'converted' => $sourceLeads->where('status', 'converted')->count(),
                'conversion_rate' => $sourceLeads->count() > 0 ? 
                    round(($sourceLeads->where('status', 'converted')->count() / $sourceLeads->count()) * 100, 2) : 0,
            ];
        })->values()->toArray();
    }

    private function groupLeadsByAssignedTo(Collection $leads): array
    {
        return $leads->groupBy('assigned_to')->map(function ($assignedLeads, $assignedTo) {
            $user = $assignedLeads->first()->assignedTo;
            return [
                'assigned_to' => $user ? $user->name : 'Unassigned',
                'count' => $assignedLeads->count(),
                'converted' => $assignedLeads->where('status', 'converted')->count(),
                'conversion_rate' => $assignedLeads->count() > 0 ? 
                    round(($assignedLeads->where('status', 'converted')->count() / $assignedLeads->count()) * 100, 2) : 0,
            ];
        })->values()->toArray();
    }

    private function getLeadConversionFunnel(Collection $leads): array
    {
        return [
            'new' => $leads->where('status', 'new')->count(),
            'contacted' => $leads->where('status', 'contacted')->count(),
            'interested' => $leads->where('status', 'interested')->count(),
            'converted' => $leads->where('status', 'converted')->count(),
            'lost' => $leads->where('status', 'lost')->count(),
        ];
    }

    private function getDailyLeadStats(Collection $leads, Carbon $startDate, Carbon $endDate): array
    {
        $dailyData = [];
        $current = $startDate->copy();
        
        while ($current->lte($endDate)) {
            $dayLeads = $leads->where('created_at', '>=', $current->startOfDay())
                             ->where('created_at', '<=', $current->endOfDay());
            $dailyData[] = [
                'date' => $current->format('Y-m-d'),
                'count' => $dayLeads->count(),
                'converted' => $dayLeads->where('status', 'converted')->count(),
            ];
            $current->addDay();
        }
        
        return $dailyData;
    }
}