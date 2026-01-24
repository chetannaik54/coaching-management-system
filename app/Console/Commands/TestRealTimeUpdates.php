<?php

namespace App\Console\Commands;

use App\Events\DashboardDataUpdated;
use App\Events\AttendanceMarked;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Console\Command;

class TestRealTimeUpdates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:realtime {--type=dashboard : Type of test (dashboard, attendance)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test real-time updates functionality';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');

        switch ($type) {
            case 'dashboard':
                $this->testDashboardUpdate();
                break;
            case 'attendance':
                $this->testAttendanceUpdate();
                break;
            default:
                $this->error('Invalid test type. Use --type=dashboard or --type=attendance');
                return 1;
        }

        return 0;
    }

    private function testDashboardUpdate()
    {
        $this->info('Broadcasting dashboard update...');

        $testData = [
            'total_students' => rand(100, 500),
            'attendance_percentage' => rand(70, 95),
            'monthly_collection' => rand(50000, 200000),
            'pending_leads' => rand(5, 25),
        ];

        broadcast(new DashboardDataUpdated($testData, 'test_update'));

        $this->info('Dashboard update broadcasted successfully!');
        $this->line('Test data: ' . json_encode($testData, JSON_PRETTY_PRINT));
    }

    private function testAttendanceUpdate()
    {
        $this->info('Broadcasting attendance update...');

        // Find a student and batch for testing
        $student = Student::first();
        $batch = Batch::first();

        if (!$student || !$batch) {
            $this->error('No student or batch found. Please create test data first.');
            return;
        }

        // Create a test attendance record
        $attendance = new Attendance([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'date' => now()->format('Y-m-d'),
            'status' => 'present',
            'marked_by' => 1, // Assuming user ID 1 exists
        ]);

        // Don't save to database, just broadcast the event
        broadcast(new AttendanceMarked($attendance));

        $this->info('Attendance update broadcasted successfully!');
        $this->line("Student: {$student->name}");
        $this->line("Batch: {$batch->name}");
        $this->line("Status: present");
    }
}