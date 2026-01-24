<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\FeeRecord;
use App\Models\Assignment;
use App\Models\Test;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AdminPortalController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope', 'role:admin|owner']);
    }

    // 1. Dashboard
    public function dashboard()
    {
        $stats = [
            'total_students' => Student::count(),
            'total_teachers' => User::role('teacher')->count(),
            'total_batches' => Batch::count(),
            'total_staff' => User::whereHas('roles', function($q) { $q->whereIn('name', ['admin', 'staff']); })->count(),
            'pending_fees' => FeeRecord::where('status', 'pending')->sum('amount'),
            'collected_fees' => FeeRecord::where('status', 'paid')->sum('paid_amount'),
            'today_classes' => $this->getTodaysClassesCount(),
            'attendance_percentage' => $this->getAttendancePercentage(),
        ];

        $recentActivities = $this->getRecentActivities();
        $alerts = $this->getAlerts();

        return view('admin.dashboard', compact('stats', 'recentActivities', 'alerts'));
    }

    // 2. User Management - Students
    public function students()
    {
        $students = Student::with(['batches'])
            ->paginate(20);

        return view('admin.users.students', compact('students'));
    }

    // 3. User Management - Teachers
    public function teachers()
    {
        $teachers = User::role('teacher')
            ->with(['batches'])
            ->paginate(20);

        return view('admin.users.teachers', compact('teachers'));
    }

    // 4. User Management - Roles & Permissions
    public function rolesPermissions()
    {
        $roles = \Spatie\Permission\Models\Role::all();
        $permissions = \Spatie\Permission\Models\Permission::all();

        return view('admin.users.roles-permissions', compact('roles', 'permissions'));
    }

    // 5. Academic Management - Courses
    public function courses()
    {
        return view('admin.academic.courses');
    }

    // 6. Academic Management - Subjects
    public function subjects()
    {
        return view('admin.academic.subjects');
    }

    // 7. Academic Management - Batches
    public function batches()
    {
        $batches = Batch::with(['teacher', 'students', 'branch'])
            ->paginate(20);

        return view('admin.academic.batches', compact('batches'));
    }

    // 8. Academic Management - Batch Timetable
    public function batchTimetable()
    {
        $batches = Batch::with(['teacher'])
            ->get();

        return view('admin.academic.batch-timetable', compact('batches'));
    }

    // 9. Academic Management - Assign Teachers
    public function assignTeachers()
    {
        $batches = Batch::with(['teacher'])->get();
        $teachers = User::role('teacher')->get();

        return view('admin.academic.assign-teachers', compact('batches', 'teachers'));
    }

    // 10. Attendance - Student Attendance
    public function studentAttendance()
    {
        $batches = Batch::with(['students'])->get();
        $attendanceRecords = Attendance::with(['student', 'batch'])
            ->orderBy('date', 'desc')
            ->paginate(20);

        return view('admin.attendance.student-attendance', compact('batches', 'attendanceRecords'));
    }

    // 11. Attendance - Teacher Attendance
    public function teacherAttendance()
    {
        return view('admin.attendance.teacher-attendance');
    }

    // 12. Attendance - Reports
    public function attendanceReports()
    {
        return view('admin.attendance.reports');
    }

    // 13. Attendance - Manual Corrections
    public function attendanceCorrections()
    {
        return view('admin.attendance.corrections');
    }

    // 14. Assignments & Tests - Assignments
    public function assignments()
    {
        $assignments = Assignment::with(['batch', 'teacher', 'submissions'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.assignments.index', compact('assignments'));
    }

    // 15. Assignments & Tests - Tests
    public function tests()
    {
        $tests = Test::with(['batch', 'teacher', 'attempts'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.tests.index', compact('tests'));
    }

    // 16. Assignments & Tests - Results Publishing
    public function resultsPublishing()
    {
        return view('admin.tests.results-publishing');
    }

    // 17. Content - Study Materials
    public function studyMaterials()
    {
        return view('admin.content.study-materials');
    }

    // 18. Fees & Payments - Fee Plans
    public function feePlans()
    {
        return view('admin.fees.fee-plans');
    }

    // 19. Fees & Payments - Fee Collection
    public function feeCollection()
    {
        $feeRecords = FeeRecord::with(['student'])
            ->orderBy('due_date', 'desc')
            ->paginate(20);

        $stats = [
            'total_due' => FeeRecord::where('status', 'pending')->sum('amount'),
            'total_collected' => FeeRecord::where('status', 'paid')->sum('paid_amount'),
            'overdue' => FeeRecord::where('status', 'overdue')->sum('amount'),
        ];

        return view('admin.fees.fee-collection', compact('feeRecords', 'stats'));
    }

    // 20. Fees & Payments - Discounts
    public function discounts()
    {
        return view('admin.fees.discounts');
    }

    // 21. Fees & Payments - Receipts
    public function receipts()
    {
        return view('admin.fees.receipts');
    }

    // 22. Communication - Announcements
    public function announcements()
    {
        return view('admin.communication.announcements');
    }

    // 23. Communication - Notifications
    public function notificationTemplates()
    {
        return view('admin.communication.notification-templates');
    }

    // 24. Reports & Analytics - Attendance Reports
    public function reportAttendance()
    {
        return view('admin.reports.attendance');
    }

    // 25. Reports & Analytics - Fee Reports
    public function reportFees()
    {
        return view('admin.reports.fees');
    }

    // 26. Reports & Analytics - Test Performance
    public function reportTestPerformance(Request $request)
    {
        $testAnalyticsService = new \App\Services\TestAnalyticsService();
        
        $filters = [
            'test_id' => $request->get('test_id', 'all'),
            'batch_id' => $request->get('batch_id', 'all'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        $analytics = $testAnalyticsService->getTestPerformanceAnalytics($filters);
        
        // Get available tests and batches for filters
        $testsQuery = Test::with('batch');
        $batchesQuery = Batch::query();
        
        // Apply branch scope for non-owners
        if (!auth()->user()->hasRole('owner')) {
            $testsQuery->whereHas('batch', function ($q) {
                $q->where('branch_id', auth()->user()->branch_id);
            });
            $batchesQuery->where('branch_id', auth()->user()->branch_id);
        }
        
        $tests = $testsQuery->orderBy('created_at', 'desc')->get();
        $batches = $batchesQuery->where('status', 'active')->orderBy('name')->get();

        return view('admin.reports.test-performance', compact('analytics', 'tests', 'batches', 'filters'));
    }

    // 27. Reports & Analytics - Student Engagement
    public function reportEngagement()
    {
        return view('admin.reports.engagement');
    }

    // 28. Settings - Institute Profile
    public function instituteProfile()
    {
        return view('admin.settings.institute-profile');
    }

    // 29. Settings - Branches
    public function branches()
    {
        return view('admin.settings.branches');
    }

    // 30. Settings - Academic Year
    public function academicYear()
    {
        return view('admin.settings.academic-year');
    }

    // 31. Settings - Holidays
    public function holidays()
    {
        return view('admin.settings.holidays');
    }

    // 32. Settings - Working Hours
    public function workingHours()
    {
        return view('admin.settings.working-hours');
    }

    // 33. Settings - Theme & Branding
    public function themeBranding()
    {
        return view('admin.settings.theme-branding');
    }

    // 34. Settings - Integrations
    public function integrations()
    {
        return view('admin.settings.integrations');
    }

    // 35. Support - Helpdesk
    public function helpdesk()
    {
        return view('admin.support.helpdesk');
    }

    // 36. Audit Logs
    public function auditLogs()
    {
        return view('admin.audit.logs');
    }

    // Helper methods
    private function getTodaysClassesCount()
    {
        $today = Carbon::today();
        $dayName = strtolower($today->format('l'));
        
        return Batch::where('status', 'active')
            ->get()
            ->filter(function($batch) use ($dayName) {
                $daysOfWeek = is_string($batch->days_of_week) 
                    ? explode(',', $batch->days_of_week) 
                    : $batch->days_of_week;
                return in_array($dayName, $daysOfWeek);
            })
            ->count();
    }

    private function getAttendancePercentage()
    {
        $today = Carbon::today();
        $totalAttendance = Attendance::where('date', $today)->count();
        $presentCount = Attendance::where('date', $today)
            ->where('status', 'present')
            ->count();

        return $totalAttendance > 0 ? round(($presentCount / $totalAttendance) * 100, 2) : 0;
    }

    private function getRecentActivities()
    {
        return collect([
            ['type' => 'student_enrolled', 'message' => 'New student enrolled', 'time' => '2 hours ago'],
            ['type' => 'fee_collected', 'message' => 'Fee collected from student', 'time' => '1 hour ago'],
            ['type' => 'test_created', 'message' => 'New test created', 'time' => '30 minutes ago'],
        ]);
    }

    private function getAlerts()
    {
        $alerts = [];

        // Pending fees alert
        $pendingFees = FeeRecord::where('status', 'pending')->count();
        if ($pendingFees > 0) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "$pendingFees students have pending fees",
                'action' => 'View Fees',
                'route' => 'admin.fees.collection'
            ];
        }

        // Overdue fees alert
        $overdueFees = FeeRecord::where('status', 'overdue')->count();
        if ($overdueFees > 0) {
            $alerts[] = [
                'type' => 'danger',
                'message' => "$overdueFees students have overdue fees",
                'action' => 'View Overdue',
                'route' => 'admin.fees.collection'
            ];
        }

        return $alerts;
    }
}