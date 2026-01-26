<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TeacherAlertService;
use Illuminate\Support\Facades\Log;

class ProcessTeacherAlerts extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-teacher-alerts {--immediate : Process immediate critical alerts only}';

    /**
     * The console command description.
     */
    protected $description = 'Process student risk detection and send alerts to teachers';

    protected TeacherAlertService $teacherAlertService;

    /**
     * Create a new command instance.
     */
    public function __construct(TeacherAlertService $teacherAlertService)
    {
        parent::__construct();
        $this->teacherAlertService = $teacherAlertService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting teacher alerts automation...');
        
        try {
            if ($this->option('immediate')) {
                $this->info('Processing immediate critical alerts...');
                $this->teacherAlertService->processImmediateRiskAlerts();
            } else {
                $this->info('Processing student risk detection...');
                $this->teacherAlertService->processStudentRiskDetection();
            }
            
            $this->info('Teacher alerts automation completed successfully.');
            
            Log::info('Teacher alerts automation command executed', [
                'immediate_only' => $this->option('immediate'),
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Teacher alerts automation failed: ' . $e->getMessage());
            
            Log::error('Teacher alerts automation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}