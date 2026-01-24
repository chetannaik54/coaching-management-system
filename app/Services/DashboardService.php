<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\FeeRecord;
use App\Models\Lead;
use App\Models\Test;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Announcement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class DashboardService
{
    protected CacheService $cacheService;
    protected QueryOptimizationService $queryOptimizer;

    public function __construct(CacheService $cacheService, QueryOptimizationService $queryOptimizer)
    {
        $this->cacheService = $cacheService;
        $this->queryOptimizer = $queryOptimizer;
    }
    /**
     * Get dashboard data for Owner role
     */
    public function getOwnerDashboardData(): array
    {
        $cacheKey = $this->cacheService->generateCacheKey('owner_dashboard');
        
        return $this->cacheService->remember($cacheKey, CacheService::DASHBOARD_CACHE_DURATION, function () {
            // Use optimized queries for better performance
            $optimizedStats = $this->queryOptimizer->optimizeDashboardQueries();
            
            return [
                'stats' => $this->getOwnerStats($optimizedStats),
                'revenue_analytics' => $this->getRevenueAnalytics(),
                'attendance_trends' => $this->getAttendanceTrends(),
                'top_performers' => $this->getTopPerformers(),
                'alerts' => $this->getOwnerAlerts(),
                'recent_activities' => $this->getRecentActivities(),
            ];
        }, ['dashboard', 'owner']);
    }

    /**
     * Get dashboard data for Admin role
     */
    public function getAdminDashboardData(): array
    {
        $user = Auth::user();
        $cacheKey = $this->cacheService->generateCacheKey('admin_dashboard', ['branch_id' => $user->branch_id]);
        
        return $this->cacheService->remember($cacheKey, CacheService::DASHBOARD_CACHE_DURATION, function () use ($user) {
            return [
                'stats' => $this->getAdminStats(),
                'todays_classes' => $this->getTodaysClasses(),
                'attendance_summary' => $this->getTodaysAttendanceSummary(),
                'fee_collection' => $this->getMonthlyFeeCollection(),
                'low_attendance_students' => $this->getLowAttendanceStudents(),
                'pending_tasks' => $this->getAdminPendingTasks(),
            ];
        }, ['dashboard', 'admin', 'branch_' . $user->branch_id]);
    }

    /**
     * Get dashboard data for Teacher role
     */
    public function getTeacherDashboardData(): array
    {
        $user = Auth::user();
        $cacheKey = $this->cacheService->generateCacheKey('teacher_dashboard', ['user_id' => $user->id]);
        
        return $this->cacheService->remember($cacheKey, CacheService::DASHBOARD_CACHE_DURATION, function () use ($user) {
            return [
                'my_batches' => $this->getTeacherBatches($user->id),
                'todays_classes' => $this->getTeacherTodaysClasses($user->id),
                'attendance_summary' => $this->getTeacherAttendanceSummary($user->id),
                'pending_doubts' => $this->getTeacherPendingDoubts($user->id),
                'recent_assignments' => $this->getTeacherRecentAssignments($user->id),
                'student_alerts' => $this->getTeacherStudentAlerts($user->id),
            ];
        }, ['dashboard', 'teacher', 'user_' . $user->id]);
    }

    /**
     * Get dashboard data for Student role
     */
    public function getStudentDashboardData(): array
    {
        $user = Auth::user();
        $student = $user->student;
        
        if (!$student) {
            return [];
        }
        
        $cacheKey = $this->cacheService->generateCacheKey('student_dashboard', ['student_id' => $student->id]);
        
        return $this->cacheService->remember($cacheKey, CacheService::DASHBOARD_CACHE_DURATION, function () use ($student) {
            return [
                'my_batches' => $this->getStudentBatches($student->id),
                'attendance_summary' => $this->getStudentAttendanceSummary($student->id),
                'upcoming_classes' => $this->getStudentUpcomingClasses($student->id),
                'pending_assignments' => $this->getStudentPendingAssignments($student->id),
                'recent_grades' => $this->getStudentRecentGrades($student->id),
                'attendance_alerts' => $this->getStudentAttendanceAlerts($student->id),
            ];
        }, ['dashboard', 'student', 'student_' . $student->id]);
    }

    // Owner Dashboard Methods
    private function getOwnerStats(?array $optimizedStats = null): array
    {
        if ($optimizedStats && isset($optimizedStats['counts'])) {
            return [
                'total_students' => (int) $optimizedStats['counts']->active_students,
                'total_teachers' => User::teachers()->active()->count(),
                'total_batches' => (int) $optimizedStats['counts']->active_batches,
                'total_branches' => \App\Models\Branch::count(),
                'monthly_revenue' => $optimizedStats['monthly_revenue']->total_revenue ?? 0,
                'pending_leads' => (int) $optimizedStats['counts']->pending_leads,
            ];
        }
        
        // Fallback to individual queries if optimized stats not available
        return [
            'total_students' => Student::active()->count(),
            'total_teachers' => User::teachers()->active()->count(),
            'total_batches' => Batch::active()->count(),
            'total_branches' => \App\Models\Branch::count(),
            'monthly_revenue' => $this->getMonthlyRevenue(),
            'pending_leads' => Lead::where('status', 'pending')->count(),
        ];
    }

    private function getRevenueAnalytics(): array
    {
        $currentMonth = now()->startOfMonth();
        $lastMonth = now()->subMonth()->startOfMonth();
        
        return [
            'current_month' => $this->getRevenueForPeriod($currentMonth, now()),
            'last_month' => $this->getRevenueForPeriod($lastMonth, $lastMonth->copy()->endOfMonth()),
            'growth_percentage' => $this->calculateRevenueGrowth(),
            'by_branch' => $this->getRevenueByBranch(),
        ];
    }

    private function getAttendanceTrends(): array
    {
        $last30Days = now()->subDays(30);
        
        return [
            'overall_percentage' => $this->getOverallAttendancePercentage($last30Days),
            'by_branch' => $this->getAttendanceByBranch($last30Days),
            'trend_data' => $this->getAttendanceTrendData($last30Days),
        ];
    }

    private function getTopPerformers(): array
    {
        return [
            'students' => $this->getTopStudents(),
            'teachers' => $this->getTopTeachers(),
            'batches' => $this->getTopBatches(),
        ];
    }

    private function getOwnerAlerts(): array
    {
        return [
            'low_attendance_batches' => $this->getLowAttendanceBatches(),
            'overdue_fees' => $this->getOverdueFees(),
            'pending_approvals' => $this->getPendingApprovals(),
            'system_alerts' => $this->getSystemAlerts(),
        ];
    }

    private function getRecentActivities(): array
    {
        return [
            'new_enrollments' => $this->getRecentEnrollments(),
            'recent_payments' => $this->getRecentPayments(),
            'new_leads' => $this->getRecentLeads(),
        ];
    }

    // Admin Dashboard Methods
    private function getAdminStats(): array
    {
        $branchId = Auth::user()->branch_id;
        
        return [
            'total_students' => Student::byBranch($branchId)->active()->count(),
            'total_teachers' => User::byBranch($branchId)->teachers()->active()->count(),
            'total_batches' => Batch::byBranch($branchId)->active()->count(),
            'monthly_revenue' => $this->getBranchMonthlyRevenue($branchId),
            'pending_leads' => Lead::where('branch_id', $branchId)->where('status', 'pending')->count(),
        ];
    }

    private function getTodaysClasses(): array
    {
        $branchId = Auth::user()->branch_id;
        $today = now()->format('Y-m-d');
        
        return Batch::byBranch($branchId)
            ->active()
            ->with(['teacher', 'activeStudents'])
            ->get()
            ->filter(function ($batch) {
                $today = now()->format('l'); // Day name
                return in_array(strtolower($today), array_map('strtolower', $batch->getDaysOfWeekArray()));
            })
            ->map(function ($batch) {
                return [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'teacher' => $batch->teacher->name,
                    'time' => $batch->getTimeSlot(),
                    'student_count' => $batch->activeStudents->count(),
                    'room' => $batch->room,
                ];
            })
            ->values()
            ->toArray();
    }

    private function getTodaysAttendanceSummary(): array
    {
        $branchId = Auth::user()->branch_id;
        $today = now()->format('Y-m-d');
        
        $attendances = Attendance::whereDate('date', $today)
            ->whereHas('batch', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->get();
            
        return [
            'total_sessions' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'percentage' => $attendances->count() > 0 ? 
                round(($attendances->where('status', 'present')->count() / $attendances->count()) * 100, 2) : 0,
        ];
    }

    private function getMonthlyFeeCollection(): array
    {
        $branchId = Auth::user()->branch_id;
        
        // Use optimized query for better performance
        return $this->queryOptimizer->getFeeCollectionSummaryOptimized($branchId);
    }

    private function getLowAttendanceStudents(): array
    {
        $branchId = Auth::user()->branch_id;
        $threshold = 75; // 75% attendance threshold
        
        // Use optimized query for better performance
        $lowAttendanceData = $this->queryOptimizer->getLowAttendanceStudentsOptimized($threshold, $branchId);
        
        return array_map(function ($student) {
            return [
                'id' => $student->id,
                'name' => $student->name,
                'attendance_percentage' => (float) $student->attendance_percentage,
                'total_sessions' => (int) $student->total_sessions,
                'present_sessions' => (int) $student->present_sessions,
            ];
        }, $lowAttendanceData);
    }

    private function getAdminPendingTasks(): array
    {
        $branchId = Auth::user()->branch_id;
        
        return [
            'pending_approvals' => $this->getBranchPendingApprovals($branchId),
            'overdue_fees' => $this->getBranchOverdueFees($branchId),
            'low_attendance_alerts' => $this->getBranchLowAttendanceAlerts($branchId),
            'pending_leads' => Lead::where('branch_id', $branchId)->where('status', 'pending')->count(),
        ];
    }

    // Teacher Dashboard Methods
    private function getTeacherBatches($teacherId): array
    {
        return Batch::byTeacher($teacherId)
            ->active()
            ->with(['activeStudents'])
            ->get()
            ->map(function ($batch) {
                return [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'student_count' => $batch->activeStudents->count(),
                    'time_slot' => $batch->getTimeSlot(),
                    'days' => $batch->getDaysOfWeekString(),
                    'room' => $batch->room,
                    'next_class' => $batch->getNextClassTime(),
                ];
            })
            ->toArray();
    }

    private function getTeacherTodaysClasses($teacherId): array
    {
        $today = now()->format('l'); // Day name
        
        return Batch::byTeacher($teacherId)
            ->active()
            ->with(['activeStudents'])
            ->get()
            ->filter(function ($batch) use ($today) {
                return in_array(strtolower($today), array_map('strtolower', $batch->getDaysOfWeekArray()));
            })
            ->map(function ($batch) {
                return [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'time' => $batch->getTimeSlot(),
                    'student_count' => $batch->activeStudents->count(),
                    'room' => $batch->room,
                    'attendance_marked' => $this->isAttendanceMarkedToday($batch->id),
                ];
            })
            ->values()
            ->toArray();
    }

    private function getTeacherAttendanceSummary($teacherId): array
    {
        $batchIds = Batch::byTeacher($teacherId)->pluck('id');
        $today = now()->format('Y-m-d');
        
        $attendances = Attendance::whereIn('batch_id', $batchIds)
            ->whereDate('date', $today)
            ->get();
            
        return [
            'total_sessions' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'percentage' => $attendances->count() > 0 ? 
                round(($attendances->where('status', 'present')->count() / $attendances->count()) * 100, 2) : 0,
        ];
    }

    private function getTeacherPendingDoubts($teacherId): array
    {
        $batchIds = Batch::byTeacher($teacherId)->pluck('id');
        
        return \App\Models\Doubt::whereIn('batch_id', $batchIds)
            ->where('status', 'pending')
            ->with(['student', 'batch'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($doubt) {
                return [
                    'id' => $doubt->id,
                    'subject' => $doubt->subject,
                    'student_name' => $doubt->student->name,
                    'batch_name' => $doubt->batch->name,
                    'created_at' => $doubt->created_at->diffForHumans(),
                ];
            })
            ->toArray();
    }

    private function getTeacherRecentAssignments($teacherId): array
    {
        $batchIds = Batch::byTeacher($teacherId)->pluck('id');
        
        return Assignment::whereIn('batch_id', $batchIds)
            ->with(['batch'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($assignment) {
                return [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'batch_name' => $assignment->batch->name,
                    'due_date' => $assignment->due_date,
                    'submissions_count' => $assignment->submissions()->count(),
                    'status' => $assignment->status,
                ];
            })
            ->toArray();
    }

    private function getTeacherStudentAlerts($teacherId): array
    {
        $batchIds = Batch::byTeacher($teacherId)->pluck('id');
        $alerts = [];
        
        // Low attendance students
        $lowAttendanceStudents = Student::whereHas('batches', function ($query) use ($batchIds) {
            $query->whereIn('batches.id', $batchIds);
        })
        ->get()
        ->filter(function ($student) {
            return $student->getAttendancePercentage() < 75;
        });
        
        foreach ($lowAttendanceStudents as $student) {
            $alerts[] = [
                'type' => 'low_attendance',
                'message' => "{$student->name} has low attendance ({$student->getAttendancePercentage()}%)",
                'student_id' => $student->id,
                'priority' => 'medium',
            ];
        }
        
        return $alerts;
    }

    // Student Dashboard Methods
    private function getStudentBatches($studentId): array
    {
        $student = Student::find($studentId);
        
        return $student->batches()
            ->wherePivot('status', 'active')
            ->with(['teacher'])
            ->get()
            ->map(function ($batch) use ($studentId) {
                return [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'teacher_name' => $batch->teacher->name,
                    'time_slot' => $batch->getTimeSlot(),
                    'days' => $batch->getDaysOfWeekString(),
                    'room' => $batch->room,
                    'attendance_percentage' => Student::find($studentId)->getAttendancePercentage($batch->id),
                    'next_class' => $batch->getNextClassTime(),
                ];
            })
            ->toArray();
    }

    private function getStudentAttendanceSummary($studentId): array
    {
        $student = Student::find($studentId);
        $currentMonth = now()->startOfMonth();
        
        return [
            'overall_percentage' => $student->getAttendancePercentage(),
            'current_month_percentage' => $student->getAttendancePercentage(null, $currentMonth, now()),
            'total_sessions' => $student->attendances()->count(),
            'present_sessions' => $student->attendances()->where('status', 'present')->count(),
            'absent_sessions' => $student->attendances()->where('status', 'absent')->count(),
        ];
    }

    private function getStudentUpcomingClasses($studentId): array
    {
        $student = Student::find($studentId);
        $batchIds = $student->batches()->wherePivot('status', 'active')->pluck('batches.id');
        
        return \App\Models\CalendarEvent::whereIn('batch_id', $batchIds)
            ->where('start_date', '>=', now())
            ->with(['batch.teacher'])
            ->orderBy('start_date')
            ->limit(5)
            ->get()
            ->map(function ($event) {
                return [
                    'batch_name' => $event->batch->name,
                    'teacher_name' => $event->batch->teacher->name,
                    'start_time' => $event->start_date,
                    'end_time' => $event->end_date,
                    'room' => $event->batch->room,
                ];
            })
            ->toArray();
    }

    private function getStudentPendingAssignments($studentId): array
    {
        $student = Student::find($studentId);
        $batchIds = $student->batches()->wherePivot('status', 'active')->pluck('batches.id');
        
        return Assignment::whereIn('batch_id', $batchIds)
            ->where('status', 'active')
            ->whereDoesntHave('submissions', function ($query) use ($studentId) {
                $query->where('student_id', $studentId);
            })
            ->with(['batch'])
            ->orderBy('due_date')
            ->get()
            ->map(function ($assignment) {
                return [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'batch_name' => $assignment->batch->name,
                    'due_date' => $assignment->due_date,
                    'description' => $assignment->description,
                ];
            })
            ->toArray();
    }

    private function getStudentRecentGrades($studentId): array
    {
        return \App\Models\AssignmentSubmission::where('student_id', $studentId)
            ->whereNotNull('grade')
            ->with(['assignment.batch'])
            ->latest('graded_at')
            ->limit(5)
            ->get()
            ->map(function ($submission) {
                return [
                    'assignment_title' => $submission->assignment->title,
                    'batch_name' => $submission->assignment->batch->name,
                    'grade' => $submission->grade,
                    'max_marks' => $submission->assignment->max_marks,
                    'graded_at' => $submission->graded_at,
                    'feedback' => $submission->feedback,
                ];
            })
            ->toArray();
    }

    private function getStudentAttendanceAlerts($studentId): array
    {
        $student = Student::find($studentId);
        return $student->getAttendanceAlerts()->toArray();
    }

    // Helper Methods
    private function getMonthlyRevenue(): float
    {
        $currentMonth = now()->startOfMonth();
        
        return \App\Models\FeeRecord::where('payment_date', '>=', $currentMonth)
            ->sum('amount_paid');
    }

    private function getBranchMonthlyRevenue($branchId): float
    {
        $currentMonth = now()->startOfMonth();
        
        return \App\Models\FeeRecord::whereHas('student', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })
        ->where('payment_date', '>=', $currentMonth)
        ->sum('amount_paid');
    }

    private function getRevenueForPeriod($startDate, $endDate): float
    {
        return \App\Models\FeeRecord::whereBetween('payment_date', [$startDate, $endDate])
            ->sum('amount_paid');
    }

    private function calculateRevenueGrowth(): float
    {
        $currentMonth = $this->getRevenueForPeriod(now()->startOfMonth(), now());
        $lastMonth = $this->getRevenueForPeriod(
            now()->subMonth()->startOfMonth(), 
            now()->subMonth()->endOfMonth()
        );
        
        if ($lastMonth == 0) return 0;
        
        return round((($currentMonth - $lastMonth) / $lastMonth) * 100, 2);
    }

    private function getRevenueByBranch(): array
    {
        return \App\Models\Branch::with(['students.feeRecords' => function ($query) {
            $query->where('payment_date', '>=', now()->startOfMonth());
        }])
        ->get()
        ->map(function ($branch) {
            return [
                'branch_name' => $branch->name,
                'revenue' => $branch->students->sum(function ($student) {
                    return $student->feeRecords->sum('amount_paid');
                }),
            ];
        })
        ->toArray();
    }

    private function getOverallAttendancePercentage($fromDate): float
    {
        $attendances = Attendance::where('date', '>=', $fromDate)->get();
        
        if ($attendances->isEmpty()) return 0;
        
        $presentCount = $attendances->where('status', 'present')->count();
        
        return round(($presentCount / $attendances->count()) * 100, 2);
    }

    private function getAttendanceByBranch($fromDate): array
    {
        return \App\Models\Branch::with(['batches.attendances' => function ($query) use ($fromDate) {
            $query->where('date', '>=', $fromDate);
        }])
        ->get()
        ->map(function ($branch) {
            $attendances = $branch->batches->flatMap->attendances;
            $presentCount = $attendances->where('status', 'present')->count();
            $totalCount = $attendances->count();
            
            return [
                'branch_name' => $branch->name,
                'percentage' => $totalCount > 0 ? round(($presentCount / $totalCount) * 100, 2) : 0,
            ];
        })
        ->toArray();
    }

    private function getAttendanceTrendData($fromDate): array
    {
        $days = [];
        $current = $fromDate->copy();
        
        while ($current->lte(now())) {
            $dayAttendances = Attendance::whereDate('date', $current)->get();
            $presentCount = $dayAttendances->where('status', 'present')->count();
            $totalCount = $dayAttendances->count();
            
            $days[] = [
                'date' => $current->format('Y-m-d'),
                'percentage' => $totalCount > 0 ? round(($presentCount / $totalCount) * 100, 2) : 0,
            ];
            
            $current->addDay();
        }
        
        return $days;
    }

    private function getTopStudents(): array
    {
        return Student::active()
            ->get()
            ->map(function ($student) {
                return [
                    'name' => $student->name,
                    'attendance_percentage' => $student->getAttendancePercentage(),
                ];
            })
            ->sortByDesc('attendance_percentage')
            ->take(5)
            ->values()
            ->toArray();
    }

    private function getTopTeachers(): array
    {
        return User::teachers()
            ->active()
            ->with(['teachingBatches.attendances'])
            ->get()
            ->map(function ($teacher) {
                $attendances = $teacher->teachingBatches->flatMap->attendances;
                $presentCount = $attendances->where('status', 'present')->count();
                $totalCount = $attendances->count();
                
                return [
                    'name' => $teacher->name,
                    'attendance_percentage' => $totalCount > 0 ? round(($presentCount / $totalCount) * 100, 2) : 0,
                    'batch_count' => $teacher->teachingBatches->count(),
                ];
            })
            ->sortByDesc('attendance_percentage')
            ->take(5)
            ->values()
            ->toArray();
    }

    private function getTopBatches(): array
    {
        return Batch::active()
            ->with(['attendances'])
            ->get()
            ->map(function ($batch) {
                return [
                    'name' => $batch->name,
                    'attendance_percentage' => $batch->getAverageAttendancePercentage(),
                    'student_count' => $batch->getCurrentEnrollmentCount(),
                ];
            })
            ->sortByDesc('attendance_percentage')
            ->take(5)
            ->values()
            ->toArray();
    }

    private function getLowAttendanceBatches(): array
    {
        return Batch::active()
            ->get()
            ->filter(function ($batch) {
                return $batch->getAverageAttendancePercentage() < 75;
            })
            ->map(function ($batch) {
                return [
                    'name' => $batch->name,
                    'attendance_percentage' => $batch->getAverageAttendancePercentage(),
                    'teacher_name' => $batch->teacher->name,
                ];
            })
            ->values()
            ->toArray();
    }

    private function getOverdueFees(): array
    {
        return \App\Models\Fee::where('status', 'overdue')
            ->with(['student'])
            ->get()
            ->map(function ($fee) {
                return [
                    'student_name' => $fee->student->name,
                    'amount' => $fee->amount,
                    'due_date' => $fee->due_date,
                ];
            })
            ->toArray();
    }

    private function getPendingApprovals(): array
    {
        return [
            'attendance_approvals' => \App\Models\AttendanceApproval::pending()->count(),
            'announcement_approvals' => \App\Models\AnnouncementApproval::pending()->count(),
        ];
    }

    private function getSystemAlerts(): array
    {
        // This would include system health checks, low disk space, etc.
        return [];
    }

    private function getRecentEnrollments(): array
    {
        return \App\Models\Enrollment::with(['student', 'batch'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($enrollment) {
                return [
                    'student_name' => $enrollment->student->name,
                    'batch_name' => $enrollment->batch->name,
                    'enrolled_at' => $enrollment->enrolled_at,
                ];
            })
            ->toArray();
    }

    private function getRecentPayments(): array
    {
        return \App\Models\FeeRecord::with(['student'])
            ->latest('payment_date')
            ->limit(5)
            ->get()
            ->map(function ($payment) {
                return [
                    'student_name' => $payment->student->name,
                    'amount' => $payment->amount_paid,
                    'payment_date' => $payment->payment_date,
                ];
            })
            ->toArray();
    }

    private function getRecentLeads(): array
    {
        return Lead::with(['branch'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($lead) {
                return [
                    'name' => $lead->name,
                    'phone' => $lead->phone,
                    'status' => $lead->status,
                    'branch_name' => $lead->branch->name,
                    'created_at' => $lead->created_at,
                ];
            })
            ->toArray();
    }

    private function getBranchPendingApprovals($branchId): array
    {
        return [
            'attendance_approvals' => \App\Models\AttendanceApproval::pending()
                ->whereHas('teacher', function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                })
                ->count(),
            'announcement_approvals' => \App\Models\AnnouncementApproval::pending()
                ->whereHas('announcement', function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                })
                ->count(),
        ];
    }

    private function getBranchOverdueFees($branchId): int
    {
        return \App\Models\Fee::where('status', 'overdue')
            ->whereHas('student', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->count();
    }

    private function getBranchLowAttendanceAlerts($branchId): int
    {
        return Student::byBranch($branchId)
            ->active()
            ->get()
            ->filter(function ($student) {
                return $student->getAttendancePercentage() < 75;
            })
            ->count();
    }

    private function isAttendanceMarkedToday($batchId): bool
    {
        return Attendance::where('batch_id', $batchId)
            ->whereDate('date', now())
            ->exists();
    }
}