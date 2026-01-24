<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\AttendanceMonitorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    protected AttendanceService $attendanceService;
    protected AttendanceMonitorService $attendanceMonitorService;

    public function __construct(AttendanceService $attendanceService, AttendanceMonitorService $attendanceMonitorService)
    {
        $this->middleware(['auth', 'role:owner']);
        $this->attendanceService = $attendanceService;
        $this->attendanceMonitorService = $attendanceMonitorService;
    }

    /**
     * Show owner attendance overview dashboard
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get attendance statistics for all branches
        $stats = $this->attendanceService->getAttendanceStatsForDashboard($user);
        
        // Get attendance alerts across all branches
        $alerts = $this->attendanceMonitorService->getAlertsForDashboard($user);
        
        // Get branch-wise attendance summary
        $branchStats = $this->getBranchWiseAttendanceStats();
        
        // Get recent attendance records across all branches
        $recentAttendance = $this->getRecentAttendanceRecords(20);
        
        // Get low attendance students across all branches
        $lowAttendanceStudents = $this->attendanceService->getLowAttendanceStudents(75.0);
        
        // Get teacher performance metrics
        $teacherPerformance = $this->getTeacherAttendancePerformance();
        
        return view('owner.attendance.index', compact(
            'stats',
            'alerts',
            'branchStats',
            'recentAttendance',
            'lowAttendanceStudents',
            'teacherPerformance'
        ));
    }

    /**
     * Show consolidated attendance reports across all branches
     */
    public function reports(Request $request)
    {
        // Get filters
        $branchId = $request->get('branch_id');
        $batchId = $request->get('batch_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
        $reportType = $request->get('report_type', 'summary');
        
        // Get branches and batches for filter dropdowns
        $branches = Branch::all();
        $batchesQuery = Batch::with(['teacher', 'branch']);
        if ($branchId) {
            $batchesQuery->where('branch_id', $branchId);
        }
        $batches = $batchesQuery->get();
        
        $reportData = [];
        
        switch ($reportType) {
            case 'summary':
                $reportData = $this->generateConsolidatedSummaryReport($branchId, $batchId, $startDate, $endDate);
                break;
            case 'branch_comparison':
                $reportData = $this->generateBranchComparisonReport($startDate, $endDate);
                break;
            case 'teacher_performance':
                $reportData = $this->generateTeacherPerformanceReport($branchId, $startDate, $endDate);
                break;
            case 'trends':
                $reportData = $this->generateConsolidatedTrendsReport($branchId, $batchId, $startDate, $endDate);
                break;
            case 'low_attendance':
                $reportData = $this->generateConsolidatedLowAttendanceReport($branchId, $batchId, $startDate, $endDate);
                break;
        }
        
        return view('owner.attendance.reports', compact(
            'branches',
            'batches',
            'reportData',
            'branchId',
            'batchId',
            'startDate',
            'endDate',
            'reportType'
        ));
    }

    /**
     * Show branch-wise attendance analytics
     */
    public function branchAnalytics(Request $request)
    {
        $branchId = $request->get('branch_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
        
        $branches = Branch::all();
        $selectedBranch = $branchId ? Branch::find($branchId) : null;
        
        $analytics = [];
        
        if ($selectedBranch) {
            $analytics = $this->generateBranchAnalytics($selectedBranch, $startDate, $endDate);
        } else {
            // Generate analytics for all branches
            foreach ($branches as $branch) {
                $analytics[$branch->id] = $this->generateBranchAnalytics($branch, $startDate, $endDate);
            }
        }
        
        return view('owner.attendance.branch-analytics', compact(
            'branches',
            'selectedBranch',
            'analytics',
            'branchId',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Show teacher attendance performance
     */
    public function teacherPerformance(Request $request)
    {
        $branchId = $request->get('branch_id');
        $teacherId = $request->get('teacher_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
        
        $branches = Branch::all();
        
        $teachersQuery = User::role('teacher')->with(['batches', 'branch']);
        if ($branchId) {
            $teachersQuery->where('branch_id', $branchId);
        }
        $teachers = $teachersQuery->get();
        
        $performanceData = [];
        
        if ($teacherId) {
            $teacher = $teachers->find($teacherId);
            if ($teacher) {
                $performanceData = $this->generateTeacherPerformanceData($teacher, $startDate, $endDate);
            }
        } else {
            // Generate performance data for all teachers
            foreach ($teachers as $teacher) {
                $performanceData[$teacher->id] = $this->generateTeacherPerformanceData($teacher, $startDate, $endDate);
            }
        }
        
        return view('owner.attendance.teacher-performance', compact(
            'branches',
            'teachers',
            'performanceData',
            'branchId',
            'teacherId',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Show attendance threshold management
     */
    public function thresholds()
    {
        $branches = Branch::with(['batches'])->get();
        $globalThreshold = $this->attendanceMonitorService->getThreshold(null);
        
        $batchThresholds = [];
        foreach ($branches as $branch) {
            foreach ($branch->batches as $batch) {
                $batchThresholds[$batch->id] = [
                    'batch' => $batch,
                    'threshold' => $this->attendanceMonitorService->getThreshold($batch->id),
                ];
            }
        }
        
        return view('owner.attendance.thresholds', compact(
            'branches',
            'globalThreshold',
            'batchThresholds'
        ));
    }

    /**
     * Update attendance thresholds
     */
    public function updateThresholds(Request $request)
    {
        $validated = $request->validate([
            'global_threshold' => 'nullable|integer|min:1|max:100',
            'batch_thresholds' => 'nullable|array',
            'batch_thresholds.*.batch_id' => 'required|exists:batches,id',
            'batch_thresholds.*.threshold' => 'required|integer|min:1|max:100',
        ]);

        // Update global threshold if provided
        if (isset($validated['global_threshold'])) {
            $this->attendanceMonitorService->updateThreshold(null, $validated['global_threshold']);
        }

        // Update batch thresholds if provided
        if (isset($validated['batch_thresholds'])) {
            $this->attendanceMonitorService->bulkUpdateThresholds($validated['batch_thresholds']);
        }

        return redirect()->back()->with('success', 'Attendance thresholds updated successfully.');
    }

    /**
     * Export consolidated attendance report
     */
    public function exportReport(Request $request)
    {
        $branchId = $request->get('branch_id');
        $batchId = $request->get('batch_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
        $format = $request->get('format', 'csv');
        $reportType = $request->get('report_type', 'summary');
        
        // Generate report data based on type
        switch ($reportType) {
            case 'summary':
                $reportData = $this->generateConsolidatedSummaryReport($branchId, $batchId, $startDate, $endDate);
                break;
            case 'branch_comparison':
                $reportData = $this->generateBranchComparisonReport($startDate, $endDate);
                break;
            case 'teacher_performance':
                $reportData = $this->generateTeacherPerformanceReport($branchId, $startDate, $endDate);
                break;
            default:
                $reportData = $this->generateConsolidatedSummaryReport($branchId, $batchId, $startDate, $endDate);
        }
        
        if ($format === 'pdf') {
            return $this->exportToPdf($reportData, $startDate, $endDate, $reportType);
        } else {
            return $this->exportToCsv($reportData, $startDate, $endDate, $reportType);
        }
    }

    /**
     * Get branch-wise attendance statistics
     */
    private function getBranchWiseAttendanceStats(): array
    {
        $branches = Branch::with(['batches'])->get();
        $stats = [];
        
        foreach ($branches as $branch) {
            $batchIds = $branch->batches->pluck('id')->toArray();
            
            if (!empty($batchIds)) {
                $today = Carbon::today();
                $thisMonth = Carbon::now()->startOfMonth();
                
                $stats[$branch->id] = [
                    'branch' => $branch,
                    'today' => $this->getAttendanceStatsForBatches($batchIds, $today, $today),
                    'this_month' => $this->getAttendanceStatsForBatches($batchIds, $thisMonth, $today),
                ];
            }
        }
        
        return $stats;
    }

    /**
     * Get attendance statistics for specific batches and date range
     */
    private function getAttendanceStatsForBatches(array $batchIds, Carbon $startDate, Carbon $endDate): array
    {
        $attendances = Attendance::whereIn('batch_id', $batchIds)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        return [
            'total_sessions' => $attendances->count(),
            'present_count' => $attendances->where('status', 'present')->count(),
            'absent_count' => $attendances->where('status', 'absent')->count(),
            'late_count' => $attendances->where('status', 'late')->count(),
            'excused_count' => $attendances->where('status', 'excused')->count(),
            'attendance_percentage' => $attendances->count() > 0 
                ? round(($attendances->where('status', 'present')->count() / $attendances->count()) * 100, 2) 
                : 0,
        ];
    }

    /**
     * Get recent attendance records across all branches
     */
    private function getRecentAttendanceRecords(int $limit = 10)
    {
        return Attendance::with(['student', 'batch.branch', 'markedBy'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get teacher attendance performance metrics
     */
    private function getTeacherAttendancePerformance(): array
    {
        $teachers = User::role('teacher')->with(['batches'])->get();
        $performance = [];
        
        $thisMonth = Carbon::now()->startOfMonth();
        $today = Carbon::today();
        
        foreach ($teachers as $teacher) {
            $batchIds = $teacher->batches->pluck('id')->toArray();
            
            if (!empty($batchIds)) {
                $stats = $this->getAttendanceStatsForBatches($batchIds, $thisMonth, $today);
                
                $performance[] = [
                    'teacher' => $teacher,
                    'stats' => $stats,
                    'batch_count' => count($batchIds),
                ];
            }
        }
        
        // Sort by attendance percentage descending
        usort($performance, function ($a, $b) {
            return $b['stats']['attendance_percentage'] <=> $a['stats']['attendance_percentage'];
        });
        
        return $performance;
    }

    /**
     * Generate consolidated summary report
     */
    private function generateConsolidatedSummaryReport(?int $branchId, ?int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        $batchIds = [];
        
        if ($batchId) {
            $batchIds = [$batchId];
        } else {
            $query = Batch::query();
            if ($branchId) {
                $query->where('branch_id', $branchId);
            }
            $batchIds = $query->pluck('id')->toArray();
        }
        
        return $this->attendanceService->getMultipleBatchAttendanceSummary($batchIds, $startDate, $endDate);
    }

    /**
     * Generate branch comparison report
     */
    private function generateBranchComparisonReport(Carbon $startDate, Carbon $endDate): array
    {
        $branches = Branch::with(['batches'])->get();
        $comparison = [];
        
        foreach ($branches as $branch) {
            $batchIds = $branch->batches->pluck('id')->toArray();
            
            if (!empty($batchIds)) {
                $stats = $this->getAttendanceStatsForBatches($batchIds, $startDate, $endDate);
                $comparison[] = [
                    'branch' => $branch,
                    'stats' => $stats,
                ];
            }
        }
        
        return $comparison;
    }

    /**
     * Generate teacher performance report
     */
    private function generateTeacherPerformanceReport(?int $branchId, Carbon $startDate, Carbon $endDate): array
    {
        $teachersQuery = User::role('teacher')->with(['batches']);
        if ($branchId) {
            $teachersQuery->where('branch_id', $branchId);
        }
        $teachers = $teachersQuery->get();
        
        $performance = [];
        
        foreach ($teachers as $teacher) {
            $performance[] = $this->generateTeacherPerformanceData($teacher, $startDate, $endDate);
        }
        
        return $performance;
    }

    /**
     * Generate teacher performance data
     */
    private function generateTeacherPerformanceData(User $teacher, Carbon $startDate, Carbon $endDate): array
    {
        $batchIds = $teacher->batches->pluck('id')->toArray();
        $stats = $this->getAttendanceStatsForBatches($batchIds, $startDate, $endDate);
        
        return [
            'teacher' => $teacher,
            'stats' => $stats,
            'batch_count' => count($batchIds),
            'batches' => $teacher->batches,
        ];
    }

    /**
     * Generate branch analytics
     */
    private function generateBranchAnalytics(Branch $branch, Carbon $startDate, Carbon $endDate): array
    {
        $batchIds = $branch->batches->pluck('id')->toArray();
        
        return [
            'branch' => $branch,
            'stats' => $this->getAttendanceStatsForBatches($batchIds, $startDate, $endDate),
            'batch_count' => count($batchIds),
            'student_count' => Student::where('branch_id', $branch->id)->active()->count(),
            'teacher_count' => User::role('teacher')->where('branch_id', $branch->id)->count(),
        ];
    }

    /**
     * Generate consolidated trends report
     */
    private function generateConsolidatedTrendsReport(?int $branchId, ?int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        // Implementation for consolidated trends report
        return [
            'message' => 'Consolidated trends report functionality to be implemented',
        ];
    }

    /**
     * Generate consolidated low attendance report
     */
    private function generateConsolidatedLowAttendanceReport(?int $branchId, ?int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        $lowAttendanceStudents = $this->attendanceService->getLowAttendanceStudents(75.0, $batchId, $startDate, $endDate);
        
        // Filter by branch if specified
        if ($branchId) {
            $lowAttendanceStudents = $lowAttendanceStudents->filter(function ($student) use ($branchId) {
                return $student->branch_id == $branchId;
            });
        }
        
        return [
            'students' => $lowAttendanceStudents,
            'threshold' => 75.0,
            'total_count' => $lowAttendanceStudents->count(),
        ];
    }

    /**
     * Export to CSV
     */
    private function exportToCsv(array $reportData, Carbon $startDate, Carbon $endDate, string $reportType)
    {
        $filename = "owner_attendance_{$reportType}_{$startDate->format('Y-m-d')}_to_{$endDate->format('Y-m-d')}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];
        
        $callback = function () use ($reportData, $reportType) {
            $file = fopen('php://output', 'w');
            
            // Different CSV headers based on report type
            switch ($reportType) {
                case 'branch_comparison':
                    fputcsv($file, ['Branch', 'Total Sessions', 'Present', 'Absent', 'Late', 'Excused', 'Attendance %']);
                    foreach ($reportData as $data) {
                        fputcsv($file, [
                            $data['branch']->name,
                            $data['stats']['total_sessions'],
                            $data['stats']['present_count'],
                            $data['stats']['absent_count'],
                            $data['stats']['late_count'],
                            $data['stats']['excused_count'],
                            $data['stats']['attendance_percentage'] . '%',
                        ]);
                    }
                    break;
                    
                case 'teacher_performance':
                    fputcsv($file, ['Teacher', 'Branch', 'Batches', 'Total Sessions', 'Present', 'Absent', 'Attendance %']);
                    foreach ($reportData as $data) {
                        fputcsv($file, [
                            $data['teacher']->name,
                            $data['teacher']->branch->name ?? 'N/A',
                            $data['batch_count'],
                            $data['stats']['total_sessions'],
                            $data['stats']['present_count'],
                            $data['stats']['absent_count'],
                            $data['stats']['attendance_percentage'] . '%',
                        ]);
                    }
                    break;
                    
                default:
                    fputcsv($file, ['Batch', 'Total Sessions', 'Present', 'Absent', 'Late', 'Excused', 'Attendance %']);
                    foreach ($reportData as $batchId => $data) {
                        fputcsv($file, [
                            $data['batch_name'],
                            $data['total_sessions'],
                            $data['present_count'],
                            $data['absent_count'],
                            $data['late_count'],
                            $data['excused_count'],
                            $data['attendance_percentage'] . '%',
                        ]);
                    }
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export to PDF
     */
    private function exportToPdf(array $reportData, Carbon $startDate, Carbon $endDate, string $reportType)
    {
        // PDF export functionality would be implemented here
        return response()->json([
            'message' => 'PDF export functionality to be implemented',
            'report_type' => $reportType,
            'data' => $reportData,
        ]);
    }
}