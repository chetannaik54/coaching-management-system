<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\AttendanceService;
use App\Services\AttendanceCalculationEngine;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use App\Models\User;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\Collection;

class AttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceService $attendanceService;
    protected AttendanceCalculationEngine $calculationEngine;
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
        
        $this->calculationEngine = new AttendanceCalculationEngine();
        $this->attendanceService = new AttendanceService($this->calculationEngine);
        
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

    public function test_calculate_attendance_percentage_with_no_records()
    {
        $percentage = $this->attendanceService->calculateAttendancePercentage($this->student->id);
        
        $this->assertEquals(0, $percentage);
    }

    public function test_calculate_attendance_percentage_with_all_present()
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

        $percentage = $this->attendanceService->calculateAttendancePercentage($this->student->id);
        
        $this->assertEquals(100.0, $percentage);
    }

    public function test_calculate_attendance_percentage_with_mixed_status()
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

        $percentage = $this->attendanceService->calculateAttendancePercentage($this->student->id);
        
        $this->assertEquals(70.0, $percentage);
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

        $percentage = $this->attendanceService->calculateDailyAttendancePercentage($this->batch->id, $date);
        
        $this->assertEquals(75.0, $percentage);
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

        $percentage = $this->attendanceService->calculateWeeklyAttendancePercentage($this->batch->id, $weekStart);
        
        $this->assertEquals(75.0, $percentage);
    }

    public function test_get_student_attendance_summary()
    {
        // Create mixed attendance records
        Attendance::factory()->create([
            'student_id' => $this->student->id,
            'batch_id' => $this->batch->id,
            'date' => Carbon::today()->subDays(1),
            'status' => 'present',
            'marked_by' => $this->teacher->id,
        ]);
        
        Attendance::factory()->create([
            'student_id' => $this->student->id,
            'batch_id' => $this->batch->id,
            'date' => Carbon::today()->subDays(2),
            'status' => 'absent',
            'marked_by' => $this->teacher->id,
        ]);
        
        Attendance::factory()->create([
            'student_id' => $this->student->id,
            'batch_id' => $this->batch->id,
            'date' => Carbon::today()->subDays(3),
            'status' => 'late',
            'marked_by' => $this->teacher->id,
        ]);

        $summary = $this->attendanceService->getStudentAttendanceSummary($this->student->id);
        
        $this->assertEquals(3, $summary['total_sessions']);
        $this->assertEquals(1, $summary['present_sessions']);
        $this->assertEquals(1, $summary['absent_sessions']);
        $this->assertEquals(1, $summary['late_sessions']);
        $this->assertEquals(0, $summary['excused_sessions']);
        $this->assertEquals(33.33, $summary['attendance_percentage']);
        
        // The new calculation engine includes additional fields
        $this->assertArrayHasKey('student_id', $summary);
        $this->assertArrayHasKey('student_name', $summary);
        $this->assertArrayHasKey('attendance_status', $summary);
        $this->assertArrayHasKey('recent_attendance', $summary);
    }

    public function test_get_batch_attendance_summary()
    {
        $date = Carbon::today();
        
        // Create attendance for multiple students in the batch
        $students = Student::factory()->count(5)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $index => $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
            
            $status = match($index) {
                0, 1, 2 => 'present',
                3 => 'absent',
                4 => 'late',
            };
            
            Attendance::factory()->create([
                'student_id' => $student->id,
                'batch_id' => $this->batch->id,
                'date' => $date,
                'status' => $status,
                'marked_by' => $this->teacher->id,
            ]);
        }

        $summary = $this->attendanceService->getBatchAttendanceSummary($this->batch->id, $date);
        
        $this->assertEquals(5, $summary['total_students']);
        $this->assertEquals(3, $summary['present_count']);
        $this->assertEquals(1, $summary['absent_count']);
        $this->assertEquals(1, $summary['late_count']);
        $this->assertEquals(0, $summary['excused_count']);
        $this->assertEquals(60.0, $summary['attendance_percentage']);
        $this->assertEquals($date->format('Y-m-d'), $summary['date']);
        
        // The new calculation engine includes additional fields
        $this->assertArrayHasKey('batch_id', $summary);
        $this->assertArrayHasKey('batch_name', $summary);
        $this->assertArrayHasKey('day_name', $summary);
        $this->assertArrayHasKey('students', $summary);
    }

    public function test_mark_attendance_with_default_present_status()
    {
        $date = Carbon::today();
        
        $attendance = $this->attendanceService->markAttendance(
            $this->student->id,
            $this->batch->id,
            $date,
            'present', // Default status
            $this->teacher->id
        );
        
        $this->assertInstanceOf(Attendance::class, $attendance);
        $this->assertEquals($this->student->id, $attendance->student_id);
        $this->assertEquals($this->batch->id, $attendance->batch_id);
        $this->assertEquals($date->format('Y-m-d'), $attendance->date->format('Y-m-d'));
        $this->assertEquals('present', $attendance->status);
        $this->assertEquals($this->teacher->id, $attendance->marked_by);
    }

    public function test_mark_attendance_replaces_existing_record()
    {
        $date = Carbon::today();
        
        // Create initial attendance record
        $initialAttendance = Attendance::factory()->create([
            'student_id' => $this->student->id,
            'batch_id' => $this->batch->id,
            'date' => $date,
            'status' => 'absent',
            'marked_by' => $this->teacher->id,
        ]);
        
        // Mark new attendance - should replace the existing one
        $newAttendance = $this->attendanceService->markAttendance(
            $this->student->id,
            $this->batch->id,
            $date,
            'present',
            $this->teacher->id
        );
        
        // Check that only one record exists and it's the new one
        $this->assertEquals(1, Attendance::where('student_id', $this->student->id)
            ->where('batch_id', $this->batch->id)
            ->whereDate('date', $date)
            ->count());
        
        $this->assertEquals('present', $newAttendance->status);
        $this->assertNotEquals($initialAttendance->id, $newAttendance->id);
    }

    public function test_bulk_mark_attendance()
    {
        $date = Carbon::today();
        $students = Student::factory()->count(3)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
        }
        
        $attendanceData = [];
        foreach ($students as $index => $student) {
            $attendanceData[] = [
                'student_id' => $student->id,
                'batch_id' => $this->batch->id,
                'date' => $date->format('Y-m-d'),
                'status' => $index === 0 ? 'present' : 'absent',
                'notes' => 'Bulk marked',
            ];
        }
        
        $result = $this->attendanceService->bulkMarkAttendance($attendanceData, $this->teacher->id);
        
        $this->assertTrue($result);
        
        // Verify all records were created
        $this->assertEquals(3, Attendance::where('batch_id', $this->batch->id)
            ->whereDate('date', $date)
            ->count());
        
        // Verify the first student is marked present
        $firstStudentAttendance = Attendance::where('student_id', $students[0]->id)
            ->whereDate('date', $date)
            ->first();
        
        $this->assertEquals('present', $firstStudentAttendance->status);
        $this->assertEquals('Bulk marked', $firstStudentAttendance->notes);
    }

    public function test_get_low_attendance_students()
    {
        $students = Student::factory()->count(3)->active()->create(['branch_id' => $this->branch->id]);
        
        foreach ($students as $student) {
            $student->batches()->attach($this->batch->id, ['enrolled_at' => Carbon::today()]);
        }
        
        // Create attendance records with different percentages
        // Student 1: 50% attendance (2 present, 2 absent)
        for ($i = 0; $i < 4; $i++) {
            Attendance::factory()->create([
                'student_id' => $students[0]->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i),
                'status' => $i < 2 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        // Student 2: 80% attendance (4 present, 1 absent)
        for ($i = 0; $i < 5; $i++) {
            Attendance::factory()->create([
                'student_id' => $students[1]->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i + 10), // Different dates to avoid conflicts
                'status' => $i < 4 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        // Student 3: 100% attendance (3 present)
        for ($i = 0; $i < 3; $i++) {
            Attendance::factory()->create([
                'student_id' => $students[2]->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i + 20), // Different dates to avoid conflicts
                'status' => 'present',
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        $lowAttendanceStudents = $this->attendanceService->getLowAttendanceStudents(75.0);
        
        // Only student 1 should be returned (50% < 75%)
        // Let's check what we actually get first
        $this->assertGreaterThan(0, $lowAttendanceStudents->count(), 'Should find at least one low attendance student');
        
        // Find the student with 50% attendance
        $student50Percent = $lowAttendanceStudents->firstWhere('id', $students[0]->id);
        $this->assertNotNull($student50Percent, 'Student 1 should be in low attendance list');
        $this->assertEquals(50.0, $student50Percent->attendance_percentage, 'Student 1 should have 50% attendance');
    }

    public function test_get_attendance_stats_for_dashboard_teacher()
    {
        $this->actingAs($this->teacher);
        
        $today = Carbon::today();
        
        // Create attendance records for today
        Attendance::factory()->create([
            'student_id' => $this->student->id,
            'batch_id' => $this->batch->id,
            'date' => $today,
            'status' => 'present',
            'marked_by' => $this->teacher->id,
        ]);
        
        $stats = $this->attendanceService->getAttendanceStatsForDashboard($this->teacher);
        
        $this->assertArrayHasKey('today', $stats);
        $this->assertArrayHasKey('this_week', $stats);
        $this->assertArrayHasKey('this_month', $stats);
        
        $this->assertEquals(1, $stats['today']['total_sessions']);
        $this->assertEquals(1, $stats['today']['present_count']);
        $this->assertEquals(100.0, $stats['today']['attendance_percentage']);
    }

    public function test_get_student_attendance_trends()
    {
        // Create attendance records over the last 7 days
        for ($i = 0; $i < 7; $i++) {
            Attendance::factory()->create([
                'student_id' => $this->student->id,
                'batch_id' => $this->batch->id,
                'date' => Carbon::today()->subDays($i),
                'status' => $i < 5 ? 'present' : 'absent',
                'marked_by' => $this->teacher->id,
            ]);
        }
        
        $trends = $this->attendanceService->getStudentAttendanceTrends($this->student->id, null, 7);
        
        $this->assertCount(8, $trends); // 7 days + today
        
        // Check the structure of trend data
        $firstTrend = $trends[0];
        $this->assertArrayHasKey('date', $firstTrend);
        $this->assertArrayHasKey('day_name', $firstTrend);
        $this->assertArrayHasKey('total_sessions', $firstTrend);
        $this->assertArrayHasKey('present_sessions', $firstTrend);
        $this->assertArrayHasKey('absent_sessions', $firstTrend);
        $this->assertArrayHasKey('attendance_percentage', $firstTrend);
    }
}