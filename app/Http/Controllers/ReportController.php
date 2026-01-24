<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Models\Batch;
use App\Models\Student;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->reportService = $reportService;
    }

    /**
     * Show reports dashboard
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get available filters based on user role
        $batches = $user->hasRole('owner') ? 
            Batch::with('branch')->get() : 
            Batch::where('branch_id', $user->branch_id)->get();
            
        $students = $user->hasRole('owner') ? 
            Student::with('branch')->get() : 
            Student::where('branch_id', $user->branch_id)->get();
            
        $branches = $user->hasRole('owner') ? Branch::all() : collect([$user->branch]);
        
        return view('reports.index', compact('batches', 'students', 'branches'));
    }

    /**
     * Generate attendance report
     */
    public function attendance(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'batch_id' => 'nullable|exists:batches,id',
            'student_id' => 'nullable|exists:students,id',
            'format' => 'nullable|in:html,pdf,excel',
        ]);

        $report = $this->reportService->generateAttendanceReport(
            $request->start_date,
            $request->end_date,
            $request->batch_id,
            $request->student_id
        );

        $format = $request->get('format', 'html');

        switch ($format) {
            case 'pdf':
                return $this->generatePdfReport('reports.attendance-pdf', $report, 'attendance-report.pdf');
            case 'excel':
                return $this->generateExcelReport($report, 'attendance-report.xlsx', 'attendance');
            default:
                return view('reports.attendance', compact('report'));
        }
    }

    /**
     * Generate fee collection report
     */
    public function feeCollection(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'branch_id' => 'nullable|exists:branches,id',
            'format' => 'nullable|in:html,pdf,excel',
        ]);

        $report = $this->reportService->generateFeeCollectionReport(
            $request->start_date,
            $request->end_date,
            $request->branch_id
        );

        $format = $request->get('format', 'html');

        switch ($format) {
            case 'pdf':
                return $this->generatePdfReport('reports.fee-collection-pdf', $report, 'fee-collection-report.pdf');
            case 'excel':
                return $this->generateExcelReport($report, 'fee-collection-report.xlsx', 'fee_collection');
            default:
                return view('reports.fee-collection', compact('report'));
        }
    }

    /**
     * Generate student performance report
     */
    public function studentPerformance(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'batch_id' => 'nullable|exists:batches,id',
            'format' => 'nullable|in:html,pdf,excel',
        ]);

        $report = $this->reportService->generateStudentPerformanceReport(
            $request->start_date,
            $request->end_date,
            $request->batch_id
        );

        $format = $request->get('format', 'html');

        switch ($format) {
            case 'pdf':
                return $this->generatePdfReport('reports.student-performance-pdf', $report, 'student-performance-report.pdf');
            case 'excel':
                return $this->generateExcelReport($report, 'student-performance-report.xlsx', 'student_performance');
            default:
                return view('reports.student-performance', compact('report'));
        }
    }

    /**
     * Generate teacher performance report
     */
    public function teacherPerformance(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'format' => 'nullable|in:html,pdf,excel',
        ]);

        $report = $this->reportService->generateTeacherPerformanceReport(
            $request->start_date,
            $request->end_date
        );

        $format = $request->get('format', 'html');

        switch ($format) {
            case 'pdf':
                return $this->generatePdfReport('reports.teacher-performance-pdf', $report, 'teacher-performance-report.pdf');
            case 'excel':
                return $this->generateExcelReport($report, 'teacher-performance-report.xlsx', 'teacher_performance');
            default:
                return view('reports.teacher-performance', compact('report'));
        }
    }

    /**
     * Generate lead conversion report
     */
    public function leadConversion(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'format' => 'nullable|in:html,pdf,excel',
        ]);

        $report = $this->reportService->generateLeadConversionReport(
            $request->start_date,
            $request->end_date
        );

        $format = $request->get('format', 'html');

        switch ($format) {
            case 'pdf':
                return $this->generatePdfReport('reports.lead-conversion-pdf', $report, 'lead-conversion-report.pdf');
            case 'excel':
                return $this->generateExcelReport($report, 'lead-conversion-report.xlsx', 'lead_conversion');
            default:
                return view('reports.lead-conversion', compact('report'));
        }
    }

    /**
     * Generate PDF report
     */
    private function generatePdfReport($view, $data, $filename)
    {
        // This would use a PDF library like DomPDF or wkhtmltopdf
        // For now, return a simple response
        return response()->json([
            'message' => 'PDF generation not implemented yet',
            'view' => $view,
            'filename' => $filename
        ]);
    }

    /**
     * Generate Excel report
     */
    private function generateExcelReport($data, $filename, $type)
    {
        // This would use a library like PhpSpreadsheet or Laravel Excel
        // For now, return a simple CSV response
        
        $csvData = $this->convertToCSV($data, $type);
        
        return Response::make($csvData, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Convert report data to CSV format
     */
    private function convertToCSV($data, $type)
    {
        $output = '';
        
        switch ($type) {
            case 'attendance':
                $output .= "Date,Student,Batch,Status\n";
                foreach ($data['by_student'] as $studentData) {
                    $student = $studentData['student'];
                    $summary = $studentData['summary'];
                    $output .= sprintf(
                        "%s,%s,%s,%.2f%%\n",
                        date('Y-m-d'),
                        $student->name,
                        'Multiple Batches',
                        $summary['attendance_percentage']
                    );
                }
                break;
                
            case 'fee_collection':
                $output .= "Date,Student,Amount,Status\n";
                foreach ($data['by_student'] as $studentData) {
                    $student = $studentData['student'];
                    $output .= sprintf(
                        "%s,%s,%.2f,Paid\n",
                        date('Y-m-d'),
                        $student->name,
                        $studentData['total_paid']
                    );
                }
                break;
                
            case 'student_performance':
                $output .= "Student,Attendance %,Grade Average,Assignments,Doubts\n";
                foreach ($data['students'] as $studentData) {
                    $student = $studentData['student'];
                    $output .= sprintf(
                        "%s,%.2f,%.2f,%d,%d\n",
                        $student->name,
                        $studentData['attendance_percentage'],
                        $studentData['grade_average'],
                        $studentData['assignment_submissions']['submitted'],
                        $studentData['doubts_count']
                    );
                }
                break;
                
            case 'teacher_performance':
                $output .= "Teacher,Batches,Students,Avg Attendance %,Assignments,Doubts Resolved\n";
                foreach ($data['teachers'] as $teacherData) {
                    $teacher = $teacherData['teacher'];
                    $output .= sprintf(
                        "%s,%d,%d,%.2f,%d,%d\n",
                        $teacher->name,
                        $teacherData['batches_count'],
                        $teacherData['students_count'],
                        $teacherData['average_attendance'],
                        $teacherData['assignments_created'],
                        $teacherData['doubts_resolved']
                    );
                }
                break;
                
            case 'lead_conversion':
                $output .= "Status,Count,Percentage\n";
                foreach ($data['by_status'] as $statusData) {
                    $output .= sprintf(
                        "%s,%d,%.2f%%\n",
                        ucfirst($statusData['status']),
                        $statusData['count'],
                        $statusData['percentage']
                    );
                }
                break;
        }
        
        return $output;
    }

    /**
     * Get report data as JSON (for AJAX requests)
     */
    public function getReportData(Request $request)
    {
        $request->validate([
            'type' => 'required|in:attendance,fee_collection,student_performance,teacher_performance,lead_conversion',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'batch_id' => 'nullable|exists:batches,id',
            'student_id' => 'nullable|exists:students,id',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $type = $request->get('type');
        
        switch ($type) {
            case 'attendance':
                $report = $this->reportService->generateAttendanceReport(
                    $request->start_date,
                    $request->end_date,
                    $request->batch_id,
                    $request->student_id
                );
                break;
                
            case 'fee_collection':
                $report = $this->reportService->generateFeeCollectionReport(
                    $request->start_date,
                    $request->end_date,
                    $request->branch_id
                );
                break;
                
            case 'student_performance':
                $report = $this->reportService->generateStudentPerformanceReport(
                    $request->start_date,
                    $request->end_date,
                    $request->batch_id
                );
                break;
                
            case 'teacher_performance':
                $report = $this->reportService->generateTeacherPerformanceReport(
                    $request->start_date,
                    $request->end_date
                );
                break;
                
            case 'lead_conversion':
                $report = $this->reportService->generateLeadConversionReport(
                    $request->start_date,
                    $request->end_date
                );
                break;
                
            default:
                return response()->json(['error' => 'Invalid report type'], 400);
        }

        return response()->json($report);
    }
}