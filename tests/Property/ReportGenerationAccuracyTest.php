<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\FeeRecord;
use App\Models\Fee;
use App\Models\Lead;
use App\Models\Branch;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Carbon\Carbon;

class ReportGenerationAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected $reportService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reportService = app(ReportService::class);
        
        // Create roles
        Role::create(['name' => 'owner']);
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);
    }

    /**
     * Property 15: Report Generation Accuracy
     * 
     * Tests that all generated reports accurately reflect the underlying data
     * and that calculations are mathematically correct across different time periods
     * and filtering criteria.
     */
    public function test_attendance_report_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $student = Student::factory()->create(['branch_id' => $branch->id]);
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        // Create specific attendance pattern: 7 present, 3 absent over 10 days
        $startDate = Carbon::now()->subDays(10);
        for ($i = 0; $i < 10; $i++) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'date' => $startDate->copy()->addDays($i),
                'status' => $i < 7 ? 'present' : 'absent'
            ]);
        }

        // Generate report
        $this->actingAs($admin);
        $report = $this->reportService->generateAttendanceReport(
            $startDate->format('Y-m-d'),
            Carbon::now()->format('Y-m-d'),
            $batch->id
        );

        // Verify accuracy
        $this->assertEquals(10, $report['summary']['total_sessions']);
        $this->assertEquals(7, $report['summary']['present']);
        $this->assertEquals(3, $report['summary']['absent']);
        $this->assertEquals(70.0, $report['summary']['attendance_percentage']);
        
        // Verify student-specific data
        $studentData = collect($report['by_student'])->firstWhere('student.id', $student->id);
        $this->assertNotNull($studentData);
        $this->assertEquals(70.0, $studentData['summary']['attendance_percentage']);
    }

    public function test_fee_collection_report_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $students = Student::factory()->count(3)->create(['branch_id' => $branch->id]);
        
        $startDate = Carbon::now()->startOfMonth();
        $totalCollected = 0;
        $totalPending = 0;
        $totalOverdue = 0;
        
        // Create fee records
        foreach ($students as $index => $student) {
            // Collected fees
            $collectedAmount = 1000 + ($index * 500);
            $totalCollected += $collectedAmount;
            FeeRecord::factory()->create([
                'student_id' => $student->id,
                'amount_paid' => $collectedAmount,
                'payment_date' => $startDate->copy()->addDays($index + 1)
            ]);
            
            // Pending fees
            if ($index < 2) {
                $pendingAmount = 800 + ($index * 200);
                $totalPending += $pendingAmount;
                Fee::factory()->create([
                    'student_id' => $student->id,
                    'amount' => $pendingAmount,
                    'status' => 'pending',
                    'due_date' => Carbon::now()->addDays(10)
                ]);
            }
            
            // Overdue fees
            if ($index === 0) {
                $overdueAmount = 1200;
                $totalOverdue += $overdueAmount;
                Fee::factory()->create([
                    'student_id' => $student->id,
                    'amount' => $overdueAmount,
                    'status' => 'overdue',
                    'due_date' => Carbon::now()->subDays(5)
                ]);
            }
        }

        // Generate report
        $this->actingAs($admin);
        $report = $this->reportService->generateFeeCollectionReport(
            $startDate->format('Y-m-d'),
            Carbon::now()->format('Y-m-d')
        );

        // Verify accuracy
        $this->assertEquals($totalCollected, $report['summary']['total_collected']);
        $this->assertEquals($totalPending, $report['summary']['total_pending']);
        $this->assertEquals($totalOverdue, $report['summary']['total_overdue']);
        $this->assertEquals(3, $report['summary']['collection_count']);
        $this->assertEquals(2, $report['summary']['pending_count']);
        $this->assertEquals(1, $report['summary']['overdue_count']);
    }

    public function test_student_performance_report_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $student = Student::factory()->create(['branch_id' => $branch->id]);
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        // Create attendance (80% - 8 out of 10)
        for ($i = 0; $i < 10; $i++) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'date' => Carbon::now()->subDays($i),
                'status' => $i < 8 ? 'present' : 'absent'
            ]);
        }
        
        // Create assignments and submissions with specific grades
        $assignment1 = Assignment::factory()->create(['batch_id' => $batch->id, 'max_marks' => 100]);
        $assignment2 = Assignment::factory()->create(['batch_id' => $batch->id, 'max_marks' => 100]);
        
        AssignmentSubmission::factory()->create([
            'student_id' => $student->id,
            'assignment_id' => $assignment1->id,
            'grade' => 85,
            'submitted_at' => Carbon::now()->subDays(5)
        ]);
        
        AssignmentSubmission::factory()->create([
            'student_id' => $student->id,
            'assignment_id' => $assignment2->id,
            'grade' => 75,
            'submitted_at' => Carbon::now()->subDays(3)
        ]);

        // Generate report
        $this->actingAs($admin);
        $report = $this->reportService->generateStudentPerformanceReport(
            Carbon::now()->subDays(30)->format('Y-m-d'),
            Carbon::now()->format('Y-m-d'),
            $batch->id
        );

        // Verify accuracy
        $this->assertEquals(1, count($report['students']));
        
        $studentData = $report['students'][0];
        $this->assertEquals($student->id, $studentData['student']->id);
        $this->assertEquals(80.0, $studentData['attendance_percentage']);
        $this->assertEquals(80.0, $studentData['grade_average']); // (85 + 75) / 2
        $this->assertEquals(2, $studentData['assignment_submissions']['submitted']);
        $this->assertEquals(2, $studentData['assignment_submissions']['graded']);
    }

    public function test_teacher_performance_report_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $teacher = User::factory()->create(['branch_id' => $branch->id]);
        $teacher->assignRole('teacher');
        
        // Create batches for teacher
        $batch1 = Batch::factory()->create(['branch_id' => $branch->id, 'teacher_id' => $teacher->id]);
        $batch2 = Batch::factory()->create(['branch_id' => $branch->id, 'teacher_id' => $teacher->id]);
        
        // Create students and enroll them
        $students = Student::factory()->count(6)->create(['branch_id' => $branch->id]);
        
        // Enroll 3 students in each batch
        foreach ($students->take(3) as $student) {
            $batch1->enrollments()->create(['student_id' => $student->id, 'status' => 'active']);
        }
        foreach ($students->skip(3) as $student) {
            $batch2->enrollments()->create(['student_id' => $student->id, 'status' => 'active']);
        }
        
        // Create attendance records (75% overall attendance)
        $totalAttendances = 0;
        $presentAttendances = 0;
        
        foreach ([$batch1, $batch2] as $batch) {
            foreach ($batch->students as $student) {
                for ($i = 0; $i < 4; $i++) {
                    $status = $i < 3 ? 'present' : 'absent'; // 75% attendance
                    Attendance::factory()->create([
                        'student_id' => $student->id,
                        'batch_id' => $batch->id,
                        'date' => Carbon::now()->subDays($i),
                        'status' => $status
                    ]);
                    $totalAttendances++;
                    if ($status === 'present') $presentAttendances++;
                }
            }
        }
        
        // Create assignments
        Assignment::factory()->count(3)->create(['batch_id' => $batch1->id]);
        Assignment::factory()->count(2)->create(['batch_id' => $batch2->id]);

        // Generate report
        $this->actingAs($admin);
        $report = $this->reportService->generateTeacherPerformanceReport(
            Carbon::now()->subDays(30)->format('Y-m-d'),
            Carbon::now()->format('Y-m-d')
        );

        // Verify accuracy
        $this->assertEquals(1, count($report['teachers']));
        
        $teacherData = $report['teachers'][0];
        $this->assertEquals($teacher->id, $teacherData['teacher']->id);
        $this->assertEquals(2, $teacherData['batches_count']);
        $this->assertEquals(6, $teacherData['students_count']);
        $this->assertEquals(75.0, $teacherData['average_attendance']);
        $this->assertEquals(5, $teacherData['assignments_created']);
    }

    public function test_lead_conversion_report_accuracy()
    {
        // Create test data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        // Create leads with specific statuses
        $leads = collect([
            Lead::factory()->create(['branch_id' => $branch->id, 'status' => 'new']),
            Lead::factory()->create(['branch_id' => $branch->id, 'status' => 'contacted']),
            Lead::factory()->create(['branch_id' => $branch->id, 'status' => 'interested']),
            Lead::factory()->create(['branch_id' => $branch->id, 'status' => 'converted']),
            Lead::factory()->create(['branch_id' => $branch->id, 'status' => 'converted']),
            Lead::factory()->create(['branch_id' => $branch->id, 'status' => 'lost']),
        ]);

        // Generate report
        $this->actingAs($admin);
        $report = $this->reportService->generateLeadConversionReport(
            Carbon::now()->subDays(30)->format('Y-m-d'),
            Carbon::now()->format('Y-m-d')
        );

        // Verify accuracy
        $this->assertEquals(6, $report['summary']['total_leads']);
        $this->assertEquals(2, $report['summary']['converted']);
        $this->assertEquals(1, $report['summary']['contacted']);
        $this->assertEquals(1, $report['summary']['lost']);
        $this->assertEquals(33.33, $report['summary']['conversion_rate']); // 2/6 * 100
        
        // Verify status breakdown
        $statusBreakdown = collect($report['by_status']);
        $convertedStatus = $statusBreakdown->firstWhere('status', 'converted');
        $this->assertEquals(2, $convertedStatus['count']);
        $this->assertEquals(33.33, $convertedStatus['percentage']);
    }

    public function test_report_date_filtering_accuracy()
    {
        // Create test data across different time periods
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $student = Student::factory()->create(['branch_id' => $branch->id]);
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        // Create attendance records across 30 days
        for ($i = 0; $i < 30; $i++) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'date' => Carbon::now()->subDays($i),
                'status' => 'present'
            ]);
        }
        
        // Test different date ranges
        $this->actingAs($admin);
        
        // Last 7 days
        $report7Days = $this->reportService->generateAttendanceReport(
            Carbon::now()->subDays(6)->format('Y-m-d'),
            Carbon::now()->format('Y-m-d'),
            $batch->id
        );
        
        // Last 15 days
        $report15Days = $this->reportService->generateAttendanceReport(
            Carbon::now()->subDays(14)->format('Y-m-d'),
            Carbon::now()->format('Y-m-d'),
            $batch->id
        );
        
        // Full 30 days
        $report30Days = $this->reportService->generateAttendanceReport(
            Carbon::now()->subDays(29)->format('Y-m-d'),
            Carbon::now()->format('Y-m-d'),
            $batch->id
        );
        
        // Verify date filtering accuracy
        $this->assertEquals(7, $report7Days['summary']['total_sessions']);
        $this->assertEquals(15, $report15Days['summary']['total_sessions']);
        $this->assertEquals(30, $report30Days['summary']['total_sessions']);
        
        // All should have 100% attendance
        $this->assertEquals(100.0, $report7Days['summary']['attendance_percentage']);
        $this->assertEquals(100.0, $report15Days['summary']['attendance_percentage']);
        $this->assertEquals(100.0, $report30Days['summary']['attendance_percentage']);
    }

    public function test_report_branch_scoping_accuracy()
    {
        // Create multiple branches with data
        $branch1 = Branch::factory()->create();
        $branch2 = Branch::factory()->create();
        
        $admin1 = User::factory()->create(['branch_id' => $branch1->id]);
        $admin1->assignRole('admin');
        
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        
        // Create students in different branches
        $student1 = Student::factory()->create(['branch_id' => $branch1->id]);
        $student2 = Student::factory()->create(['branch_id' => $branch2->id]);
        
        $batch1 = Batch::factory()->create(['branch_id' => $branch1->id]);
        $batch2 = Batch::factory()->create(['branch_id' => $branch2->id]);
        
        // Create attendance for both branches
        Attendance::factory()->create(['student_id' => $student1->id, 'batch_id' => $batch1->id]);
        Attendance::factory()->create(['student_id' => $student2->id, 'batch_id' => $batch2->id]);
        
        // Test admin scoping (should only see branch 1)
        $this->actingAs($admin1);
        $adminReport = $this->reportService->generateAttendanceReport();
        
        // Test owner access (should see all branches)
        $this->actingAs($owner);
        $ownerReport = $this->reportService->generateAttendanceReport();
        
        // Verify scoping accuracy
        $this->assertEquals(1, $adminReport['summary']['total_sessions']);
        $this->assertEquals(2, $ownerReport['summary']['total_sessions']);
        
        // Verify admin only sees their branch's student
        $adminStudentIds = collect($adminReport['by_student'])->pluck('student.id');
        $this->assertTrue($adminStudentIds->contains($student1->id));
        $this->assertFalse($adminStudentIds->contains($student2->id));
        
        // Verify owner sees all students
        $ownerStudentIds = collect($ownerReport['by_student'])->pluck('student.id');
        $this->assertTrue($ownerStudentIds->contains($student1->id));
        $this->assertTrue($ownerStudentIds->contains($student2->id));
    }

    public function test_report_calculations_with_edge_cases()
    {
        // Test with zero data
        $branch = Branch::factory()->create();
        $admin = User::factory()->create(['branch_id' => $branch->id]);
        $admin->assignRole('admin');
        
        $this->actingAs($admin);
        
        // Generate reports with no data
        $attendanceReport = $this->reportService->generateAttendanceReport();
        $feeReport = $this->reportService->generateFeeCollectionReport();
        $performanceReport = $this->reportService->generateStudentPerformanceReport();
        
        // Verify zero data handling
        $this->assertEquals(0, $attendanceReport['summary']['total_sessions']);
        $this->assertEquals(0, $attendanceReport['summary']['attendance_percentage']);
        
        $this->assertEquals(0, $feeReport['summary']['total_collected']);
        $this->assertEquals(0, $feeReport['summary']['collection_count']);
        
        $this->assertEquals(0, count($performanceReport['students']));
        $this->assertEquals(0, $performanceReport['summary']['average_attendance']);
        
        // Test with single data point
        $student = Student::factory()->create(['branch_id' => $branch->id]);
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        Attendance::factory()->create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'status' => 'present'
        ]);
        
        $singleDataReport = $this->reportService->generateAttendanceReport();
        
        // Verify single data point handling
        $this->assertEquals(1, $singleDataReport['summary']['total_sessions']);
        $this->assertEquals(100.0, $singleDataReport['summary']['attendance_percentage']);
    }
}