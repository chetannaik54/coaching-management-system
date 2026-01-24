<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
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
        $this->middleware(['auth', 'branch.scope', 'role:admin|owner']);
        $this->attendanceService = $attendanceService;
        $this->attendanceMonitorService = $attendanceMonitorService;
    }

    /**
     * Show attendance overview dashboard
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get attendance statistics for dashboard
        $stats = $this->attendanceService->getAttendanceStatsForDashboard($user);
        
        // Get attendance alerts
        $alerts = $this->attendanceMonitorService->getAlertsForDashboard($user);
        
        // Get recent attendance records
        $recentAttendance = $this->getRecentAttendanceRecords($user);
        
        // Get low attendance students
        $lowAttendanceStudents = $this->attendanceService->getLowAttendanceStudents(75.0);
        
        return view('admin.attendance.index', compact(
            'stats',
            'alerts',
            'recentAttendance',
            'lowAttendanceStudents'
        ));
    }

    /**
     * Show detailed student attendance view
     */
    public function studentAttendance(Request $request)
    {
        $user = Auth::user();
        
        // Get filters
        $batchId = $request->get('batch_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : null;
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : null;
        $status = $request->get('status');
        
        // Get batches for filter dropdown
        $batchesQuery = Batch::with(['teacher']);
        if ($user->isAdmin()) {
            $batchesQuery->where('branch_id', $user->branch_id);
        }
        $batches = $batchesQuery->get();
        
        // Build attendance query
        $attendanceQuery = Attendance::with(['student', 'batch', 'markedBy']);
        
        if ($user->isAdmin()) {
            $attendanceQuery->whereHas('batch', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }
        
        if ($batchId) {
            $attendanceQuery->where('batch_id', $batchId);
        }
        
        if ($startDate) {
            $attendanceQuery->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $attendanceQuery->where('date', '<=', $endDate);
        }
        
        if ($status) {
            $attendanceQuery->where('status', $status);
        }
        
        $attendanceRecords = $attendanceQuery->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return view('admin.attendance.student-attendance', compact(
            'batches',
            'attendanceRecords',
            'batchId',
            'startDate',
            'endDate',
            'status'
        ));
    }

    /**
     * Show attendance reports
     */
    public function reports(Request $request)
    {
        $user = Auth::user();
        
        // Get filters
        $batchId = $request->get('batch_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
        $reportType = $request->get('report_type', 'summary');
        
        // Get batches for filter dropdown
        $batchesQuery = Batch::with(['teacher']);
        if ($user->isAdmin()) {
            $batchesQuery->where('branch_id', $user->branch_id);
        }
        $batches = $batchesQuery->get();
        
        $reportData = [];
        
        switch ($reportType) {
            case 'summary':
                $reportData = $this->generateSummaryReport($user, $batchId, $startDate, $endDate);
                break;
            case 'detailed':
                $reportData = $this->generateDetailedReport($user, $batchId, $startDate, $endDate);
                break;
            case 'trends':
                $reportData = $this->generateTrendsReport($user, $batchId, $startDate, $endDate);
                break;
            case 'low_attendance':
                $reportData = $this->generateLowAttendanceReport($user, $batchId, $startDate, $endDate);
                break;
        }
        
        return view('admin.attendance.reports', compact(
            'batches',
            'reportData',
            'batchId',
            'startDate',
            'endDate',
            'reportType'
        ));
    }

    /**
     * Show attendance corrections interface
     */
    public function corrections(Request $request)
    {
        $user = Auth::user();
        
        // Get filters
        $batchId = $request->get('batch_id');
        $date = $request->get('date') ? Carbon::parse($request->get('date')) : Carbon::today();
        
        // Get batches for filter dropdown
        $batchesQuery = Batch::with(['teacher']);
        if ($user->isAdmin()) {
            $batchesQuery->where('branch_id', $user->branch_id);
        }
        $batches = $batchesQuery->get();
        
        $attendanceRecords = [];
        $selectedBatch = null;
        
        if ($batchId) {
            $selectedBatch = $batches->find($batchId);
            
            if ($selectedBatch) {
                // Get all active students in this batch
                $students = $selectedBatch->students()
                    ->wherePivot('enrollments.status', 'active')
                    ->where('students.status', 'active')
                    ->get();
                
                // Get existing attendance records for the date
                $existingAttendance = Attendance::where('batch_id', $batchId)
                    ->whereDate('date', $date)
                    ->pluck('status', 'student_id')
                    ->toArray();
                
                // Prepare attendance records for display
                foreach ($students as $student) {
                    $attendanceRecords[] = [
                        'student' => $student,
                        'status' => $existingAttendance[$student->id] ?? null,
                        'can_edit' => true,
                    ];
                }
            }
        }
        
        return view('admin.attendance.corrections', compact(
            'batches',
            'attendanceRecords',
            'selectedBatch',
            'batchId',
            'date'
        ));
    }

    /**
     * Update attendance corrections
     */
    public function updateCorrections(Request $request)
    {
        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:students,id',
            'attendance.*.status' => 'required|in:present,absent,late,excused',
            'notes' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $date = Carbon::parse($validated['date']);

        // Use the attendance service to bulk mark attendance
        $attendanceData = [];
        foreach ($validated['attendance'] as $record) {
            $attendanceData[] = [
                'student_id' => $record['student_id'],
                'batch_id' => $validated['batch_id'],
                'date' => $date->format('Y-m-d'),
                'status' => $record['status'],
                'notes' => $validated['notes'] ?? null,
            ];
        }

        $this->attendanceService->bulkMarkAttendance($attendanceData, $user->id);

        return redirect()->back()->with('success', 'Attendance corrections saved successfully.');
    }

    /**
     * Get student attendance details
     */
    public function studentDetails(Request $request, $studentId)
    {
        $user = Auth::user();
        $student = Student::findOrFail($studentId);
        
        // Check if user can access this student's data
        if ($user->isAdmin() && $student->branch_id !== $user->branch_id) {
            abort(403, 'Unauthorized access to student data.');
        }
        
        $batchId = $request->get('batch_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
        
        // Get attendance summary
        $summary = $this->attendanceService->getStudentAttendanceSummary($studentId, $batchId, $startDate, $endDate);
        
        // Get attendance trends
        $trends = $this->attendanceService->getStudentAttendanceTrends($studentId, $batchId, 30);
        
        // Get detailed attendance records
        $attendanceQuery = Attendance::where('student_id', $studentId)
            ->with(['batch'])
            ->whereBetween('date', [$startDate, $endDate]);
        
        if ($batchId) {
            $attendanceQuery->where('batch_id', $batchId);
        }
        
        $attendanceRecords = $attendanceQuery->orderBy('date', 'desc')->get();
        
        // Get student's batches for filter
        $studentBatches = $student->batches;
        
        return view('admin.attendance.student-details', compact(
            'student',
            'summary',
            'trends',
            'attendanceRecords',
            'studentBatches',
            'batchId',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Export attendance report
     */
    public function exportReport(Request $request)
    {
        $user = Auth::user();
        
        $batchId = $request->get('batch_id');
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date')) : Carbon::now()->startOfMonth();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date')) : Carbon::now()->endOfMonth();
        $format = $request->get('format', 'csv');
        
        // Generate report data
        $reportData = $this->generateDetailedReport($user, $batchId, $startDate, $endDate);
        
        if ($format === 'pdf') {
            return $this->exportToPdf($reportData, $startDate, $endDate);
        } else {
            return $this->exportToCsv($reportData, $startDate, $endDate);
        }
    }

    /**
     * Get recent attendance records for dashboard
     */
    private function getRecentAttendanceRecords(User $user, int $limit = 10)
    {
        $query = Attendance::with(['student', 'batch', 'markedBy']);
        
        if ($user->isAdmin()) {
            $query->whereHas('batch', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }
        
        return $query->orderBy('created_at', 'desc')->limit($limit)->get();
    }

    /**
     * Generate summary report
     */
    private function generateSummaryReport(User $user, ?int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        $batchIds = [];
        
        if ($batchId) {
            $batchIds = [$batchId];
        } else {
            $query = Batch::query();
            if ($user->isAdmin()) {
                $query->where('branch_id', $user->branch_id);
            }
            $batchIds = $query->pluck('id')->toArray();
        }
        
        return $this->attendanceService->getMultipleBatchAttendanceSummary($batchIds, $startDate, $endDate);
    }

    /**
     * Generate detailed report
     */
    private function generateDetailedReport(User $user, ?int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        $query = Attendance::with(['student', 'batch', 'markedBy'])
            ->whereBetween('date', [$startDate, $endDate]);
        
        if ($user->isAdmin()) {
            $query->whereHas('batch', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }
        
        if ($batchId) {
            $query->where('batch_id', $batchId);
        }
        
        return [
            'records' => $query->orderBy('date', 'desc')->get(),
            'summary' => $this->generateSummaryReport($user, $batchId, $startDate, $endDate),
        ];
    }

    /**
     * Generate trends report
     */
    private function generateTrendsReport(User $user, ?int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        // Implementation for trends report
        // This would generate day-by-day or week-by-week attendance trends
        return [
            'message' => 'Trends report functionality to be implemented',
        ];
    }

    /**
     * Generate low attendance report
     */
    private function generateLowAttendanceReport(User $user, ?int $batchId, Carbon $startDate, Carbon $endDate): array
    {
        $lowAttendanceStudents = $this->attendanceService->getLowAttendanceStudents(75.0, $batchId, $startDate, $endDate);
        
        return [
            'students' => $lowAttendanceStudents,
            'threshold' => 75.0,
            'total_count' => $lowAttendanceStudents->count(),
        ];
    }

    /**
     * Export to CSV
     */
    private function exportToCsv(array $reportData, Carbon $startDate, Carbon $endDate)
    {
        $filename = "attendance_report_{$startDate->format('Y-m-d')}_to_{$endDate->format('Y-m-d')}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];
        
        $callback = function () use ($reportData) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, ['Student Name', 'Batch', 'Date', 'Status', 'Marked By', 'Notes']);
            
            // CSV data
            if (isset($reportData['records'])) {
                foreach ($reportData['records'] as $record) {
                    fputcsv($file, [
                        $record->student->name,
                        $record->batch->name,
                        $record->date->format('Y-m-d'),
                        ucfirst($record->status),
                        $record->markedBy->name ?? 'N/A',
                        $record->notes ?? '',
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
    private function exportToPdf(array $reportData, Carbon $startDate, Carbon $endDate)
    {
        // PDF export functionality would be implemented here
        // For now, return a simple response
        return response()->json([
            'message' => 'PDF export functionality to be implemented',
            'data' => $reportData,
        ]);
    }
}