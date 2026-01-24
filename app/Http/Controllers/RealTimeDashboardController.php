<?php

namespace App\Http\Controllers;

use App\Services\RealTimeService;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RealTimeDashboardController extends Controller
{
    protected $realTimeService;
    // protected $dashboardService;

    public function __construct(RealTimeService $realTimeService /* , DashboardService $dashboardService */)
    {
        $this->realTimeService = $realTimeService;
        // $this->dashboardService = $dashboardService;
    }

    /**
     * Get real-time dashboard data
     */
    public function getDashboardData(Request $request): JsonResponse
    {
        $user = Auth::user();
        $data = $this->realTimeService->getDashboardData($user);

        return response()->json([
            'success' => true,
            'data' => $data,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get live statistics
     */
    public function getLiveStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $branchId = $user->hasRole('owner') ? null : $user->branch_id;
        
        $stats = $this->realTimeService->getLiveStats($branchId);

        return response()->json([
            'success' => true,
            'stats' => $stats,
        ]);
    }

    /**
     * Refresh dashboard data and broadcast update
     */
    public function refreshDashboard(Request $request): JsonResponse
    {
        $user = Auth::user();
        $branchId = $user->hasRole('owner') ? null : $user->branch_id;

        // Get fresh data
        $data = $this->realTimeService->getDashboardData($user);

        // Broadcast update
        $this->realTimeService->broadcastDashboardUpdate('refresh', $data, $branchId, $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Dashboard refreshed successfully',
            'data' => $data,
        ]);
    }

    /**
     * Get attendance summary for today
     */
    public function getTodayAttendance(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if ($user->hasRole('owner')) {
            // Owner sees all branches
            $attendanceData = $this->dashboardService->getOwnerDashboardData()['attendance_trends'];
        } elseif ($user->hasRole('admin')) {
            $attendanceData = $this->dashboardService->getTodaysAttendanceSummary();
        } elseif ($user->hasRole('teacher')) {
            $attendanceData = $this->dashboardService->getTeacherAttendanceSummary($user->id);
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'attendance' => $attendanceData,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get fee collection summary
     */
    public function getFeeCollection(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if ($user->hasRole('owner')) {
            $feeData = $this->dashboardService->getOwnerDashboardData()['revenue_analytics'];
        } elseif ($user->hasRole('admin')) {
            $feeData = $this->dashboardService->getMonthlyFeeCollection();
        } else {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'fee_collection' => $feeData,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get student enrollment statistics
     */
    public function getEnrollmentStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $branchId = $user->hasRole('owner') ? null : $user->branch_id;

        $enrollmentData = [
            'total_students' => \App\Models\Student::when($branchId, function ($query) use ($branchId) {
                return $query->byBranch($branchId);
            })->active()->count(),
            'new_enrollments_today' => \App\Models\Enrollment::when($branchId, function ($query) use ($branchId) {
                return $query->whereHas('student', function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId);
                });
            })
            ->whereDate('enrolled_at', now())
            ->count(),
            'new_enrollments_this_week' => \App\Models\Enrollment::when($branchId, function ($query) use ($branchId) {
                return $query->whereHas('student', function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId);
                });
            })
            ->whereBetween('enrolled_at', [now()->startOfWeek(), now()])
            ->count(),
        ];

        return response()->json([
            'success' => true,
            'enrollment_stats' => $enrollmentData,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get lead statistics
     */
    public function getLeadStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $branchId = $user->hasRole('owner') ? null : $user->branch_id;

        $leadData = [
            'total_leads' => \App\Models\Lead::when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            })->count(),
            'pending_leads' => \App\Models\Lead::when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            })->where('status', 'pending')->count(),
            'converted_today' => \App\Models\Lead::when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            })
            ->where('status', 'converted')
            ->whereDate('updated_at', now())
            ->count(),
            'conversion_rate' => $this->calculateConversionRate($branchId),
        ];

        return response()->json([
            'success' => true,
            'lead_stats' => $leadData,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Send real-time notification
     */
    public function sendNotification(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|string',
            'message' => 'required|string',
            'channels' => 'required|array',
            'data' => 'sometimes|array',
        ]);

        $user = Auth::user();
        
        // Only admins and owners can send notifications
        if (!$user->hasRole(['admin', 'owner'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $this->realTimeService->sendNotification(
            $request->channels,
            $request->type,
            $request->message,
            $request->data ?? []
        );

        return response()->json([
            'success' => true,
            'message' => 'Notification sent successfully',
        ]);
    }

    /**
     * Calculate conversion rate for leads
     */
    private function calculateConversionRate($branchId = null): float
    {
        $totalLeads = \App\Models\Lead::when($branchId, function ($query) use ($branchId) {
            return $query->where('branch_id', $branchId);
        })->count();

        $convertedLeads = \App\Models\Lead::when($branchId, function ($query) use ($branchId) {
            return $query->where('branch_id', $branchId);
        })->where('status', 'converted')->count();

        return $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 2) : 0;
    }
}