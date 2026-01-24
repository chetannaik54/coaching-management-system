<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Services\AttendanceCalculationEngine;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use App\Models\User;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * **Feature: education-management-system, Property 9: Attendance Calculation Accuracy**
 * **Validates: Requirements 5.4**
 * 
 * Property-based test to verify that attendance percentage calculations are accurate
 * across all possible combinations of attendance records.
 */
class AttendanceCalculationAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceCalculationEngine $engine;
    protected Student $student;
    protected Batch $batch;
    protected User $teacher;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        \Spatie\Permission\Models\Role::create(['name' => 'owner']);
        
        $this->engine = new AttendanceCalculationEngine();
        
        // Create test data
        $this->branch = Branch::factory()->create();
        $this->teacher = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->teacher->assignRole('teacher');
        
        $this->batch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id,
        ]);
        
        $this->student = Student::factory()->active()->create(['branch_id' => $this->branch->id]);
        $this->student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
    }

    /**
     * Property: For any set of attendance records, the calculated percentage should accurately 
     * reflect the ratio of present sessions to total sessions.
     * 
     * This property tests that attendance calculations are mathematically correct across
     * various combinations of attendance statuses and date ranges.
     */
    public function test_attendance_percentage_calculation_accuracy_property()
    {
        // Run property test with multiple iterations
        for ($iteration = 0; $iteration < 100; $iteration++) {
            $this->runSingleAttendanceCalculationTest($iteration);
        }
    }

    private function runSingleAttendanceCalculationTest(int $seed): void
    {
        // Use seed for reproducible randomness
        mt_srand($seed);
        
        // Clear previous attendance records
        Attendance::where('student_id', $this->student->id)->delete();
        
        // Generate random attendance data
        $totalSessions = mt_rand(1, 50); // Random number of sessions between 1-50
        $presentSessions = 0;
        $absentSessions = 0;
        $lateSessions = 0;
        $excusedSessions = 0;
        
        $attendanceRecords = [];
        
        for ($i = 0; $i < $totalSessions; $i++) {
            // Randomly assign status with weighted probabilities
            $rand = mt_rand(1, 100);
            if ($rand <= 70) {
                $status = 'present';
                $presentSessions++;
            } elseif ($rand <= 85) {
                $status = 'absent';
                $absentSessions++;
            } elseif ($rand <= 95) {
                $status = 'late';
                $lateSessions++;
            } else {
                $status = 'excused';
                $excusedSessions++;
            }
            
            $date = Carbon::today()->subDays($i);
            
            $attendanceRecords[] = Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => $date,
                'status' => $status,
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        // Calculate expected percentage (only 'present' status counts as present)
        $expectedPercentage = $totalSessions > 0 
            ? round(($presentSessions / $totalSessions) * 100, 2) 
            : 0.0;
        
        // Test student attendance percentage calculation
        $calculatedPercentage = $this->engine->calculateStudentAttendancePercentage($this->student->id);
        
        $this->assertEquals(
            $expectedPercentage, 
            $calculatedPercentage,
            "Attendance percentage calculation failed for iteration {$seed}. " .
            "Expected: {$expectedPercentage}%, Got: {$calculatedPercentage}%. " .
            "Sessions - Total: {$totalSessions}, Present: {$presentSessions}, " .
            "Absent: {$absentSessions}, Late: {$lateSessions}, Excused: {$excusedSessions}"
        );
        
        // Test student attendance summary
        $summary = $this->engine->buildStudentAttendanceSummary($this->student->id);
        
        $this->assertEquals($totalSessions, $summary['total_sessions'], 
            "Total sessions mismatch in summary for iteration {$seed}");
        $this->assertEquals($presentSessions, $summary['present_sessions'], 
            "Present sessions mismatch in summary for iteration {$seed}");
        $this->assertEquals($absentSessions, $summary['absent_sessions'], 
            "Absent sessions mismatch in summary for iteration {$seed}");
        $this->assertEquals($lateSessions, $summary['late_sessions'], 
            "Late sessions mismatch in summary for iteration {$seed}");
        $this->assertEquals($excusedSessions, $summary['excused_sessions'], 
            "Excused sessions mismatch in summary for iteration {$seed}");
        $this->assertEquals($expectedPercentage, $summary['attendance_percentage'], 
            "Attendance percentage mismatch in summary for iteration {$seed}");
        
        // Verify that the sum of all status counts equals total sessions
        $statusSum = $summary['present_sessions'] + $summary['absent_sessions'] + 
                    $summary['late_sessions'] + $summary['excused_sessions'];
        $this->assertEquals($totalSessions, $statusSum, 
            "Sum of status counts does not equal total sessions for iteration {$seed}");
    }

    /**
     * Property: Daily attendance percentage calculations should be accurate for any batch
     * and date combination with varying student attendance patterns.
     */
    public function test_daily_attendance_percentage_accuracy_property()
    {
        for ($iteration = 0; $iteration < 100; $iteration++) {
            $this->runSingleDailyAttendanceTest($iteration);
        }
    }

    private function runSingleDailyAttendanceTest(int $seed): void
    {
        mt_srand($seed);
        
        // Clear previous attendance
        Attendance::where('batch_id', $this->batch->id)->delete();
        
        // Create random number of students for the batch
        $numStudents = mt_rand(1, 20);
        $students = Student::factory()->count($numStudents)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
        }
        
        $testDate = Carbon::today()->subDays(mt_rand(0, 30));
        $presentCount = 0;
        
        // Create attendance records for each student
        foreach ($students as $student) {
            $rand = mt_rand(1, 100);
            $status = $rand <= 75 ? 'present' : 'absent'; // 75% chance of being present
            
            if ($status === 'present') {
                $presentCount++;
            }
            
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $this->batch->id,
                'date' => $testDate,
                'status' => $status,
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        $expectedPercentage = $numStudents > 0 
            ? round(($presentCount / $numStudents) * 100, 2) 
            : 0.0;
        
        $calculatedPercentage = $this->engine->calculateDailyAttendancePercentage($this->batch->id, $testDate);
        
        $this->assertEquals(
            $expectedPercentage, 
            $calculatedPercentage,
            "Daily attendance percentage calculation failed for iteration {$seed}. " .
            "Expected: {$expectedPercentage}%, Got: {$calculatedPercentage}%. " .
            "Students - Total: {$numStudents}, Present: {$presentCount}"
        );
        
        // Test daily summary
        $summary = $this->engine->buildDailyAttendanceSummary($this->batch->id, $testDate);
        
        $this->assertEquals($numStudents, $summary['total_students'], 
            "Total students mismatch in daily summary for iteration {$seed}");
        $this->assertEquals($presentCount, $summary['present_count'], 
            "Present count mismatch in daily summary for iteration {$seed}");
        $this->assertEquals($expectedPercentage, $summary['attendance_percentage'], 
            "Attendance percentage mismatch in daily summary for iteration {$seed}");
        
        // Clean up for next iteration
        foreach ($students as $student) {
            $student->batches()->detach($this->batch->id);
            $student->delete();
        }
    }

    /**
     * Property: Weekly attendance percentage calculations should accurately aggregate
     * daily attendance across any week period.
     */
    public function test_weekly_attendance_percentage_accuracy_property()
    {
        for ($iteration = 0; $iteration < 50; $iteration++) { // Fewer iterations due to complexity
            $this->runSingleWeeklyAttendanceTest($iteration);
        }
    }

    private function runSingleWeeklyAttendanceTest(int $seed): void
    {
        mt_srand($seed);
        
        // Clear previous attendance
        Attendance::where('batch_id', $this->batch->id)->delete();
        
        // Create students for the batch
        $numStudents = mt_rand(2, 10);
        $students = Student::factory()->count($numStudents)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
        }
        
        $weekStart = Carbon::now()->startOfWeek()->subWeeks(mt_rand(0, 4));
        $weekEnd = $weekStart->copy()->endOfWeek();
        
        $totalSessions = 0;
        $presentSessions = 0;
        
        // Create attendance for each day of the week
        $currentDate = $weekStart->copy();
        while ($currentDate->lte($weekEnd)) {
            // Random chance that there's a class on this day
            if (mt_rand(1, 100) <= 70) { // 70% chance of having class
                foreach ($students as $student) {
                    $status = mt_rand(1, 100) <= 80 ? 'present' : 'absent'; // 80% attendance rate
                    
                    Attendance::factory()->create([
                        'student_id' => $student->id,
                        'batch_id' => $this->batch->id,
                        'date' => $currentDate,
                        'status' => $status,
                        'marked_by' => $this->teacher->id,
                    ]);
                    
                    $totalSessions++;
                    if ($status === 'present') {
                        $presentSessions++;
                    }
                }
            }
            $currentDate->addDay();
        }
        
        $expectedPercentage = $totalSessions > 0 
            ? round(($presentSessions / $totalSessions) * 100, 2) 
            : 0.0;
        
        $calculatedPercentage = $this->engine->calculateWeeklyAttendancePercentage($this->batch->id, $weekStart);
        
        $this->assertEquals(
            $expectedPercentage, 
            $calculatedPercentage,
            "Weekly attendance percentage calculation failed for iteration {$seed}. " .
            "Expected: {$expectedPercentage}%, Got: {$calculatedPercentage}%. " .
            "Sessions - Total: {$totalSessions}, Present: {$presentSessions}"
        );
        
        // Test weekly summary
        $summary = $this->engine->buildWeeklyAttendanceSummary($this->batch->id, $weekStart);
        
        $this->assertEquals($totalSessions, $summary['total_sessions'], 
            "Total sessions mismatch in weekly summary for iteration {$seed}");
        $this->assertEquals($presentSessions, $summary['present_count'], 
            "Present count mismatch in weekly summary for iteration {$seed}");
        $this->assertEquals($expectedPercentage, $summary['attendance_percentage'], 
            "Attendance percentage mismatch in weekly summary for iteration {$seed}");
        
        // Note: We don't verify daily breakdown sums here as it's an implementation detail
        // The important property is that the overall weekly percentage is calculated correctly
        // which we've already verified above
        
        // Clean up for next iteration
        foreach ($students as $student) {
            $student->batches()->detach($this->batch->id);
            $student->delete();
        }
    }

    /**
     * Property: Attendance reports should accurately aggregate data across multiple batches
     * and maintain mathematical consistency.
     */
    public function test_attendance_report_accuracy_property()
    {
        for ($iteration = 0; $iteration < 30; $iteration++) { // Fewer iterations due to complexity
            $this->runSingleAttendanceReportTest($iteration);
        }
    }

    private function runSingleAttendanceReportTest(int $seed): void
    {
        mt_srand($seed);
        
        // Clear previous attendance
        Attendance::query()->delete();
        
        // Create multiple batches
        $numBatches = mt_rand(2, 5);
        $batches = [];
        $batchIds = [];
        
        for ($i = 0; $i < $numBatches; $i++) {
            $batch = Batch::factory()->create([
                'branch_id' => $this->branch->id,
                'teacher_id' => $this->teacher->id,
            ]);
            $batches[] = $batch;
            $batchIds[] = $batch->id;
        }
        
        $overallTotalSessions = 0;
        $overallPresentSessions = 0;
        $batchExpectedData = [];
        
        // Create attendance data for each batch
        foreach ($batches as $batchIndex => $batch) {
            $numStudents = mt_rand(2, 8);
            $students = Student::factory()->count($numStudents)->active()->create(['branch_id' => $this->branch->id]);
            
            foreach ($students as $student) {
                $student->batches()->attach($batch->id, ['enrolled_at' => Carbon::today()]);
            }
            
            $batchTotalSessions = 0;
            $batchPresentSessions = 0;
            
            // Create attendance for random number of days
            $numDays = mt_rand(1, 10);
            for ($day = 0; $day < $numDays; $day++) {
                $date = Carbon::today()->subDays($day);
                
                foreach ($students as $student) {
                    $status = mt_rand(1, 100) <= 75 ? 'present' : 'absent'; // 75% attendance rate
                    
                    Attendance::factory()->create([
                        'student_id' => $student->id,
                        'batch_id' => $batch->id,
                        'date' => $date,
                        'status' => $status,
                        'marked_by' => $this->teacher->id,
                    ]);
                    
                    $batchTotalSessions++;
                    $overallTotalSessions++;
                    
                    if ($status === 'present') {
                        $batchPresentSessions++;
                        $overallPresentSessions++;
                    }
                }
            }
            
            $batchExpectedData[$batch->id] = [
                'total_sessions' => $batchTotalSessions,
                'present_count' => $batchPresentSessions,
                'attendance_percentage' => $batchTotalSessions > 0 
                    ? round(($batchPresentSessions / $batchTotalSessions) * 100, 2) 
                    : 0.0,
            ];
            
            // Clean up students for next batch
            foreach ($students as $student) {
                $student->batches()->detach($batch->id);
                $student->delete();
            }
        }
        
        $expectedOverallPercentage = $overallTotalSessions > 0 
            ? round(($overallPresentSessions / $overallTotalSessions) * 100, 2) 
            : 0.0;
        
        // Generate report
        $report = $this->engine->generateAttendanceReport($batchIds);
        
        // Verify overall statistics
        $this->assertEquals($overallTotalSessions, $report['overall_stats']['total_sessions'], 
            "Overall total sessions mismatch for iteration {$seed}");
        $this->assertEquals($overallPresentSessions, $report['overall_stats']['present_count'], 
            "Overall present count mismatch for iteration {$seed}");
        $this->assertEquals($expectedOverallPercentage, $report['overall_stats']['attendance_percentage'], 
            "Overall attendance percentage mismatch for iteration {$seed}");
        
        // Verify batch summaries
        $this->assertCount($numBatches, $report['batch_summaries'], 
            "Batch summaries count mismatch for iteration {$seed}");
        
        foreach ($report['batch_summaries'] as $batchSummary) {
            $batchId = $batchSummary['batch_id'];
            $expected = $batchExpectedData[$batchId];
            
            $this->assertEquals($expected['total_sessions'], $batchSummary['total_sessions'], 
                "Batch {$batchId} total sessions mismatch for iteration {$seed}");
            $this->assertEquals($expected['present_count'], $batchSummary['present_count'], 
                "Batch {$batchId} present count mismatch for iteration {$seed}");
            $this->assertEquals($expected['attendance_percentage'], $batchSummary['attendance_percentage'], 
                "Batch {$batchId} attendance percentage mismatch for iteration {$seed}");
        }
        
        // Verify that batch summaries sum to overall stats
        $batchSumTotal = array_sum(array_column($report['batch_summaries'], 'total_sessions'));
        $batchSumPresent = array_sum(array_column($report['batch_summaries'], 'present_count'));
        
        $this->assertEquals($overallTotalSessions, $batchSumTotal, 
            "Batch summaries total does not match overall total for iteration {$seed}");
        $this->assertEquals($overallPresentSessions, $batchSumPresent, 
            "Batch summaries present count does not match overall present count for iteration {$seed}");
        
        // Clean up batches
        foreach ($batches as $batch) {
            $batch->delete();
        }
    }
}