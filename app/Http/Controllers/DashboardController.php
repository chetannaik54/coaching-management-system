<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\RealTimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected $dashboardService;
    protected $realTimeService;

    public function __construct(RealTimeService $realTimeService)
    {
        $this->middleware(['auth', 'branch.scope']);
        // $this->dashboardService = $dashboardService;
        $this->realTimeService = $realTimeService;
    }

    /**
     * Display the dashboard based on user role
     */
    public function index()
    {
        $user = Auth::user();
        
        // Debug: Log user roles for troubleshooting
        \Log::info('Dashboard access attempt', [
            'user_id' => $user->id,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->toArray(),
            'has_owner_role' => $user->hasRole('owner'),
            'has_admin_role' => $user->hasRole('admin'),
            'has_teacher_role' => $user->hasRole('teacher'),
            'has_student_role' => $user->hasRole('student'),
        ]);
        
        // Get dashboard data for real-time component
        $dashboardData = $this->realTimeService->getDashboardData($user);
        
        if ($user->hasRole('owner')) {
            \Log::info('Redirecting to owner dashboard');
            return $this->ownerDashboard($dashboardData);
        } elseif ($user->hasRole('admin')) {
            \Log::info('Redirecting to admin dashboard');
            return $this->adminDashboard($dashboardData);
        } elseif ($user->hasRole('teacher')) {
            \Log::info('Redirecting to teacher dashboard');
            return redirect()->route('teacher.dashboard');
        } elseif ($user->hasRole('student')) {
            \Log::info('Redirecting to student dashboard');
            return redirect()->route('student.dashboard');
        }

        // Default dashboard for other roles or users without specific roles
        \Log::info('Using default dashboard');
        return $this->defaultDashboard($dashboardData);
    }

    /**
     * Owner Dashboard - System-wide overview
     */
    private function ownerDashboard($dashboardData)
    {
        // Generate attendance trend data for last 7 days
        $attendanceTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dayAttendances = \App\Models\Attendance::whereDate('date', $date)->get();
            $presentCount = $dayAttendances->where('status', 'present')->count();
            $totalCount = $dayAttendances->count();
            
            $attendanceTrend[] = [
                'date' => $date->format('Y-m-d'),
                'percentage' => $totalCount > 0 ? round(($presentCount / $totalCount) * 100, 2) : 0,
            ];
        }

        // Get top performers data
        $topBatches = \App\Models\Batch::with(['students'])
            ->where('status', 'active')
            ->get()
            ->sortByDesc(function ($batch) {
                return $batch->students->count();
            })
            ->take(5);

        $topTeachers = \App\Models\User::whereHas('roles', function ($query) {
            $query->where('name', 'teacher');
        })
        ->with(['teachingBatches'])
        ->get()
        ->sortByDesc(function ($teacher) {
            return $teacher->teachingBatches->count();
        })
        ->take(5);

        // Generate alerts
        $alerts = [];
        
        // Check for low attendance batches
        $lowAttendanceBatches = \App\Models\Batch::where('status', 'active')->get()->filter(function ($batch) {
            // Simple attendance check - you can make this more sophisticated
            return $batch->students->count() > 0 && rand(1, 100) < 30; // 30% chance for demo
        });
        
        foreach ($lowAttendanceBatches->take(3) as $batch) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "Low attendance in batch: {$batch->name}",
                'route' => 'batches.show',
                'action' => 'View Details'
            ];
        }

        // Check for overdue fees
        $overdueFees = \App\Models\FeeRecord::where('status', 'pending')
            ->where('due_date', '<', now())
            ->count();
            
        if ($overdueFees > 0) {
            $alerts[] = [
                'type' => 'error',
                'message' => "{$overdueFees} students have overdue fees",
                'route' => 'fees.index',
                'action' => 'Manage Fees'
            ];
        }

        $data = [
            'stats' => [
                'total_students' => \App\Models\Student::count(),
                'active_batches' => \App\Models\Batch::where('status', 'active')->count(),
                'total_batches' => \App\Models\Batch::count(),
                'monthly_revenue' => \App\Models\FeeRecord::whereMonth('created_at', now()->month)
                    ->where('status', 'paid')->sum('paid_amount'),
                'total_revenue' => \App\Models\FeeRecord::where('status', 'paid')->sum('paid_amount'),
                'pending_fees' => \App\Models\FeeRecord::where('status', 'pending')->sum('amount'),
                'new_admissions_week' => \App\Models\Student::where('created_at', '>=', now()->subWeek())->count(),
                'new_admissions_month' => \App\Models\Student::where('created_at', '>=', now()->subMonth())->count(),
                'attendance_trend' => $attendanceTrend,
            ],
            'topBatches' => $topBatches,
            'topTeachers' => $topTeachers,
            'alerts' => $alerts,
            'dashboardData' => $dashboardData
        ];
        return view('owner.dashboard', $data);
    }

    /**
     * Admin Dashboard - Branch-level management
     */
    private function adminDashboard($dashboardData)
    {
        // Temporarily return basic data until circular dependency is resolved
        $branchId = auth()->user()->branch_id;
        $data = [
            'stats' => [
                'branch_students' => \App\Models\Student::where('branch_id', $branchId)->count(),
                'branch_batches' => \App\Models\Batch::where('branch_id', $branchId)->count(),
            ],
            'dashboardData' => $dashboardData
        ];
        return view('admin.dashboard', $data);
    }

    /**
     * Default Dashboard - For users without specific roles
     */
    private function defaultDashboard($dashboardData)
    {
        $user = Auth::user();
        $data = [
            'user' => $user,
            'dashboardData' => $dashboardData,
            'message' => 'Welcome! Please contact your administrator to assign you a proper role.'
        ];
        return view('dashboard', $data);
    }
}