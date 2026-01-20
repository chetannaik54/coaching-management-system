<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\FeeRecord;
use App\Models\Attendance;
use App\Models\Test;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class OwnerPortalController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope', 'role:owner']);
    }

    // 1. Owner Dashboard
    public function dashboard()
    {
        $stats = [
            'total_students' => Student::count(),
            'active_batches' => Batch::where('status', 'active')->count(),
            'monthly_revenue' => $this->getMonthlyRevenue(),
            'pending_fees' => FeeRecord::where('status', 'pending')->sum('amount'),
            'new_admissions_week' => $this->getNewAdmissionsThisWeek(),
            'new_admissions_month' => $this->getNewAdmissionsThisMonth(),
            'attendance_trend' => $this->getAttendanceTrend(),
        ];

        $topBatches = $this->getTopPerformingBatches();
        $topTeachers = $this->getTopPerformingTeachers();
        $alerts = $this->getOwnerAlerts();

        return view('owner.dashboard', compact('stats', 'topBatches', 'topTeachers', 'alerts'));
    }

    // 2. Business Overview - Revenue Analytics
    public function revenueAnalytics()
    {
        $revenueData = $this->getRevenueAnalytics();
        $collectionSummary = $this->getCollectionSummary();

        return view('owner.business.revenue-analytics', compact('revenueData', 'collectionSummary'));
    }

    // 3. Business Overview - Collection Summary
    public function collectionSummary()
    {
        $dailyCollection = $this->getDailyCollection();
        $weeklyCollection = $this->getWeeklyCollection();
        $monthlyCollection = $this->getMonthlyCollection();

        return view('owner.business.collection-summary', compact('dailyCollection', 'weeklyCollection', 'monthlyCollection'));
    }

    // 4. Business Overview - Due Tracking
    public function dueTracking()
    {
        $dueList = FeeRecord::where('status', 'pending')
            ->with(['student'])
            ->orderBy('due_date')
            ->paginate(20);

        $agingReport = $this->getAgingReport();

        return view('owner.business.due-tracking', compact('dueList', 'agingReport'));
    }

    // 5. Branch Management - Branch List
    public function branches()
    {
        return view('owner.branches.list');
    }

    // 6. Branch Management - Performance Comparison
    public function branchPerformance()
    {
        return view('owner.branches.performance');
    }

    // 7. Branch Management - Add/Edit Branch
    public function editBranch()
    {
        return view('owner.branches.edit');
    }

    // 8. Branch Management - Admin Assignment
    public function assignAdmin()
    {
        return view('owner.branches.assign-admin');
    }

    // 9. Users & Roles - Admins
    public function admins()
    {
        $admins = User::role('admin')->paginate(20);

        return view('owner.users.admins', compact('admins'));
    }

    // 10. Users & Roles - Teachers
    public function teachers()
    {
        $teachers = User::role('teacher')->paginate(20);

        return view('owner.users.teachers', compact('teachers'));
    }

    // 11. Users & Roles - Students (View Only)
    public function students()
    {
        $students = Student::paginate(20);

        return view('owner.users.students', compact('students'));
    }

    // 12. Users & Roles - Permissions Overview
    public function permissionsOverview()
    {
        $roles = \Spatie\Permission\Models\Role::all();
        $permissions = \Spatie\Permission\Models\Permission::all();

        return view('owner.users.permissions-overview', compact('roles', 'permissions'));
    }

    // 13. Academic Insights - Batch Performance
    public function batchPerformance()
    {
        $batches = Batch::with(['students', 'teacher'])
            ->get()
            ->map(function($batch) {
                return [
                    'batch' => $batch,
                    'student_count' => $batch->students->count(),
                    'avg_attendance' => $this->getBatchAverageAttendance($batch->id),
                ];
            });

        return view('owner.academic.batch-performance', compact('batches'));
    }

    // 14. Academic Insights - Subject Performance
    public function subjectPerformance()
    {
        return view('owner.academic.subject-performance');
    }

    // 15. Academic Insights - Test Success Rate
    public function testSuccessRate()
    {
        $tests = Test::where('status', 'published')
            ->where('end_time', '<', now())
            ->with(['attempts'])
            ->get();

        return view('owner.academic.test-success-rate', compact('tests'));
    }

    // 16. Academic Insights - Dropout/Inactive Students
    public function inactiveStudents()
    {
        return view('owner.academic.inactive-students');
    }

    // 17. Fees & Payments - Collections Report
    public function collectionsReport()
    {
        $report = $this->generateCollectionsReport();

        return view('owner.fees.collections-report', compact('report'));
    }

    // 18. Fees & Payments - Pending Dues List
    public function pendingDues()
    {
        $duesList = FeeRecord::where('status', 'pending')
            ->with(['student'])
            ->orderBy('due_date')
            ->paginate(20);

        return view('owner.fees.pending-dues', compact('duesList'));
    }

    // 19. Fees & Payments - Discount Approvals
    public function discountApprovals()
    {
        return view('owner.fees.discount-approvals');
    }

    // 20. Fees & Payments - Refund Approvals
    public function refundApprovals()
    {
        return view('owner.fees.refund-approvals');
    }

    // 21. Teacher Performance - Attendance
    public function teacherAttendance()
    {
        $teachers = User::role('teacher')->get();

        return view('owner.teacher-performance.attendance', compact('teachers'));
    }

    // 22. Teacher Performance - Class Completion Rate
    public function classCompletionRate()
    {
        return view('owner.teacher-performance.class-completion');
    }

    // 23. Teacher Performance - Student Feedback
    public function studentFeedback()
    {
        return view('owner.teacher-performance.student-feedback');
    }

    // 24. Teacher Performance - Substitute Patterns
    public function substitutePatterns()
    {
        return view('owner.teacher-performance.substitute-patterns');
    }

    // 25. Admissions & Leads - New Inquiries
    public function newInquiries()
    {
        return view('owner.admissions.new-inquiries');
    }

    // 26. Admissions & Leads - Lead Pipeline
    public function leadPipeline()
    {
        return view('owner.admissions.lead-pipeline');
    }

    // 27. Admissions & Leads - Follow-up Tracking
    public function followUpTracking()
    {
        return view('owner.admissions.follow-up-tracking');
    }

    // 28. Admissions & Leads - Conversion Report
    public function conversionReport()
    {
        return view('owner.admissions.conversion-report');
    }

    // 29. Communication & Branding - Global Announcements
    public function globalAnnouncements()
    {
        return view('owner.communication.global-announcements');
    }

    // 30. Communication & Branding - Reports Summary
    public function reportsSummary()
    {
        return view('owner.communication.reports-summary');
    }

    // 31. Communication & Branding - Institute Branding
    public function instituteBranding()
    {
        return view('owner.communication.institute-branding');
    }

    // 32. Reports - Export Reports
    public function exportReports()
    {
        return view('owner.reports.export');
    }

    // 33. Reports - Student Report
    public function studentReport()
    {
        return view('owner.reports.student');
    }

    // 34. Reports - Fee Report
    public function feeReport()
    {
        return view('owner.reports.fee');
    }

    // 35. Reports - Attendance Report
    public function attendanceReport()
    {
        return view('owner.reports.attendance');
    }

    // 36. Reports - Test Analytics Report
    public function testAnalyticsReport()
    {
        return view('owner.reports.test-analytics');
    }

    // 37. System Settings - Academic Year Setup
    public function academicYearSetup()
    {
        return view('owner.settings.academic-year-setup');
    }

    // 38. System Settings - Fee Plans Templates
    public function feeTemplates()
    {
        return view('owner.settings.fee-templates');
    }

    // 39. System Settings - Payment Gateway
    public function paymentGateway()
    {
        return view('owner.settings.payment-gateway');
    }

    // 40. System Settings - SMS/WhatsApp Integration
    public function communicationIntegration()
    {
        return view('owner.settings.communication-integration');
    }

    // 41. System Settings - Audit Settings
    public function auditSettings()
    {
        return view('owner.settings.audit-settings');
    }

    // 42. Audit & Security - Login History
    public function loginHistory()
    {
        return view('owner.audit.login-history');
    }

    // 43. Audit & Security - Critical Changes Log
    public function criticalChangesLog()
    {
        return view('owner.audit.critical-changes-log');
    }

    // 44. Audit & Security - Fee Edits Approvals
    public function feeEditsApprovals()
    {
        return view('owner.audit.fee-edits-approvals');
    }

    // 45. Audit & Security - Data Backup/Export
    public function dataBackup()
    {
        return view('owner.audit.data-backup');
    }

    // Helper methods
    private function getMonthlyRevenue()
    {
        return FeeRecord::where('status', 'paid')
            ->whereMonth('paid_date', now()->month)
            ->whereYear('paid_date', now()->year)
            ->sum('paid_amount');
    }

    private function getNewAdmissionsThisWeek()
    {
        return Student::where('created_at', '>=', now()->startOfWeek())->count();
    }

    private function getNewAdmissionsThisMonth()
    {
        return Student::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
    }

    private function getAttendanceTrend()
    {
        $last7Days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $total = Attendance::where('date', $date)->count();
            $present = Attendance::where('date', $date)->where('status', 'present')->count();
            $percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;
            $last7Days->push(['date' => $date, 'percentage' => $percentage]);
        }
        return $last7Days;
    }

    private function getTopPerformingBatches()
    {
        return Batch::with(['students'])
            ->where('status', 'active')
            ->get()
            ->sortByDesc(function($batch) {
                return $batch->students->count();
            })
            ->take(5);
    }

    private function getTopPerformingTeachers()
    {
        return User::role('teacher')
            ->with(['teachingBatches'])
            ->get()
            ->sortByDesc(function($teacher) {
                return $teacher->teachingBatches->count();
            })
            ->take(5);
    }

    private function getOwnerAlerts()
    {
        $alerts = [];

        $pendingFees = FeeRecord::where('status', 'pending')->count();
        if ($pendingFees > 0) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "$pendingFees students have pending fees",
                'action' => 'View Dues',
                'route' => 'owner.fees.pending-dues'
            ];
        }

        $lowAttendance = Attendance::where('date', now()->toDateString())
            ->where('status', 'absent')
            ->count();
        if ($lowAttendance > 0) {
            $alerts[] = [
                'type' => 'info',
                'message' => "$lowAttendance absences recorded today",
                'action' => 'View Details',
                'route' => 'owner.academic.batch-performance'
            ];
        }

        return $alerts;
    }

    private function getRevenueAnalytics()
    {
        return collect();
    }

    private function getCollectionSummary()
    {
        return [
            'total_collected' => FeeRecord::where('status', 'paid')->sum('paid_amount'),
            'total_pending' => FeeRecord::where('status', 'pending')->sum('amount'),
            'total_overdue' => FeeRecord::where('status', 'overdue')->sum('amount'),
        ];
    }

    private function getDailyCollection()
    {
        return FeeRecord::where('status', 'paid')
            ->where('paid_date', now()->toDateString())
            ->sum('paid_amount');
    }

    private function getWeeklyCollection()
    {
        return FeeRecord::where('status', 'paid')
            ->where('paid_date', '>=', now()->startOfWeek())
            ->sum('paid_amount');
    }

    private function getMonthlyCollection()
    {
        return FeeRecord::where('status', 'paid')
            ->whereMonth('paid_date', now()->month)
            ->sum('paid_amount');
    }

    private function getAgingReport()
    {
        return [
            'current' => FeeRecord::where('status', 'pending')
                ->where('due_date', '>=', now()->toDateString())
                ->count(),
            '30_days' => FeeRecord::where('status', 'pending')
                ->where('due_date', '<', now()->toDateString())
                ->where('due_date', '>=', now()->subDays(30)->toDateString())
                ->count(),
            '60_days' => FeeRecord::where('status', 'pending')
                ->where('due_date', '<', now()->subDays(30)->toDateString())
                ->where('due_date', '>=', now()->subDays(60)->toDateString())
                ->count(),
            'over_60_days' => FeeRecord::where('status', 'pending')
                ->where('due_date', '<', now()->subDays(60)->toDateString())
                ->count(),
        ];
    }

    private function generateCollectionsReport()
    {
        return [];
    }

    private function getBatchAverageAttendance($batchId)
    {
        $total = Attendance::where('batch_id', $batchId)->count();
        $present = Attendance::where('batch_id', $batchId)->where('status', 'present')->count();
        return $total > 0 ? round(($present / $total) * 100, 2) : 0;
    }
}