<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Batch;
use App\Models\FeeRecord;
use App\Models\Lead;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Enrollment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;

class InstituteHealthService
{
    protected CacheService $cacheService;
    protected BusinessAnalyticsService $businessAnalytics;
    protected LeadAnalyticsService $leadAnalytics;

    public function __construct(
        CacheService $cacheService,
        BusinessAnalyticsService $businessAnalytics,
        LeadAnalyticsService $leadAnalytics
    ) {
        $this->cacheService = $cacheService;
        $this->businessAnalytics = $businessAnalytics;
        $this->leadAnalytics = $leadAnalytics;
    }

    /**
     * Get overall institute health score (0-100)
     */
    public function getInstituteHealthScore(): array
    {
        $cacheKey = 'institute_health_score';
        
        return $this->cacheService->remember($cacheKey, 300, function () {
            $metrics = [
                'revenue_health' => $this->getRevenueHealth(),
                'student_health' => $this->getStudentHealth(),
                'operational_health' => $this->getOperationalHealth(),
                'growth_health' => $this->getGrowthHealth(),
            ];

            $overallScore = collect($metrics)->avg('score');
            $status = $this->getHealthStatus($overallScore);

            return [
                'overall_score' => round($overallScore, 1),
                'status' => $status,
                'metrics' => $metrics,
                'last_updated' => now()->format('Y-m-d H:i:s'),
            ];
        });
    }

    /**
     * Get revenue health (40% weight)
     */
    protected function getRevenueHealth(): array
    {
        $currentMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();
        
        // Collection efficiency
        $totalBilled = FeeRecord::whereMonth('created_at', $currentMonth->month)->sum('amount');
        $totalCollected = FeeRecord::whereMonth('created_at', $currentMonth->month)
            ->where('status', 'paid')->sum('paid_amount');
        
        $collectionRate = $totalBilled > 0 ? ($totalCollected / $totalBilled) * 100 : 0;
        
        // Overdue analysis
        $overdueAmount = FeeRecord::where('status', 'pending')
            ->where('due_date', '<', now())->sum('amount');
        $totalPending = FeeRecord::where('status', 'pending')->sum('amount');
        
        $overdueRate = $totalPending > 0 ? ($overdueAmount / $totalPending) * 100 : 0;
        
        // Revenue growth
        $currentRevenue = FeeRecord::whereMonth('created_at', $currentMonth->month)
            ->where('status', 'paid')->sum('paid_amount');
        $lastRevenue = FeeRecord::whereMonth('created_at', $lastMonth->month)
            ->where('status', 'paid')->sum('paid_amount');
        
        $growthRate = $lastRevenue > 0 ? (($currentRevenue - $lastRevenue) / $lastRevenue) * 100 : 0;
        
        // Calculate score (0-100)
        $score = 0;
        $score += min(40, $collectionRate * 0.4); // Max 40 points for collection rate
        $score += max(0, 30 - ($overdueRate * 0.3)); // Max 30 points, lose points for overdue
        $score += min(30, max(0, $growthRate * 3)); // Max 30 points for growth
        
        return [
            'score' => round($score, 1),
            'collection_rate' => round($collectionRate, 1),
            'overdue_rate' => round($overdueRate, 1),
            'growth_rate' => round($growthRate, 1),
            'issues' => $this->getRevenueIssues($collectionRate, $overdueRate, $growthRate),
        ];
    }

    /**
     * Get student health (25% weight)
     */
    protected function getStudentHealth(): array
    {
        $currentMonth = Carbon::now()->startOfMonth();
        
        // Attendance rate - Calculate correctly from status field
        $attendances = Attendance::whereMonth('date', $currentMonth->month)->get();
        $avgAttendance = 0;
        if ($attendances->count() > 0) {
            $presentCount = $attendances->where('status', 'present')->count();
            $avgAttendance = ($presentCount / $attendances->count()) * 100;
        }
        
        // Churn risk - Calculate attendance percentage correctly
        $totalStudents = Student::count();
        $lowAttendanceStudents = Student::whereHas('attendances', function ($q) use ($currentMonth) {
            $q->whereMonth('date', $currentMonth->month);
        })->get()->filter(function ($student) use ($currentMonth) {
            $attendances = $student->attendances()->whereMonth('date', $currentMonth->month)->get();
            if ($attendances->count() == 0) return false;
            
            $presentCount = $attendances->where('status', 'present')->count();
            $attendancePercentage = ($presentCount / $attendances->count()) * 100;
            
            return $attendancePercentage < 75;
        })->count();
        
        $churnRisk = $totalStudents > 0 ? ($lowAttendanceStudents / $totalStudents) * 100 : 0;
        
        // Active enrollments
        $activeEnrollments = Enrollment::where('status', 'active')->count();
        $totalEnrollments = Enrollment::count();
        $activeRate = $totalEnrollments > 0 ? ($activeEnrollments / $totalEnrollments) * 100 : 0;
        
        // Calculate score
        $score = 0;
        $score += min(40, $avgAttendance * 0.4); // Max 40 points for attendance
        $score += max(0, 35 - ($churnRisk * 0.35)); // Max 35 points, lose for churn risk
        $score += min(25, $activeRate * 0.25); // Max 25 points for active rate
        
        return [
            'score' => round($score, 1),
            'avg_attendance' => round($avgAttendance, 1),
            'churn_risk' => round($churnRisk, 1),
            'active_rate' => round($activeRate, 1),
            'issues' => $this->getStudentIssues($avgAttendance, $churnRisk, $activeRate),
        ];
    }

    /**
     * Get operational health (20% weight)
     */
    protected function getOperationalHealth(): array
    {
        // Batch utilization
        $batches = Batch::with('enrollments')->get();
        $utilizationRates = $batches->map(function ($batch) {
            $enrolled = $batch->enrollments->where('status', 'active')->count();
            return $batch->max_students > 0 ? ($enrolled / $batch->max_students) * 100 : 0;
        });
        
        $avgUtilization = $utilizationRates->avg() ?? 0;
        
        // Teacher dependency
        $teachers = User::role('teacher')->get();
        $teacherLoads = $teachers->map(function ($teacher) {
            return $teacher->teachingBatches()->count();
        });
        
        $maxLoad = $teacherLoads->max() ?? 0;
        $avgLoad = $teacherLoads->avg() ?? 0;
        $dependencyRisk = $avgLoad > 0 ? ($maxLoad / $avgLoad) : 1;
        
        // Calculate score
        $score = 0;
        $score += min(50, $avgUtilization * 0.5); // Max 50 points for utilization
        $score += max(0, 50 - (($dependencyRisk - 1) * 25)); // Max 50 points, lose for dependency
        
        return [
            'score' => round($score, 1),
            'batch_utilization' => round($avgUtilization, 1),
            'teacher_dependency_risk' => round($dependencyRisk, 2),
            'issues' => $this->getOperationalIssues($avgUtilization, $dependencyRisk),
        ];
    }

    /**
     * Get growth health (15% weight)
     */
    protected function getGrowthHealth(): array
    {
        $currentMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();
        
        // Lead conversion
        $currentLeads = Lead::whereMonth('created_at', $currentMonth->month)->count();
        $convertedLeads = Lead::whereMonth('created_at', $currentMonth->month)
            ->where('status', 'converted')->count();
        
        $conversionRate = $currentLeads > 0 ? ($convertedLeads / $currentLeads) * 100 : 0;
        
        // Student growth
        $currentStudents = Student::whereMonth('created_at', $currentMonth->month)->count();
        $lastStudents = Student::whereMonth('created_at', $lastMonth->month)->count();
        
        $studentGrowth = $lastStudents > 0 ? (($currentStudents - $lastStudents) / $lastStudents) * 100 : 0;
        
        // Calculate score
        $score = 0;
        $score += min(60, $conversionRate * 0.6); // Max 60 points for conversion
        $score += min(40, max(0, $studentGrowth * 4)); // Max 40 points for growth
        
        return [
            'score' => round($score, 1),
            'conversion_rate' => round($conversionRate, 1),
            'student_growth' => round($studentGrowth, 1),
            'issues' => $this->getGrowthIssues($conversionRate, $studentGrowth),
        ];
    }

    /**
     * Get today's critical action items
     */
    public function getTodaysActionItems(): array
    {
        $actions = [];
        
        // Revenue at risk
        $overdueAmount = FeeRecord::where('status', 'pending')
            ->where('due_date', '<', now())
            ->sum('amount');
        
        if ($overdueAmount > 0) {
            $actions[] = [
                'priority' => 'high',
                'category' => 'revenue',
                'title' => 'Overdue Fees Collection',
                'description' => "₹" . number_format($overdueAmount) . " in overdue fees needs immediate follow-up",
                'action_url' => route('owner.revenue.defaulters'),
                'count' => FeeRecord::where('status', 'pending')->where('due_date', '<', now())->count(),
            ];
        }
        
        // Students at churn risk - Calculate attendance percentage correctly
        $churnRiskStudents = Student::whereHas('attendances', function ($q) {
            $q->whereMonth('date', now()->month);
        })->get()->filter(function ($student) {
            $attendances = $student->attendances()->whereMonth('date', now()->month)->get();
            if ($attendances->count() == 0) return false;
            
            $presentCount = $attendances->where('status', 'present')->count();
            $attendancePercentage = ($presentCount / $attendances->count()) * 100;
            
            return $attendancePercentage < 60;
        })->count();
        
        if ($churnRiskStudents > 0) {
            $actions[] = [
                'priority' => 'medium',
                'category' => 'students',
                'title' => 'Students at Churn Risk',
                'description' => "{$churnRiskStudents} students with attendance below 60% need intervention",
                'action_url' => route('owner.students.churn-risk'),
                'count' => $churnRiskStudents,
            ];
        }
        
        // Underutilized batches
        $underutilizedBatches = Batch::whereHas('enrollments', function ($q) {
            $q->where('status', 'active');
        }, '<', DB::raw('max_students * 0.5'))->count();
        
        if ($underutilizedBatches > 0) {
            $actions[] = [
                'priority' => 'low',
                'category' => 'operations',
                'title' => 'Underutilized Batches',
                'description' => "{$underutilizedBatches} batches running below 50% capacity",
                'action_url' => route('owner.batches.capacity'),
                'count' => $underutilizedBatches,
            ];
        }
        
        // Sort by priority
        $priorityOrder = ['high' => 1, 'medium' => 2, 'low' => 3];
        usort($actions, function ($a, $b) use ($priorityOrder) {
            return $priorityOrder[$a['priority']] <=> $priorityOrder[$b['priority']];
        });
        
        return array_slice($actions, 0, 5); // Return top 5 actions
    }

    /**
     * Get revenue at risk for next 30 days
     */
    public function getRevenueAtRisk(): array
    {
        $next30Days = now()->addDays(30);
        
        $upcomingDues = FeeRecord::where('status', 'pending')
            ->whereBetween('due_date', [now(), $next30Days])
            ->get();
        
        $riskCategories = [
            'high_risk' => $upcomingDues->filter(function ($fee) {
                return $fee->student->getAttendancePercentage() < 60;
            })->sum('amount'),
            'medium_risk' => $upcomingDues->filter(function ($fee) {
                $attendance = $fee->student->getAttendancePercentage();
                return $attendance >= 60 && $attendance < 80;
            })->sum('amount'),
            'low_risk' => $upcomingDues->filter(function ($fee) {
                return $fee->student->getAttendancePercentage() >= 80;
            })->sum('amount'),
        ];
        
        return [
            'total_at_risk' => $upcomingDues->sum('amount'),
            'risk_breakdown' => $riskCategories,
            'student_count' => $upcomingDues->pluck('student_id')->unique()->count(),
        ];
    }

    /**
     * Get expected collection for next 30 days
     */
    public function getExpectedCollection(): array
    {
        $next30Days = now()->addDays(30);
        
        $upcomingDues = FeeRecord::where('status', 'pending')
            ->whereBetween('due_date', [now(), $next30Days])
            ->get();
        
        // Calculate confidence based on historical collection patterns
        $historicalRate = $this->getHistoricalCollectionRate();
        
        $expectedAmount = $upcomingDues->sum('amount') * ($historicalRate / 100);
        
        return [
            'total_due' => $upcomingDues->sum('amount'),
            'expected_amount' => round($expectedAmount),
            'confidence_level' => round($historicalRate, 1),
            'collection_dates' => $this->getCollectionForecast($upcomingDues),
        ];
    }

    /**
     * Get batch health snapshot
     */
    public function getBatchHealthSnapshot(): array
    {
        $batches = Batch::with(['enrollments' => function ($q) {
            $q->where('status', 'active');
        }])->get();
        
        $healthyBatches = 0;
        $warningBatches = 0;
        $criticalBatches = 0;
        
        foreach ($batches as $batch) {
            $utilization = $batch->max_students > 0 ? 
                ($batch->enrollments->count() / $batch->max_students) * 100 : 0;
            
            if ($utilization >= 75) {
                $healthyBatches++;
            } elseif ($utilization >= 50) {
                $warningBatches++;
            } else {
                $criticalBatches++;
            }
        }
        
        return [
            'total_batches' => $batches->count(),
            'healthy' => $healthyBatches,
            'warning' => $warningBatches,
            'critical' => $criticalBatches,
            'health_percentage' => $batches->count() > 0 ? 
                round(($healthyBatches / $batches->count()) * 100, 1) : 0,
        ];
    }

    // Helper methods
    protected function getHealthStatus(float $score): string
    {
        if ($score >= 80) return 'excellent';
        if ($score >= 65) return 'good';
        if ($score >= 50) return 'warning';
        return 'critical';
    }

    protected function getRevenueIssues(float $collectionRate, float $overdueRate, float $growthRate): array
    {
        $issues = [];
        
        if ($collectionRate < 80) {
            $issues[] = 'Low collection efficiency - ' . round($collectionRate, 1) . '%';
        }
        
        if ($overdueRate > 20) {
            $issues[] = 'High overdue rate - ' . round($overdueRate, 1) . '%';
        }
        
        if ($growthRate < 0) {
            $issues[] = 'Negative revenue growth - ' . round($growthRate, 1) . '%';
        }
        
        return $issues;
    }

    protected function getStudentIssues(float $attendance, float $churnRisk, float $activeRate): array
    {
        $issues = [];
        
        if ($attendance < 75) {
            $issues[] = 'Low average attendance - ' . round($attendance, 1) . '%';
        }
        
        if ($churnRisk > 15) {
            $issues[] = 'High churn risk - ' . round($churnRisk, 1) . '% students at risk';
        }
        
        if ($activeRate < 90) {
            $issues[] = 'Low active enrollment rate - ' . round($activeRate, 1) . '%';
        }
        
        return $issues;
    }

    protected function getOperationalIssues(float $utilization, float $dependency): array
    {
        $issues = [];
        
        if ($utilization < 60) {
            $issues[] = 'Low batch utilization - ' . round($utilization, 1) . '%';
        }
        
        if ($dependency > 2) {
            $issues[] = 'High teacher dependency risk - ' . round($dependency, 2) . 'x';
        }
        
        return $issues;
    }

    protected function getGrowthIssues(float $conversionRate, float $studentGrowth): array
    {
        $issues = [];
        
        if ($conversionRate < 20) {
            $issues[] = 'Low lead conversion - ' . round($conversionRate, 1) . '%';
        }
        
        if ($studentGrowth < 0) {
            $issues[] = 'Negative student growth - ' . round($studentGrowth, 1) . '%';
        }
        
        return $issues;
    }

    protected function getHistoricalCollectionRate(): float
    {
        $lastThreeMonths = FeeRecord::where('created_at', '>=', now()->subMonths(3))
            ->where('status', '!=', 'pending')
            ->get();
        
        $totalBilled = $lastThreeMonths->sum('amount');
        $totalCollected = $lastThreeMonths->where('status', 'paid')->sum('paid_amount');
        
        return $totalBilled > 0 ? ($totalCollected / $totalBilled) * 100 : 85; // Default 85%
    }

    protected function getCollectionForecast($upcomingDues): array
    {
        // Ensure we have a Support Collection for consistent behavior
        if ($upcomingDues instanceof \Illuminate\Database\Eloquent\Collection) {
            $upcomingDues = collect($upcomingDues);
        }
        
        // Group by week and calculate expected collections
        $forecast = [];
        $weeks = ['Week 1', 'Week 2', 'Week 3', 'Week 4'];
        
        foreach ($weeks as $index => $week) {
            $weekStart = now()->addWeeks($index);
            $weekEnd = $weekStart->copy()->addWeek();
            
            $weekDues = $upcomingDues->filter(function ($fee) use ($weekStart, $weekEnd) {
                return $fee->due_date >= $weekStart && $fee->due_date < $weekEnd;
            });
            
            $forecast[$week] = [
                'due_amount' => $weekDues->sum('amount'),
                'expected_amount' => $weekDues->sum('amount') * 0.85, // 85% collection rate
                'student_count' => $weekDues->pluck('student_id')->unique()->count(),
            ];
        }
        
        return $forecast;
    }
}