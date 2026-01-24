<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\InstituteHealthService;
use App\Services\BusinessAnalyticsService;
use App\Services\LeadAnalyticsService;
use App\Services\FeeService;
use App\Models\Student;
use App\Models\Batch;
use App\Models\FeeRecord;
use App\Models\Lead;
use App\Models\User;
use App\Models\Enrollment;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OwnerHealthController extends Controller
{
    protected InstituteHealthService $healthService;
    protected BusinessAnalyticsService $businessAnalytics;
    protected LeadAnalyticsService $leadAnalytics;
    protected FeeService $feeService;

    public function __construct(
        InstituteHealthService $healthService,
        BusinessAnalyticsService $businessAnalytics,
        LeadAnalyticsService $leadAnalytics,
        FeeService $feeService
    ) {
        $this->middleware(['auth', 'branch.scope', 'role:owner']);
        $this->healthService = $healthService;
        $this->businessAnalytics = $businessAnalytics;
        $this->leadAnalytics = $leadAnalytics;
        $this->feeService = $feeService;
    }

    /**
     * 1. DASHBOARD - Main health overview
     */
    public function dashboard()
    {
        $healthScore = $this->healthService->getInstituteHealthScore();
        $actionItems = $this->healthService->getTodaysActionItems();
        $revenueAtRisk = $this->healthService->getRevenueAtRisk();
        $expectedCollection = $this->healthService->getExpectedCollection();
        $batchHealth = $this->healthService->getBatchHealthSnapshot();

        return view('owner.health.dashboard', compact(
            'healthScore',
            'actionItems',
            'revenueAtRisk',
            'expectedCollection',
            'batchHealth'
        ));
    }

    /**
     * 2. REVENUE & FINANCE - Fee Overview
     */
    public function feeOverview()
    {
        $currentMonth = Carbon::now();
        
        $overview = [
            'total_billed' => FeeRecord::whereMonth('created_at', $currentMonth->month)->sum('amount'),
            'collected' => FeeRecord::whereMonth('created_at', $currentMonth->month)
                ->where('status', 'paid')->sum('paid_amount'),
            'pending' => FeeRecord::where('status', 'pending')->sum('amount'),
            'overdue_buckets' => $this->getOverdueBuckets(),
        ];

        return view('owner.health.revenue.fee-overview', compact('overview'));
    }

    public function revenueForecast()
    {
        $forecast = [
            'next_30_days' => $this->getRevenueForecast(30),
            'next_60_days' => $this->getRevenueForecast(60),
            'next_90_days' => $this->getRevenueForecast(90),
        ];

        return view('owner.health.revenue.forecast', compact('forecast'));
    }

    public function feeDefaulters()
    {
        $defaulters = Student::whereHas('feeRecords', function ($q) {
            $q->where('status', 'pending')
                ->where('due_date', '<', now());
        })->with(['feeRecords' => function ($q) {
            $q->where('status', 'pending')
                ->where('due_date', '<', now());
        }])->get();

        $defaulters = $defaulters->map(function ($student) {
            $overdueAmount = $student->feeRecords->sum('amount');
            $daysPastDue = $student->feeRecords->min('due_date') ? 
                now()->diffInDays($student->feeRecords->min('due_date')) : 0;
            
            return [
                'student' => $student,
                'overdue_amount' => $overdueAmount,
                'days_past_due' => $daysPastDue,
                'risk_score' => $this->calculateRiskScore($student, $overdueAmount, $daysPastDue),
                'attendance_percentage' => $student->getAttendancePercentage(),
                'auto_followup_status' => $this->getAutoFollowupStatus($student),
            ];
        })->sortByDesc('risk_score');

        return view('owner.health.revenue.defaulters', compact('defaulters'));
    }

    public function discountsWaivers()
    {
        $discounts = FeeRecord::whereNotNull('discount_amount')
            ->with(['student', 'approvedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $summary = [
            'total_discounts' => FeeRecord::sum('discount_amount'),
            'this_month_discounts' => FeeRecord::whereMonth('created_at', now()->month)
                ->sum('discount_amount'),
            'revenue_impact' => $this->calculateDiscountImpact(),
        ];

        return view('owner.health.revenue.discounts-waivers', compact('discounts', 'summary'));
    }

    public function paymentModesSplit()
    {
        $paymentModes = FeeRecord::where('status', 'paid')
            ->select('payment_method', DB::raw('SUM(paid_amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_method')
            ->get();

        return view('owner.health.revenue.payment-modes', compact('paymentModes'));
    }

    /**
     * 3. STUDENTS - Visibility + churn prevention
     */
    public function allStudents()
    {
        $students = Student::with(['batches', 'feeRecords'])
            ->paginate(20);

        $summary = [
            'total_students' => Student::count(),
            'active_students' => Student::whereHas('enrollments', function ($q) {
                $q->where('status', 'active');
            })->count(),
            'at_risk_students' => $this->getAtRiskStudentsCount(),
            'inactive_students' => Student::whereDoesntHave('enrollments', function ($q) {
                $q->where('status', 'active');
            })->count(),
        ];

        return view('owner.health.students.all-students', compact('students', 'summary'));
    }

    public function churnRiskList()
    {
        $riskStudents = Student::with(['batches', 'attendances' => function ($q) {
            $q->whereMonth('date', now()->month);
        }])->get()->filter(function ($student) {
            $attendances = $student->attendances()->whereMonth('date', now()->month)->get();
            if ($attendances->count() == 0) return false;
            
            $presentCount = $attendances->where('status', 'present')->count();
            $attendancePercentage = ($presentCount / $attendances->count()) * 100;
            
            return $attendancePercentage < 75;
        });

        $riskStudents = $riskStudents->map(function ($student) {
            $attendance = $student->getAttendancePercentage();
            $feeStatus = $student->feeRecords()->where('status', 'pending')->exists();
            
            $riskFactors = [];
            if ($attendance < 60) $riskFactors[] = 'Very Low Attendance';
            if ($attendance < 75) $riskFactors[] = 'Low Attendance';
            if ($feeStatus) $riskFactors[] = 'Pending Fees';
            
            return [
                'student' => $student,
                'risk_score' => $this->calculateChurnRiskScore($student),
                'attendance_percentage' => $attendance,
                'risk_factors' => $riskFactors,
                'last_action' => $this->getLastActionTaken($student),
            ];
        })->sortByDesc('risk_score');

        return view('owner.health.students.churn-risk', compact('riskStudents'));
    }

    public function attendanceTrends()
    {
        $trends = [
            'batch_wise' => $this->getBatchWiseAttendanceTrends(),
            'student_wise' => $this->getStudentWiseAttendanceTrends(),
            'drop_patterns' => $this->getAttendanceDropPatterns(),
        ];

        return view('owner.health.students.attendance-trends', compact('trends'));
    }

    public function academicProgress()
    {
        $progress = [
            'improvement_trends' => $this->getImprovementTrends(),
            'stagnation_alerts' => $this->getStagnationAlerts(),
            'subject_performance' => $this->getSubjectPerformance(),
        ];

        return view('owner.health.students.academic-progress', compact('progress'));
    }

    public function studentTimeline(Student $student)
    {
        $timeline = [
            'fees' => $student->feeRecords()->orderBy('created_at', 'desc')->take(10)->get(),
            'attendance' => $student->attendances()->orderBy('date', 'desc')->take(20)->get(),
            'tests' => $student->testAttempts()->with('test')->orderBy('created_at', 'desc')->take(10)->get(),
            'communication' => $this->getStudentCommunicationLog($student),
        ];

        return view('owner.health.students.timeline', compact('student', 'timeline'));
    }

    /**
     * 4. BATCHES & OPERATIONS - Capacity + utilization control
     */
    public function batchHealth()
    {
        $batches = Batch::with(['enrollments' => function ($q) {
            $q->where('status', 'active');
        }])->get();

        $batchHealth = $batches->map(function ($batch) {
            $enrolled = $batch->enrollments->count();
            $capacity = $batch->max_students;
            $utilization = $capacity > 0 ? ($enrolled / $capacity) * 100 : 0;
            
            $revenueGenerated = $batch->enrollments->sum(function ($enrollment) {
                return $enrollment->student->feeRecords()
                    ->where('status', 'paid')
                    ->whereMonth('created_at', now()->month)
                    ->sum('paid_amount');
            });

            return [
                'batch' => $batch,
                'enrolled' => $enrolled,
                'capacity' => $capacity,
                'utilization' => round($utilization, 1),
                'revenue_generated' => $revenueGenerated,
                'churn_risk' => $this->getBatchChurnRisk($batch),
                'health_status' => $this->getBatchHealthStatus($utilization),
            ];
        })->sortByDesc('utilization');

        return view('owner.health.batches.batch-health', compact('batchHealth'));
    }

    public function batchCapacity()
    {
        $capacity = [
            'underutilized' => Batch::whereRaw('(SELECT COUNT(*) FROM enrollments WHERE batch_id = batches.id AND status = "active") < (max_students * 0.5)')->get(),
            'optimal' => Batch::whereRaw('(SELECT COUNT(*) FROM enrollments WHERE batch_id = batches.id AND status = "active") BETWEEN (max_students * 0.5) AND (max_students * 0.9)')->get(),
            'full' => Batch::whereRaw('(SELECT COUNT(*) FROM enrollments WHERE batch_id = batches.id AND status = "active") >= (max_students * 0.9)')->get(),
        ];

        return view('owner.health.batches.capacity', compact('capacity'));
    }

    public function timetable()
    {
        $timetableAnalysis = [
            'clash_alerts' => $this->getTimetableClashes(),
            'idle_slots' => $this->getIdleSlots(),
            'teacher_utilization' => $this->getTeacherUtilization(),
        ];

        return view('owner.health.batches.timetable', compact('timetableAnalysis'));
    }

    public function batchComparison()
    {
        $comparison = Batch::with(['enrollments' => function ($q) {
            $q->where('status', 'active');
        }])->get()->map(function ($batch) {
            return [
                'batch' => $batch,
                'revenue_per_student' => $this->getRevenuePerStudent($batch),
                'attendance_rate' => $this->getBatchAttendanceRate($batch),
                'completion_rate' => $this->getBatchCompletionRate($batch),
                'performance_score' => $this->getBatchPerformanceScore($batch),
            ];
        })->sortByDesc('performance_score');

        return view('owner.health.batches.comparison', compact('comparison'));
    }

    /**
     * 5. TEACHERS - Reduce dependency risk
     */
    public function teacherOverview()
    {
        $teachers = User::role('teacher')->with('teachingBatches')->get();

        $teacherData = $teachers->map(function ($teacher) {
            $batches = $teacher->teachingBatches;
            $studentCount = $batches->sum(function ($batch) {
                return $batch->enrollments()->where('status', 'active')->count();
            });
            
            $revenueContribution = $this->getTeacherRevenueContribution($teacher);

            return [
                'teacher' => $teacher,
                'classes_handled' => $batches->count(),
                'students_count' => $studentCount,
                'revenue_contribution' => $revenueContribution,
                'dependency_index' => $this->getTeacherDependencyIndex($teacher),
            ];
        })->sortByDesc('dependency_index');

        return view('owner.health.teachers.overview', compact('teacherData'));
    }

    public function teacherDependency()
    {
        $dependencyAnalysis = [
            'high_dependency' => $this->getHighDependencyTeachers(),
            'revenue_concentration' => $this->getRevenueConcentrationByTeacher(),
            'batch_dependency' => $this->getBatchDependencyAnalysis(),
        ];

        return view('owner.health.teachers.dependency', compact('dependencyAnalysis'));
    }

    public function teacherEffectiveness()
    {
        $effectiveness = User::role('teacher')->get()->map(function ($teacher) {
            return [
                'teacher' => $teacher,
                'attendance_impact' => $this->getTeacherAttendanceImpact($teacher),
                'student_improvement' => $this->getStudentImprovementTrend($teacher),
                'retention_rate' => $this->getTeacherRetentionRate($teacher),
            ];
        });

        return view('owner.health.teachers.effectiveness', compact('effectiveness'));
    }

    public function teacherRiskAlerts()
    {
        $alerts = [
            'over_dependency' => $this->getOverDependencyAlerts(),
            'burnout_indicators' => $this->getBurnoutIndicators(),
            'performance_decline' => $this->getPerformanceDeclineAlerts(),
        ];

        return view('owner.health.teachers.risk-alerts', compact('alerts'));
    }

    public function contentCoverage()
    {
        $coverage = User::role('teacher')->get()->map(function ($teacher) {
            return [
                'teacher' => $teacher,
                'syllabus_depth' => $this->getSyllabusDepth($teacher),
                'reusability_score' => $this->getContentReusabilityScore($teacher),
                'content_quality' => $this->getContentQualityScore($teacher),
            ];
        });

        return view('owner.health.teachers.content-coverage', compact('coverage'));
    }

    // Helper methods for calculations
    protected function getOverdueBuckets(): array
    {
        $now = now();
        
        return [
            '0_7_days' => FeeRecord::where('status', 'pending')
                ->whereBetween('due_date', [$now->copy()->subDays(7), $now])
                ->sum('amount'),
            '8_30_days' => FeeRecord::where('status', 'pending')
                ->whereBetween('due_date', [$now->copy()->subDays(30), $now->copy()->subDays(8)])
                ->sum('amount'),
            '30_plus_days' => FeeRecord::where('status', 'pending')
                ->where('due_date', '<', $now->copy()->subDays(30))
                ->sum('amount'),
        ];
    }

    protected function getRevenueForecast(int $days): array
    {
        $endDate = now()->addDays($days);
        
        $upcomingDues = FeeRecord::where('status', 'pending')
            ->whereBetween('due_date', [now(), $endDate])
            ->sum('amount');
        
        $historicalRate = $this->getHistoricalCollectionRate();
        
        return [
            'total_due' => $upcomingDues,
            'expected_collection' => $upcomingDues * ($historicalRate / 100),
            'confidence_level' => $historicalRate,
        ];
    }

    protected function calculateRiskScore(Student $student, float $overdueAmount, int $daysPastDue): float
    {
        $score = 0;
        
        // Amount factor (0-40 points)
        $score += min(40, $overdueAmount / 1000);
        
        // Days factor (0-30 points)
        $score += min(30, $daysPastDue / 2);
        
        // Attendance factor (0-30 points)
        $attendance = $student->getAttendancePercentage();
        $score += max(0, 30 - ($attendance * 0.3));
        
        return round($score, 1);
    }

    protected function getAutoFollowupStatus(Student $student): string
    {
        // Check if automated follow-up has been sent
        // This would integrate with your communication system
        return 'Pending'; // Placeholder
    }

    protected function calculateDiscountImpact(): float
    {
        $totalRevenue = FeeRecord::where('status', 'paid')->sum('paid_amount');
        $totalDiscounts = FeeRecord::sum('discount_amount');
        
        return $totalRevenue > 0 ? ($totalDiscounts / $totalRevenue) * 100 : 0;
    }

    protected function getAtRiskStudentsCount(): int
    {
        return Student::whereHas('attendances', function ($q) {
            $q->whereMonth('date', now()->month);
        })->get()->filter(function ($student) {
            $attendances = $student->attendances()->whereMonth('date', now()->month)->get();
            if ($attendances->count() == 0) return false;
            
            $presentCount = $attendances->where('status', 'present')->count();
            $attendancePercentage = ($presentCount / $attendances->count()) * 100;
            
            return $attendancePercentage < 75;
        })->count();
    }

    protected function calculateChurnRiskScore(Student $student): float
    {
        $score = 0;
        
        // Attendance factor
        $attendance = $student->getAttendancePercentage();
        $score += max(0, 100 - $attendance);
        
        // Fee status factor
        if ($student->feeRecords()->where('status', 'pending')->exists()) {
            $score += 20;
        }
        
        // Engagement factor (assignments, tests)
        $recentEngagement = $student->assignmentSubmissions()
            ->where('created_at', '>=', now()->subDays(30))
            ->count();
        
        if ($recentEngagement == 0) {
            $score += 15;
        }
        
        return round($score, 1);
    }

    protected function getLastActionTaken(Student $student): string
    {
        // This would check communication logs, follow-ups, etc.
        return 'No recent action'; // Placeholder
    }

    protected function getBatchWiseAttendanceTrends(): array
    {
        return Batch::with(['attendances' => function ($q) {
            $q->whereMonth('date', now()->month);
        }])->get()->map(function ($batch) {
            $attendances = $batch->attendances;
            $avgAttendance = 0;
            if ($attendances->count() > 0) {
                $presentCount = $attendances->where('status', 'present')->count();
                $avgAttendance = ($presentCount / $attendances->count()) * 100;
            }
            return [
                'batch' => $batch,
                'average_attendance' => round($avgAttendance, 1),
                'trend' => $this->getAttendanceTrend($batch),
            ];
        })->toArray();
    }

    protected function getStudentWiseAttendanceTrends(): array
    {
        return Student::whereHas('attendances', function ($q) {
            $q->whereMonth('date', now()->month);
        })->with(['attendances' => function ($q) {
            $q->whereMonth('date', now()->month);
        }])->take(10)->get()->map(function ($student) {
            return [
                'student' => $student,
                'attendance_percentage' => $student->getAttendancePercentage(),
                'trend' => $this->getStudentAttendanceTrend($student),
            ];
        })->toArray();
    }

    protected function getAttendanceDropPatterns(): array
    {
        // Analyze patterns in attendance drops
        return []; // Placeholder for complex analysis
    }

    protected function getImprovementTrends(): array
    {
        // Analyze student improvement over time
        return []; // Placeholder
    }

    protected function getStagnationAlerts(): array
    {
        // Identify students showing no improvement
        return []; // Placeholder
    }

    protected function getSubjectPerformance(): array
    {
        // Subject-wise performance analysis
        return []; // Placeholder
    }

    protected function getStudentCommunicationLog(Student $student): array
    {
        // Get communication history for student
        return []; // Placeholder
    }

    protected function getBatchChurnRisk(Batch $batch): float
    {
        $students = $batch->enrollments()->where('status', 'active')->with('student')->get();
        $atRiskCount = $students->filter(function ($enrollment) {
            return $enrollment->student->getAttendancePercentage() < 75;
        })->count();
        
        return $students->count() > 0 ? ($atRiskCount / $students->count()) * 100 : 0;
    }

    protected function getBatchHealthStatus(float $utilization): string
    {
        if ($utilization >= 80) return 'excellent';
        if ($utilization >= 60) return 'good';
        if ($utilization >= 40) return 'warning';
        return 'critical';
    }

    protected function getTimetableClashes(): array
    {
        // Analyze timetable for conflicts
        return []; // Placeholder
    }

    protected function getIdleSlots(): array
    {
        // Find unused time slots
        return []; // Placeholder
    }

    protected function getTeacherUtilization(): array
    {
        return User::role('teacher')->get()->map(function ($teacher) {
            $totalSlots = 40; // Assuming 40 slots per week
            $usedSlots = $teacher->teachingBatches()->count() * 5; // 5 slots per batch
            
            return [
                'teacher' => $teacher,
                'utilization' => $totalSlots > 0 ? ($usedSlots / $totalSlots) * 100 : 0,
            ];
        })->toArray();
    }

    protected function getRevenuePerStudent(Batch $batch): float
    {
        $students = $batch->enrollments()->where('status', 'active')->count();
        $revenue = $batch->enrollments()->with('student.feeRecords')->get()->sum(function ($enrollment) {
            return $enrollment->student->feeRecords()
                ->where('status', 'paid')
                ->whereMonth('created_at', now()->month)
                ->sum('paid_amount');
        });
        
        return $students > 0 ? $revenue / $students : 0;
    }

    protected function getBatchAttendanceRate(Batch $batch): float
    {
        $attendances = $batch->attendances()
            ->whereMonth('date', now()->month)
            ->get();
            
        if ($attendances->count() == 0) return 0;
        
        $presentCount = $attendances->where('status', 'present')->count();
        return ($presentCount / $attendances->count()) * 100;
    }

    protected function getBatchCompletionRate(Batch $batch): float
    {
        // Calculate syllabus completion rate
        return 75; // Placeholder
    }

    protected function getBatchPerformanceScore(Batch $batch): float
    {
        $utilization = $batch->max_students > 0 ? 
            ($batch->enrollments()->where('status', 'active')->count() / $batch->max_students) * 100 : 0;
        $attendance = $this->getBatchAttendanceRate($batch);
        $completion = $this->getBatchCompletionRate($batch);
        
        return ($utilization * 0.4) + ($attendance * 0.3) + ($completion * 0.3);
    }

    protected function getTeacherRevenueContribution(User $teacher): float
    {
        return $teacher->teachingBatches->sum(function ($batch) {
            return $batch->enrollments()->with('student.feeRecords')->get()->sum(function ($enrollment) {
                return $enrollment->student->feeRecords()
                    ->where('status', 'paid')
                    ->whereMonth('created_at', now()->month)
                    ->sum('paid_amount');
            });
        });
    }

    protected function getTeacherDependencyIndex(User $teacher): float
    {
        $totalRevenue = FeeRecord::where('status', 'paid')
            ->whereMonth('created_at', now()->month)
            ->sum('paid_amount');
        
        $teacherRevenue = $this->getTeacherRevenueContribution($teacher);
        
        return $totalRevenue > 0 ? ($teacherRevenue / $totalRevenue) * 100 : 0;
    }

    protected function getHighDependencyTeachers(): array
    {
        return User::role('teacher')->get()->filter(function ($teacher) {
            return $this->getTeacherDependencyIndex($teacher) > 25; // More than 25% dependency
        })->values()->toArray();
    }

    protected function getRevenueConcentrationByTeacher(): array
    {
        return User::role('teacher')->get()->map(function ($teacher) {
            return [
                'teacher' => $teacher,
                'revenue_percentage' => $this->getTeacherDependencyIndex($teacher),
            ];
        })->sortByDesc('revenue_percentage')->toArray();
    }

    protected function getBatchDependencyAnalysis(): array
    {
        return Batch::with('teacher')->get()->map(function ($batch) {
            return [
                'batch' => $batch,
                'teacher' => $batch->teacher,
                'backup_teachers' => $this->getBatchBackupTeachers($batch),
                'dependency_risk' => $this->getBatchDependencyRisk($batch),
            ];
        })->toArray();
    }

    protected function getBatchBackupTeachers(Batch $batch): int
    {
        // Count teachers who can handle this batch
        return User::role('teacher')->where('id', '!=', $batch->teacher_id)->count();
    }

    protected function getBatchDependencyRisk(Batch $batch): string
    {
        $backupCount = $this->getBatchBackupTeachers($batch);
        
        if ($backupCount == 0) return 'critical';
        if ($backupCount <= 2) return 'high';
        return 'low';
    }

    protected function getTeacherAttendanceImpact(User $teacher): float
    {
        // Calculate how teacher affects student attendance
        return 85; // Placeholder
    }

    protected function getStudentImprovementTrend(User $teacher): float
    {
        // Calculate student improvement under this teacher
        return 15; // Placeholder
    }

    protected function getTeacherRetentionRate(User $teacher): float
    {
        // Calculate student retention rate for this teacher
        return 92; // Placeholder
    }

    protected function getOverDependencyAlerts(): array
    {
        return $this->getHighDependencyTeachers();
    }

    protected function getBurnoutIndicators(): array
    {
        return User::role('teacher')->get()->filter(function ($teacher) {
            $batchCount = $teacher->teachingBatches()->count();
            return $batchCount > 8; // More than 8 batches might indicate burnout risk
        })->map(function ($teacher) {
            return [
                'teacher' => $teacher,
                'batch_count' => $teacher->teachingBatches()->count(),
                'workload_score' => $this->calculateWorkloadScore($teacher),
            ];
        })->values()->toArray();
    }

    protected function getPerformanceDeclineAlerts(): array
    {
        // Identify teachers with declining performance
        return []; // Placeholder
    }

    protected function getSyllabusDepth(User $teacher): float
    {
        // Calculate syllabus coverage depth
        return 78; // Placeholder
    }

    protected function getContentReusabilityScore(User $teacher): float
    {
        // Calculate how reusable teacher's content is
        return 65; // Placeholder
    }

    protected function getContentQualityScore(User $teacher): float
    {
        // Calculate content quality based on student feedback
        return 82; // Placeholder
    }

    protected function calculateWorkloadScore(User $teacher): float
    {
        $batchCount = $teacher->teachingBatches()->count();
        $studentCount = $teacher->teachingBatches->sum(function ($batch) {
            return $batch->enrollments()->where('status', 'active')->count();
        });
        
        return ($batchCount * 10) + ($studentCount * 0.5);
    }

    protected function getHistoricalCollectionRate(): float
    {
        $lastThreeMonths = FeeRecord::where('created_at', '>=', now()->subMonths(3))
            ->where('status', '!=', 'pending')
            ->get();
        
        $totalBilled = $lastThreeMonths->sum('amount');
        $totalCollected = $lastThreeMonths->where('status', 'paid')->sum('paid_amount');
        
        return $totalBilled > 0 ? ($totalCollected / $totalBilled) * 100 : 85;
    }

    protected function getAttendanceTrend(Batch $batch): string
    {
        // Calculate if attendance is improving, declining, or stable
        return 'stable'; // Placeholder
    }

    protected function getStudentAttendanceTrend(Student $student): string
    {
        // Calculate student's attendance trend
        return 'improving'; // Placeholder
    }

    /**
     * 6. ENQUIRIES & ADMISSIONS - Growth visibility
     */
    public function leadsInbox()
    {
        $leads = Lead::with(['assignedTo', 'branch'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $summary = [
            'total_leads' => Lead::count(),
            'new_leads' => Lead::where('status', 'new')->count(),
            'contacted_leads' => Lead::where('status', 'contacted')->count(),
            'converted_leads' => Lead::where('status', 'converted')->count(),
        ];

        return view('owner.health.enquiries.leads-inbox', compact('leads', 'summary'));
    }

    public function conversionFunnel()
    {
        $funnelData = $this->leadAnalytics->getConversionFunnel(auth()->user()->branch_id ?? 1);
        
        return view('owner.health.enquiries.conversion-funnel', compact('funnelData'));
    }

    public function counsellorPerformance()
    {
        $counsellors = User::role('counsellor')->orWhere('role', 'admin')->get();
        
        $performance = $counsellors->map(function ($counsellor) {
            $leads = Lead::where('assigned_to', $counsellor->id)->get();
            $converted = $leads->where('status', 'converted')->count();
            $total = $leads->count();
            
            return [
                'counsellor' => $counsellor,
                'total_leads' => $total,
                'converted_leads' => $converted,
                'conversion_rate' => $total > 0 ? ($converted / $total) * 100 : 0,
                'revenue_generated' => $this->getCounsellorRevenue($counsellor),
            ];
        })->sortByDesc('conversion_rate');

        return view('owner.health.enquiries.counsellor-performance', compact('performance'));
    }

    public function sourceROI()
    {
        $sources = Lead::select('source', DB::raw('COUNT(*) as total_leads'), 
                              DB::raw('SUM(CASE WHEN status = "converted" THEN 1 ELSE 0 END) as converted_leads'))
                      ->groupBy('source')
                      ->get();

        $sourceROI = $sources->map(function ($source) {
            $conversionRate = $source->total_leads > 0 ? 
                ($source->converted_leads / $source->total_leads) * 100 : 0;
            
            return [
                'source' => $source->source,
                'total_leads' => $source->total_leads,
                'converted_leads' => $source->converted_leads,
                'conversion_rate' => round($conversionRate, 1),
                'estimated_cost' => $this->getSourceCost($source->source),
                'revenue_generated' => $this->getSourceRevenue($source->source),
            ];
        })->sortByDesc('conversion_rate');

        return view('owner.health.enquiries.source-roi', compact('sourceROI'));
    }

    /**
     * 7. COMMUNICATION - Controlled, logged communication
     */
    public function broadcasts()
    {
        $broadcasts = Announcement::with(['approvals'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('owner.health.communication.broadcasts', compact('broadcasts'));
    }

    public function automatedMessages()
    {
        $automatedMessages = [
            'fee_reminders' => $this->getAutomatedMessageStats('fee_reminder'),
            'attendance_alerts' => $this->getAutomatedMessageStats('attendance_alert'),
            'welcome_messages' => $this->getAutomatedMessageStats('welcome'),
        ];

        return view('owner.health.communication.automated-messages', compact('automatedMessages'));
    }

    public function parentCommunicationLog()
    {
        $communications = Message::with(['recipients'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('owner.health.communication.parent-communication-log', compact('communications'));
    }

    public function escalations()
    {
        $escalations = [
            'unresolved_issues' => $this->getUnresolvedIssues(),
            'ageing_alerts' => $this->getAgeingAlerts(),
            'pending_responses' => $this->getPendingResponses(),
        ];

        return view('owner.health.communication.escalations', compact('escalations'));
    }

    /**
     * 8. REPORTS & ANALYTICS - Monthly/quarterly review
     */
    public function monthlyBusinessReport()
    {
        $currentMonth = Carbon::now()->startOfMonth();
        
        $report = [
            'revenue' => $this->getMonthlyRevenueReport($currentMonth),
            'churn' => $this->getMonthlyChurnReport($currentMonth),
            'collections' => $this->getMonthlyCollectionsReport($currentMonth),
            'growth_metrics' => $this->getMonthlyGrowthMetrics($currentMonth),
        ];

        return view('owner.health.reports.monthly-business', compact('report'));
    }

    public function batchPerformanceReport()
    {
        $batches = Batch::with(['enrollments', 'teacher'])->get();
        
        $performance = $batches->map(function ($batch) {
            return [
                'batch' => $batch,
                'utilization' => $this->getBatchUtilization($batch),
                'attendance_rate' => $this->getBatchAttendanceRate($batch),
                'revenue_per_student' => $this->getRevenuePerStudent($batch),
                'teacher_effectiveness' => $this->getTeacherEffectivenessForBatch($batch),
            ];
        })->sortByDesc('utilization');

        return view('owner.health.reports.batch-performance', compact('performance'));
    }

    public function teacherPerformanceReport()
    {
        $teachers = User::role('teacher')->with('teachingBatches')->get();
        
        $performance = $teachers->map(function ($teacher) {
            return [
                'teacher' => $teacher,
                'student_count' => $this->getTeacherStudentCount($teacher),
                'attendance_impact' => $this->getTeacherAttendanceImpact($teacher),
                'revenue_contribution' => $this->getTeacherRevenueContribution($teacher),
                'retention_rate' => $this->getTeacherRetentionRate($teacher),
            ];
        })->sortByDesc('revenue_contribution');

        return view('owner.health.reports.teacher-performance', compact('performance'));
    }

    public function studentProgressReport()
    {
        $progress = [
            'overall_improvement' => $this->getOverallImprovementTrend(),
            'subject_wise_progress' => $this->getSubjectWiseProgress(),
            'at_risk_students' => $this->getAtRiskStudentsDetailed(),
            'top_performers' => $this->getTopPerformers(),
        ];

        return view('owner.health.reports.student-progress', compact('progress'));
    }

    public function customExports()
    {
        $exportOptions = [
            'student_data' => 'Complete student database with performance metrics',
            'financial_summary' => 'Revenue, collections, and pending dues report',
            'attendance_analytics' => 'Detailed attendance patterns and trends',
            'teacher_analytics' => 'Teacher performance and dependency analysis',
            'batch_utilization' => 'Batch capacity and utilization report',
        ];

        return view('owner.health.reports.custom-exports', compact('exportOptions'));
    }

    /**
     * 9. SETTINGS & CONTROL - Ownership & governance
     */
    public function instituteSettings()
    {
        $settings = [
            'fee_rules' => $this->getFeeRules(),
            'attendance_rules' => $this->getAttendanceRules(),
            'academic_calendar' => $this->getAcademicCalendar(),
        ];

        return view('owner.health.settings.institute-settings', compact('settings'));
    }

    public function rolesPermissions()
    {
        $roles = [
            'admin' => $this->getRolePermissions('admin'),
            'counsellor' => $this->getRolePermissions('counsellor'),
            'teacher' => $this->getRolePermissions('teacher'),
        ];

        return view('owner.health.settings.roles-permissions', compact('roles'));
    }

    public function automationRules()
    {
        $rules = [
            'fee_reminders' => $this->getAutomationRule('fee_reminders'),
            'attendance_alerts' => $this->getAutomationRule('attendance_alerts'),
            'escalation_logic' => $this->getAutomationRule('escalation_logic'),
        ];

        return view('owner.health.settings.automation-rules', compact('rules'));
    }

    public function integrations()
    {
        $integrations = [
            'payment_gateway' => $this->getIntegrationStatus('payment'),
            'sms_whatsapp' => $this->getIntegrationStatus('communication'),
            'email_service' => $this->getIntegrationStatus('email'),
        ];

        return view('owner.health.settings.integrations', compact('integrations'));
    }

    /**
     * 10. AUDIT & HISTORY - Trust & accountability
     */
    public function activityLog()
    {
        // This would integrate with your audit logging system
        $activities = collect([
            ['user' => 'Admin User', 'action' => 'Updated fee structure', 'timestamp' => now()->subHours(2)],
            ['user' => 'Teacher A', 'action' => 'Marked attendance for Batch B', 'timestamp' => now()->subHours(4)],
        ]);

        return view('owner.health.audit.activity-log', compact('activities'));
    }

    public function feeEditsHistory()
    {
        $feeEdits = FeeRecord::whereNotNull('updated_at')
            ->where('updated_at', '!=', DB::raw('created_at'))
            ->with(['student', 'updatedBy'])
            ->orderBy('updated_at', 'desc')
            ->paginate(20);

        return view('owner.health.audit.fee-edits-history', compact('feeEdits'));
    }

    public function discountApprovalTrail()
    {
        $discountApprovals = FeeRecord::whereNotNull('discount_amount')
            ->where('discount_amount', '>', 0)
            ->with(['student', 'approvedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('owner.health.audit.discount-approval-trail', compact('discountApprovals'));
    }

    public function dataChangesLog()
    {
        // This would show all critical data changes
        $changes = collect([
            ['table' => 'students', 'action' => 'UPDATE', 'user' => 'Admin', 'timestamp' => now()->subHour()],
            ['table' => 'fee_records', 'action' => 'INSERT', 'user' => 'Counsellor', 'timestamp' => now()->subHours(2)],
        ]);

        return view('owner.health.audit.data-changes-log', compact('changes'));
    }

    // Additional helper methods for the new functionality
    protected function getCounsellorRevenue(User $counsellor): float
    {
        $convertedLeads = Lead::where('assigned_to', $counsellor->id)
            ->where('status', 'converted')
            ->with('convertedStudent.feeRecords')
            ->get();

        return $convertedLeads->sum(function ($lead) {
            return $lead->convertedStudent ? 
                $lead->convertedStudent->feeRecords()->where('status', 'paid')->sum('paid_amount') : 0;
        });
    }

    protected function getSourceCost(string $source): float
    {
        // This would come from your marketing spend tracking
        $costs = [
            'google_ads' => 50000,
            'facebook_ads' => 30000,
            'referral' => 0,
            'walk_in' => 0,
            'website' => 10000,
        ];

        return $costs[$source] ?? 0;
    }

    protected function getSourceRevenue(string $source): float
    {
        $convertedLeads = Lead::where('source', $source)
            ->where('status', 'converted')
            ->with('convertedStudent.feeRecords')
            ->get();

        return $convertedLeads->sum(function ($lead) {
            return $lead->convertedStudent ? 
                $lead->convertedStudent->feeRecords()->where('status', 'paid')->sum('paid_amount') : 0;
        });
    }

    protected function getAutomatedMessageStats(string $type): array
    {
        // This would integrate with your messaging system
        return [
            'total_sent' => 150,
            'delivery_rate' => 95.5,
            'response_rate' => 12.3,
            'last_sent' => now()->subHours(2),
        ];
    }

    protected function getUnresolvedIssues(): array
    {
        return [
            'count' => 5,
            'oldest' => now()->subDays(7),
            'categories' => ['fee_disputes' => 2, 'attendance_issues' => 2, 'technical' => 1],
        ];
    }

    protected function getAgeingAlerts(): array
    {
        return [
            'overdue_7_days' => 3,
            'overdue_15_days' => 2,
            'overdue_30_days' => 1,
        ];
    }

    protected function getPendingResponses(): array
    {
        return [
            'parent_queries' => 8,
            'student_complaints' => 3,
            'fee_clarifications' => 5,
        ];
    }

    protected function getMonthlyRevenueReport(Carbon $month): array
    {
        $revenue = FeeRecord::whereMonth('created_at', $month->month)
            ->where('status', 'paid')
            ->sum('paid_amount');

        $target = 500000; // This would come from settings
        
        return [
            'actual' => $revenue,
            'target' => $target,
            'achievement' => $target > 0 ? ($revenue / $target) * 100 : 0,
        ];
    }

    protected function getMonthlyChurnReport(Carbon $month): array
    {
        $totalStudents = Student::whereMonth('created_at', '<=', $month->month)->count();
        $droppedStudents = Enrollment::whereMonth('updated_at', $month->month)
            ->where('status', 'dropped')
            ->count();

        return [
            'total_students' => $totalStudents,
            'dropped_students' => $droppedStudents,
            'churn_rate' => $totalStudents > 0 ? ($droppedStudents / $totalStudents) * 100 : 0,
        ];
    }

    protected function getMonthlyCollectionsReport(Carbon $month): array
    {
        $billed = FeeRecord::whereMonth('created_at', $month->month)->sum('amount');
        $collected = FeeRecord::whereMonth('created_at', $month->month)
            ->where('status', 'paid')
            ->sum('paid_amount');

        return [
            'billed' => $billed,
            'collected' => $collected,
            'collection_efficiency' => $billed > 0 ? ($collected / $billed) * 100 : 0,
        ];
    }

    protected function getMonthlyGrowthMetrics(Carbon $month): array
    {
        $newStudents = Student::whereMonth('created_at', $month->month)->count();
        $newLeads = Lead::whereMonth('created_at', $month->month)->count();

        return [
            'new_students' => $newStudents,
            'new_leads' => $newLeads,
            'growth_rate' => $this->calculateGrowthRate($month),
        ];
    }

    protected function getBatchUtilization(Batch $batch): float
    {
        $enrolled = $batch->enrollments()->where('status', 'active')->count();
        return $batch->max_students > 0 ? ($enrolled / $batch->max_students) * 100 : 0;
    }

    protected function getTeacherEffectivenessForBatch(Batch $batch): float
    {
        // This would be based on student performance, attendance, etc.
        return 85.5; // Placeholder
    }

    protected function getTeacherStudentCount(User $teacher): int
    {
        return $teacher->teachingBatches->sum(function ($batch) {
            return $batch->enrollments()->where('status', 'active')->count();
        });
    }

    protected function getOverallImprovementTrend(): array
    {
        // This would analyze test scores, assignment grades over time
        return [
            'trend' => 'improving',
            'percentage' => 12.5,
            'period' => 'last_3_months',
        ];
    }

    protected function getSubjectWiseProgress(): array
    {
        // This would analyze performance by subject
        return [
            'Mathematics' => ['improvement' => 15.2, 'status' => 'improving'],
            'Science' => ['improvement' => 8.7, 'status' => 'stable'],
            'English' => ['improvement' => -2.1, 'status' => 'declining'],
        ];
    }

    protected function getAtRiskStudentsDetailed(): array
    {
        return Student::with(['batches', 'feeRecords', 'attendances' => function ($q) {
            $q->whereMonth('date', now()->month);
        }])->get()->filter(function ($student) {
            $attendances = $student->attendances()->whereMonth('date', now()->month)->get();
            if ($attendances->count() == 0) return false;
            
            $presentCount = $attendances->where('status', 'present')->count();
            $attendancePercentage = ($presentCount / $attendances->count()) * 100;
            
            return $attendancePercentage < 60;
        })->take(10)->map(function ($student) {
            return [
                'student' => $student,
                'risk_factors' => $this->getStudentRiskFactors($student),
                'recommended_actions' => $this->getRecommendedActions($student),
            ];
        })->toArray();
    }

    protected function getTopPerformers(): array
    {
        // This would be based on test scores, assignment performance
        return Student::take(10)->get()->map(function ($student) {
            return [
                'student' => $student,
                'performance_score' => 92.5, // Placeholder
                'improvement_trend' => 'upward',
            ];
        })->toArray();
    }

    protected function getFeeRules(): array
    {
        return [
            'late_fee_percentage' => 5,
            'grace_period_days' => 7,
            'discount_approval_required' => true,
        ];
    }

    protected function getAttendanceRules(): array
    {
        return [
            'minimum_attendance' => 75,
            'warning_threshold' => 70,
            'critical_threshold' => 60,
        ];
    }

    protected function getAcademicCalendar(): array
    {
        return [
            'academic_year_start' => '2024-04-01',
            'academic_year_end' => '2025-03-31',
            'total_working_days' => 240,
        ];
    }

    protected function getRolePermissions(string $role): array
    {
        // This would come from your permission system
        return [
            'permissions' => ['view_students', 'edit_fees', 'mark_attendance'],
            'restrictions' => ['cannot_delete_students', 'cannot_modify_system_settings'],
        ];
    }

    protected function getAutomationRule(string $type): array
    {
        $rules = [
            'fee_reminders' => [
                'trigger' => 'due_date_minus_3_days',
                'frequency' => 'daily',
                'escalation' => 'after_7_days',
            ],
            'attendance_alerts' => [
                'trigger' => 'attendance_below_75_percent',
                'frequency' => 'weekly',
                'escalation' => 'after_2_weeks',
            ],
            'escalation_logic' => [
                'level_1' => 'counsellor',
                'level_2' => 'admin',
                'level_3' => 'owner',
            ],
        ];

        return $rules[$type] ?? [];
    }

    protected function getIntegrationStatus(string $type): array
    {
        $integrations = [
            'payment' => ['status' => 'active', 'provider' => 'Razorpay', 'last_sync' => now()->subMinutes(5)],
            'communication' => ['status' => 'active', 'provider' => 'Twilio', 'last_sync' => now()->subMinutes(10)],
            'email' => ['status' => 'active', 'provider' => 'SendGrid', 'last_sync' => now()->subMinutes(2)],
        ];

        return $integrations[$type] ?? ['status' => 'inactive'];
    }

    protected function calculateGrowthRate(Carbon $month): float
    {
        $currentMonth = Student::whereMonth('created_at', $month->month)->count();
        $previousMonth = Student::whereMonth('created_at', $month->copy()->subMonth()->month)->count();

        return $previousMonth > 0 ? (($currentMonth - $previousMonth) / $previousMonth) * 100 : 0;
    }

    protected function getStudentRiskFactors(Student $student): array
    {
        $factors = [];
        
        if ($student->getAttendancePercentage() < 60) {
            $factors[] = 'Very low attendance';
        }
        
        if ($student->feeRecords()->where('status', 'pending')->exists()) {
            $factors[] = 'Pending fee payments';
        }
        
        return $factors;
    }

    protected function getRecommendedActions(Student $student): array
    {
        $actions = [];
        
        if ($student->getAttendancePercentage() < 60) {
            $actions[] = 'Schedule parent meeting';
            $actions[] = 'Provide additional support';
        }
        
        if ($student->feeRecords()->where('status', 'pending')->exists()) {
            $actions[] = 'Follow up on fee payment';
        }
        
        return $actions;
    }
}