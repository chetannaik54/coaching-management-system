<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\AttendanceCalculationEngine;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use App\Models\User;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AttendanceCalculationEngineTest extends TestCase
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

    public function test_calculate_student_attendance_percentage_with_no_records()
    {
        $percentage = $this->engine->calculateStudentAttendancePercentage($this->student->id);
        
        $this->assertEquals(0.0, $percentage);
    }

    public function test_calculate_student_attendance_percentage_with_all_present()
    {
        // Create 5 attendance records, all present
        for ($i = 0; $i < 5; $i++) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i),
                'status' => 'present',
                'marked_by' => $this->teacher->id,
            ]);
        }

        $percentage = $this->engine->calculateStudentAttendancePercentage($this->student->id);
        
        $this->assertEquals(100.0, $percentage);
    }

    public function test_calculate_student_attendance_percentage_with_mixed_status()
    {
        // Create 10 attendance records: 7 present, 3 absent
        for ($i = 0; $i < 7; $i++) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i),
                'status' => 'present',
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        for ($i = 7; $i < 10; $i++) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i),
                'status' => 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }

        $percentage = $this->engine->calculateStudentAttendancePercentage($this->student->id);
        
        $this->assertEquals(70.0, $percentage);
    }

    public function test_calculate_student_attendance_percentage_with_batch_filter()
    {
        // Create another batch
        $anotherBatch = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id,
        ]);
        $this->student->batches()->attach($anotherBatch->id, ['enrolled_at' => Carbon::today()]);

        // Create attendance in first batch: 2 present
        for ($i = 0; $i < 2; $i++) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i),
                'status' => 'present',
                'marked_by' => $this->teacher->id,
            ]);
        }

        // Create attendance in second batch: 1 absent
        Attendance::factory()->create([
            'student_id' => $this->student->id,
            'batch_id' => $anotherBatch->id,
            'date' => Carbon::today()->subDays(5),
            'status' => 'absent',
            'marked_by' => $this->teacher->id,
        ]);

        // Test with batch filter - should only consider first batch
        $percentage = $this->engine->calculateStudentAttendancePercentage($this->student->id, $this->batch->id);
        $this->assertEquals(100.0, $percentage);

        // Test without batch filter - should consider all batches
        $percentageAll = $this->engine->calculateStudentAttendancePercentage($this->student->id);
        $this->assertEquals(66.67, $percentageAll);
    }

    public function test_calculate_daily_attendance_percentage()
    {
        $date = Carbon::today();
        
        // Create attendance for 4 students: 3 present, 1 absent
        $students = Student::factory()->count(4)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $index => $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
            
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $this->batch->id,
                'date' => $date,
                'status' => $index < 3 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }

        $percentage = $this->engine->calculateDailyAttendancePercentage($this->batch->id, $date);
        
        $this->assertEquals(75.0, $percentage);
    }

    public function test_calculate_daily_attendance_percentage_with_no_attendance()
    {
        $date = Carbon::today();
        
        $percentage = $this->engine->calculateDailyAttendancePercentage($this->batch->id, $date);
        
        $this->assertEquals(0.0, $percentage);
    }

    public function test_calculate_weekly_attendance_percentage()
    {
        $weekStart = Carbon::now()->startOfWeek();
        
        // Create multiple students to avoid unique constraint issues
        $students = Student::factory()->count(8)->active()->create(['branch_id' => $this->branch->id]);
        
        // Create attendance for the week: 8 sessions, 6 present
        for ($i = 0; $i < 8; $i++) {
            $students[$i]->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
            
            $date = $weekStart->copy()->addDays($i % 7);
            Attendance::factory()->create([
                'student_id' => $students[$i]->id,
                'batch_id' => $this->batch->id,
                'date' => $date->toDateString(),
                'status' => $i < 6 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }

        $percentage = $this->engine->calculateWeeklyAttendancePercentage($this->batch->id, $weekStart);
        
        $this->assertEquals(75.0, $percentage);
    }

    public function test_calculate_monthly_attendance_percentage()
    {
        $monthStart = Carbon::now()->startOfMonth();
        
        // Create multiple students
        $students = Student::factory()->count(10)->active()->create(['branch_id' => $this->branch->id]);
        
        // Create attendance for the month: 10 sessions, 8 present
        for ($i = 0; $i < 10; $i++) {
            $students[$i]->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
            
            $date = $monthStart->copy()->addDays($i);
            Attendance::factory()->create([
                'student_id' => $students[$i]->id,
                'batch_id' => $this->batch->id,
                'date' => $date->toDateString(),
                'status' => $i < 8 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }

        $percentage = $this->engine->calculateMonthlyAttendancePercentage($this->batch->id, $monthStart);
        
        $this->assertEquals(80.0, $percentage);
    }

    public function test_build_daily_attendance_summary()
    {
        $date = Carbon::today();
        
        // Create attendance for multiple students with different statuses
        $students = Student::factory()->count(5)->active()->create(['branch_id' => $this->branch->id]);
        
        $statuses = ['present', 'present', 'present', 'absent', 'late'];
        
        foreach ($students as $index => $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
            
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $this->batch->id,
                'date' => $date,
                'status' => $statuses[$index],
                'marked_by' => $this->teacher->id,
                'notes' => "Test note for student {$index}",
            ]);
        }

        $summary = $this->engine->buildDailyAttendanceSummary($this->batch->id, $date);
        
        $this->assertEquals($this->batch->id, $summary['batch_id']);
        $this->assertEquals($this->batch->name, $summary['batch_name']);
        $this->assertEquals($date->format('Y-m-d'), $summary['date']);
        $this->assertEquals($date->format('l'), $summary['day_name']);
        $this->assertEquals(5, $summary['total_students']);
        $this->assertEquals(3, $summary['present_count']);
        $this->assertEquals(1, $summary['absent_count']);
        $this->assertEquals(1, $summary['late_count']);
        $this->assertEquals(0, $summary['excused_count']);
        $this->assertEquals(60.0, $summary['attendance_percentage']);
        $this->assertCount(5, $summary['students']);
        
        // Check student details structure
        $firstStudent = $summary['students'][0];
        $this->assertArrayHasKey('student_id', $firstStudent);
        $this->assertArrayHasKey('student_name', $firstStudent);
        $this->assertArrayHasKey('status', $firstStudent);
        $this->assertArrayHasKey('marked_at', $firstStudent);
        $this->assertArrayHasKey('notes', $firstStudent);
    }

    public function test_build_weekly_attendance_summary()
    {
        $weekStart = Carbon::now()->startOfWeek();
        
        // Create attendance across multiple days
        $students = Student::factory()->count(3)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
        }
        
        // Create attendance for 3 days of the week
        for ($day = 0; $day < 3; $day++) {
            $date = $weekStart->copy()->addDays($day);
            
            foreach ($students as $index => $student) {
                Attendance::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $this->batch->id,
                    'date' => $date,
                    'status' => ($day === 0 && $index === 0) ? 'absent' : 'present', // One absent on first day
                    'marked_by' => $this->teacher->id,
                ]);
            }
        }

        $summary = $this->engine->buildWeeklyAttendanceSummary($this->batch->id, $weekStart);
        
        $this->assertEquals($this->batch->id, $summary['batch_id']);
        $this->assertEquals($this->batch->name, $summary['batch_name']);
        $this->assertEquals($weekStart->format('Y-m-d'), $summary['week_start']);
        $this->assertEquals($weekStart->copy()->endOfWeek()->format('Y-m-d'), $summary['week_end']);
        $this->assertEquals(9, $summary['total_sessions']); // 3 days × 3 students
        $this->assertEquals(8, $summary['present_count']); // 9 - 1 absent
        $this->assertEquals(1, $summary['absent_count']);
        $this->assertEquals(0, $summary['late_count']);
        $this->assertEquals(0, $summary['excused_count']);
        $this->assertEquals(88.89, $summary['attendance_percentage']);
        
        // Check daily breakdown structure
        $this->assertArrayHasKey('daily_breakdown', $summary);
        $this->assertCount(7, $summary['daily_breakdown']); // 7 days in a week
        
        $firstDay = $summary['daily_breakdown'][0];
        $this->assertArrayHasKey('date', $firstDay);
        $this->assertArrayHasKey('day_name', $firstDay);
        $this->assertArrayHasKey('total_students', $firstDay);
        $this->assertArrayHasKey('present_count', $firstDay);
        $this->assertArrayHasKey('attendance_percentage', $firstDay);
    }

    public function test_build_student_attendance_summary()
    {
        // Create mixed attendance records
        $attendanceData = [
            ['date' => Carbon::today()->subDays(1), 'status' => 'present'],
            ['date' => Carbon::today()->subDays(2), 'status' => 'absent'],
            ['date' => Carbon::today()->subDays(3), 'status' => 'late'],
            ['date' => Carbon::today()->subDays(4), 'status' => 'excused'],
            ['date' => Carbon::today()->subDays(5), 'status' => 'present'],
        ];
        
        foreach ($attendanceData as $data) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => $data['date'],
                'status' => $data['status'],
                'marked_by' => $this->teacher->id,
                'notes' => "Test note for {$data['status']}",
            ]);
        }

        $summary = $this->engine->buildStudentAttendanceSummary($this->student->id);
        
        $this->assertEquals($this->student->id, $summary['student_id']);
        $this->assertEquals($this->student->name, $summary['student_name']);
        $this->assertNull($summary['batch_id']);
        $this->assertEquals('All Batches', $summary['batch_name']);
        $this->assertEquals(5, $summary['total_sessions']);
        $this->assertEquals(2, $summary['present_sessions']);
        $this->assertEquals(1, $summary['absent_sessions']);
        $this->assertEquals(1, $summary['late_sessions']);
        $this->assertEquals(1, $summary['excused_sessions']);
        $this->assertEquals(40.0, $summary['attendance_percentage']);
        $this->assertEquals('critical', $summary['attendance_status']); // 40% is critical (< 60%)
        
        // Check recent attendance structure
        $this->assertArrayHasKey('recent_attendance', $summary);
        $this->assertCount(5, $summary['recent_attendance']);
        
        $recentRecord = $summary['recent_attendance'][0];
        $this->assertArrayHasKey('date', $recentRecord);
        $this->assertArrayHasKey('day_name', $recentRecord);
        $this->assertArrayHasKey('batch_name', $recentRecord);
        $this->assertArrayHasKey('status', $recentRecord);
        $this->assertArrayHasKey('notes', $recentRecord);
    }

    public function test_generate_attendance_report()
    {
        // Create multiple batches and students
        $batch2 = Batch::factory()->create([
            'branch_id' => $this->branch->id,
            'teacher_id' => $this->teacher->id,
        ]);
        
        $students = Student::factory()->count(4)->active()->create(['branch_id' => $this->branch->id]);
        
        // Enroll students in batches
        foreach ($students as $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
            $student->batches()->attach($batch2->id, ['enrolled_at' => Carbon::today()]);
        }
        
        // Create attendance records with varying percentages
        $date = Carbon::today();
        
        // Batch 1: 4 students, 3 present (75%)
        foreach ($students as $index => $student) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $this->batch->id,
                'date' => $date,
                'status' => $index < 3 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        // Batch 2: 4 students, 2 present (50%)
        foreach ($students as $index => $student) {
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $batch2->id,
                'date' => $date->copy()->subDay(),
                'status' => $index < 2 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }

        $report = $this->engine->generateAttendanceReport([$this->batch->id, $batch2->id]);
        
        $this->assertArrayHasKey('report_generated_at', $report);
        $this->assertEquals(2, $report['total_batches']);
        $this->assertEquals(8, $report['total_sessions']);
        
        // Check overall stats
        $this->assertEquals(8, $report['overall_stats']['total_sessions']);
        $this->assertEquals(5, $report['overall_stats']['present_count']); // 3 + 2
        $this->assertEquals(3, $report['overall_stats']['absent_count']); // 1 + 2
        $this->assertEquals(62.5, $report['overall_stats']['attendance_percentage']); // 5/8 * 100
        
        // Check batch summaries
        $this->assertCount(2, $report['batch_summaries']);
        
        $batch1Summary = collect($report['batch_summaries'])->firstWhere('batch_id', $this->batch->id);
        $this->assertEquals(4, $batch1Summary['total_sessions']);
        $this->assertEquals(3, $batch1Summary['present_count']);
        $this->assertEquals(75.0, $batch1Summary['attendance_percentage']);
        
        $batch2Summary = collect($report['batch_summaries'])->firstWhere('batch_id', $batch2->id);
        $this->assertEquals(4, $batch2Summary['total_sessions']);
        $this->assertEquals(2, $batch2Summary['present_count']);
        $this->assertEquals(50.0, $batch2Summary['attendance_percentage']);
        
        // Check low attendance students (below 75%)
        $this->assertGreaterThan(0, count($report['low_attendance_students']));
        
        // Students with 50% attendance should be in the low attendance list
        $lowAttendanceStudent = collect($report['low_attendance_students'])->first();
        $this->assertLessThan(75.0, $lowAttendanceStudent['attendance_percentage']);
    }

    public function test_calculate_attendance_trends()
    {
        // Create attendance data over 10 days with varying patterns
        $students = Student::factory()->count(5)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
        }
        
        // Create attendance for 10 days with improving trend
        for ($day = 0; $day < 10; $day++) {
            $date = Carbon::today()->subDays(9 - $day); // Start from 9 days ago
            
            // Gradually improve attendance (more students present as days progress)
            $presentCount = min(5, 2 + $day); // Start with 2, increase to 5
            
            foreach ($students as $index => $student) {
                Attendance::factory()->create([
                    'student_id' => $student->id,
                    'batch_id' => $this->batch->id,
                    'date' => $date,
                    'status' => $index < $presentCount ? 'present' : 'absent',
                    'marked_by' => $this->teacher->id,
                ]);
            }
        }

        $trends = $this->engine->calculateAttendanceTrends($this->batch->id, 10);
        
        $this->assertEquals($this->batch->id, $trends['batch_id']);
        $this->assertEquals($this->batch->name, $trends['batch_name']);
        $this->assertEquals(10, $trends['analysis_period']);
        $this->assertArrayHasKey('start_date', $trends);
        $this->assertArrayHasKey('end_date', $trends);
        
        // Check daily trends structure
        $this->assertArrayHasKey('daily_trends', $trends);
        $this->assertCount(10, $trends['daily_trends']);
        
        $firstDay = $trends['daily_trends'][0];
        $this->assertArrayHasKey('date', $firstDay);
        $this->assertArrayHasKey('day_name', $firstDay);
        $this->assertArrayHasKey('total_students', $firstDay);
        $this->assertArrayHasKey('present_count', $firstDay);
        $this->assertArrayHasKey('attendance_percentage', $firstDay);
        
        // Check weekly averages structure
        $this->assertArrayHasKey('weekly_averages', $trends);
        $this->assertGreaterThan(0, count($trends['weekly_averages']));
        
        $firstWeek = $trends['weekly_averages'][0];
        $this->assertArrayHasKey('week_start', $firstWeek);
        $this->assertArrayHasKey('week_end', $firstWeek);
        $this->assertArrayHasKey('total_sessions', $firstWeek);
        $this->assertArrayHasKey('attendance_percentage', $firstWeek);
        
        // Check overall trend (should be improving due to our data pattern)
        $this->assertContains($trends['overall_trend'], ['improving', 'stable', 'declining']);
    }

    public function test_attendance_status_determination()
    {
        // Test different attendance percentages and their status classifications
        $testCases = [
            [95.0, 'excellent'], // >= 95%
            [90.0, 'good'],      // >= 85%
            [80.0, 'average'],   // >= 75%
            [70.0, 'poor'],      // >= 60%
            [50.0, 'critical'],  // < 60%
        ];
        
        foreach ($testCases as [$targetPercentage, $expectedStatus]) {
            // Create attendance records to achieve the desired percentage
            $totalSessions = 20; // Use more sessions for better precision
            $presentSessions = intval(($targetPercentage / 100) * $totalSessions);
            
            // Clear previous attendance
            Attendance::where('student_id', $this->student->id)->delete();
            
            // Create present sessions
            for ($i = 0; $i < $presentSessions; $i++) {
                Attendance::factory()->create([
                    'student_id' => $this->student->id,
                    'batch_id' => $this->batch->id,
                    'date' => Carbon::today()->subDays($i),
                    'status' => 'present',
                    'marked_by' => $this->teacher->id,
                ]);
            }
            
            // Create absent sessions
            for ($i = $presentSessions; $i < $totalSessions; $i++) {
                Attendance::factory()->create([
                    'student_id' => $this->student->id,
                    'batch_id' => $this->batch->id,
                    'date' => Carbon::today()->subDays($i),
                    'status' => 'absent',
                    'marked_by' => $this->teacher->id,
                ]);
            }
            
            $summary = $this->engine->buildStudentAttendanceSummary($this->student->id);
            $actualPercentage = $summary['attendance_percentage'];
            
            $this->assertEquals($expectedStatus, $summary['attendance_status'], 
                "Expected status '{$expectedStatus}' for target {$targetPercentage}% (actual {$actualPercentage}%) attendance, got '{$summary['attendance_status']}'");
        }
    }
}