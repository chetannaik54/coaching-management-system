<?php

namespace App\Console\Commands;

use App\Services\AttendanceAutomationService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class ProcessAttendanceAutomation extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-attendance {--date= : Process attendance for specific date (Y-m-d format)}';

    /**
     * The console command description.
     */
    protected $description = 'Process daily attendance automation (alerts, tasks, notifications)';

    protected AttendanceAutomationService $attendanceService;

    public function __construct(AttendanceAutomationService $attendanceService)
    {
        parent::__construct();
        $this->attendanceService = $attendanceService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting attendance automation processing...');

        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now();
        
        $this->info("Processing attendance automation for: " . $date->toDateString());

        try {
            $this->attendanceService->processDailyAttendanceSummary($date);
            
            // Get and display statistics
            $stats = $this->attendanceService->getAttendanceStats(1);
            
            $this->info('✅ Attendance automation completed successfully!');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Total Absences Today', $stats['total_absences']],
                    ['Tasks Created', $stats['tasks_created']],
                    ['Chronic Cases', $stats['chronic_cases']],
                    ['Average Attendance', $stats['avg_attendance'] . '%'],
                ]
            );
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('❌ Failed to process attendance automation: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}