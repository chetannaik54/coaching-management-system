<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ScheduleAutomationService;
use Illuminate\Support\Facades\Log;

class ProcessScheduleAutomation extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-schedule 
                            {--changes : Process schedule changes only}
                            {--conflicts : Detect schedule conflicts only}
                            {--reminders : Send daily reminders only}';

    /**
     * The console command description.
     */
    protected $description = 'Process schedule automation including changes, conflicts, and reminders';

    protected ScheduleAutomationService $scheduleAutomationService;

    /**
     * Create a new command instance.
     */
    public function __construct(ScheduleAutomationService $scheduleAutomationService)
    {
        parent::__construct();
        $this->scheduleAutomationService = $scheduleAutomationService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting schedule automation...');
        
        try {
            if ($this->option('changes')) {
                $this->info('Processing schedule changes...');
                $this->scheduleAutomationService->processScheduleChanges();
            } elseif ($this->option('conflicts')) {
                $this->info('Detecting schedule conflicts...');
                $this->scheduleAutomationService->detectScheduleConflicts();
            } elseif ($this->option('reminders')) {
                $this->info('Sending daily schedule reminders...');
                $this->scheduleAutomationService->sendDailyScheduleReminders();
            } else {
                // Process all by default
                $this->info('Processing schedule changes...');
                $this->scheduleAutomationService->processScheduleChanges();
                
                $this->info('Detecting schedule conflicts...');
                $this->scheduleAutomationService->detectScheduleConflicts();
            }
            
            $this->info('Schedule automation completed successfully.');
            
            Log::info('Schedule automation command executed', [
                'changes_only' => $this->option('changes'),
                'conflicts_only' => $this->option('conflicts'),
                'reminders_only' => $this->option('reminders'),
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Schedule automation failed: ' . $e->getMessage());
            
            Log::error('Schedule automation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}