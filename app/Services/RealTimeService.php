<?php

namespace App\Services;

use App\Events\DashboardDataUpdated;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Support\Facades\Cache;

class RealTimeService
{
    protected $dashboardService;

    public function __construct()
    {
        // $this->dashboardService = $dashboardService;
    }

    /**
     * Broadcast dashboard updates to all relevant users
     */
    public function broadcastDashboardUpdate($type, $data, $branchId = null, $userId = null)
    {
        // Clear relevant cache entries
        $this->clearDashboardCache($branchId, $userId);

        // Broadcast the update
        broadcast(new DashboardDataUpdated($data, $type, $branchId, $userId));
    }

    /**
     * Broadcast attendance update
     */
    public function broadcastAttendanceUpdate($branchId)
    {
        // Get attendance data directly to avoid circular dependency
        $attendanceData = [
            'total_sessions' => \App\Models\Attendance::whereDate('date', today())->count(),
            'present_count' => \App\Models\Attendance::whereDate('date', today())->where('status', 'present')->count(),
            'absent_count' => \App\Models\Attendance::whereDate('date', today())->where('status', 'absent')->count(),
        ];
        
        $this->broadcastDashboardUpdate('attendance_summary', $attendanceData, $branchId);
    }

    /**
     * Broadcast fee collection update
     */
    public function broadcastFeeUpdate($branchId)
    {
        // Get fee data directly to avoid circular dependency
        $feeData = [
            'monthly_collected' => \App\Models\FeeRecord::whereMonth('payment_date', now()->month)->sum('amount_paid'),
            'pending_amount' => \App\Models\Fee::where('status', 'pending')->sum('amount'),
        ];
        
        $this->broadcastDashboardUpdate('fee_collection', $feeData, $branchId);
    }

    /**
     * Broadcast student enrollment update
     */
    public function broadcastEnrollmentUpdate($branchId)
    {
        $enrollmentData = [
            'total_students' => \App\Models\Student::byBranch($branchId)->active()->count(),
            'new_enrollments_today' => \App\Models\Enrollment::whereHas('student', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->whereDate('enrolled_at', now())
            ->count(),
        ];
        
        $this->broadcastDashboardUpdate('enrollment_stats', $enrollmentData, $branchId);
    }

    /**
     * Broadcast lead statistics update
     */
    public function broadcastLeadUpdate($branchId)
    {
        $leadData = [
            'total_leads' => \App\Models\Lead::where('branch_id', $branchId)->count(),
            'pending_leads' => \App\Models\Lead::where('branch_id', $branchId)
                ->where('status', 'pending')->count(),
            'converted_today' => \App\Models\Lead::where('branch_id', $branchId)
                ->where('status', 'converted')
                ->whereDate('updated_at', now())
                ->count(),
        ];
        
        $this->broadcastDashboardUpdate('lead_stats', $leadData, $branchId);
    }

    /**
     * Broadcast teacher-specific updates
     */
    public function broadcastTeacherUpdate($teacherId, $type, $data)
    {
        $this->broadcastDashboardUpdate($type, $data, null, $teacherId);
    }

    /**
     * Broadcast student-specific updates
     */
    public function broadcastStudentUpdate($studentId, $type, $data)
    {
        $student = \App\Models\Student::find($studentId);
        if ($student && $student->user) {
            $this->broadcastDashboardUpdate($type, $data, null, $student->user->id);
        }
    }

    /**
     * Broadcast owner dashboard updates
     */
    public function broadcastOwnerUpdate($type, $data)
    {
        // Clear owner cache
        Cache::forget('owner_dashboard_data');
        
        $this->broadcastDashboardUpdate($type, $data);
    }

    /**
     * Get real-time dashboard data for a specific user
     */
    public function getDashboardData($user)
    {
        // Return basic data structure to avoid circular dependency
        // The actual dashboard service will be called from the controller
        return [
            'user_role' => $user->getRoleNames()->first(),
            'branch_id' => $user->branch_id,
            'last_updated' => now(),
        ];

        return [];
    }

    /**
     * Clear dashboard cache entries
     */
    protected function clearDashboardCache($branchId = null, $userId = null)
    {
        // Clear owner cache
        Cache::forget('owner_dashboard_data');

        // Clear branch-specific admin cache
        if ($branchId) {
            Cache::forget('admin_dashboard_data_' . $branchId);
        }

        // Clear user-specific cache
        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                if ($user->hasRole('teacher')) {
                    Cache::forget('teacher_dashboard_data_' . $userId);
                } elseif ($user->hasRole('student') && $user->student) {
                    Cache::forget('student_dashboard_data_' . $user->student->id);
                }
            }
        }

        // Clear all admin caches for all branches if no specific branch
        if (!$branchId) {
            $branches = Branch::all();
            foreach ($branches as $branch) {
                Cache::forget('admin_dashboard_data_' . $branch->id);
            }
        }
    }

    /**
     * Send real-time notification
     */
    public function sendNotification($channels, $type, $message, $data = [])
    {
        $notificationData = [
            'type' => $type,
            'message' => $message,
            'data' => $data,
            'timestamp' => now()->toISOString(),
        ];

        if (is_string($channels)) {
            $channels = [$channels];
        }

        foreach ($channels as $channel) {
            broadcast(new DashboardDataUpdated($notificationData, 'notification', null, null))
                ->toOthers();
        }
    }

    /**
     * Get live statistics for a branch
     */
    public function getLiveStats($branchId = null)
    {
        $query = \App\Models\Student::query();
        
        if ($branchId) {
            $query->byBranch($branchId);
        }

        $totalStudents = $query->active()->count();
        
        $attendanceQuery = \App\Models\Attendance::whereDate('date', now());
        if ($branchId) {
            $attendanceQuery->whereHas('batch', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        
        $todayAttendance = $attendanceQuery->get();
        $presentCount = $todayAttendance->where('status', 'present')->count();
        $totalSessions = $todayAttendance->count();

        $feeQuery = \App\Models\FeeRecord::where('payment_date', '>=', now()->startOfMonth());
        if ($branchId) {
            $feeQuery->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        
        $monthlyCollection = $feeQuery->sum('amount_paid');

        return [
            'total_students' => $totalStudents,
            'attendance_percentage' => $totalSessions > 0 ? round(($presentCount / $totalSessions) * 100, 2) : 0,
            'monthly_collection' => $monthlyCollection,
            'last_updated' => now()->toISOString(),
        ];
    }
}