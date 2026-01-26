<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ClassLoggingService;
use App\Services\TeacherAlertService;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class SendWeeklyTeacherSummaries extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:send-weekly-teacher-summaries';

    /**
     * The console command description.
     */
    protected $description = 'Send weekly summaries to teachers including class logs and risk alerts';

    protected ClassLoggingService $classLoggingService;
    protected TeacherAlertService $teacherAlertService;

    /**
     * Create a new command instance.
     */
    public function __construct(
        ClassLoggingService $classLoggingService,
        TeacherAlertService $teacherAlertService
    ) {
        parent::__construct();
        $this->classLoggingService = $classLoggingService;
        $this->teacherAlertService = $teacherAlertService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting weekly teacher summaries...');
        
        try {
            $teachers = User::role('teacher')->get();

            $summariesSent = 0;
            
            foreach ($teachers as $teacher) {
                // Send class logging summary
                $classLogSuccess = $this->classLoggingService->sendWeeklyClassSummary($teacher);
                
                // Send risk summary
                $riskSummarySuccess = $this->teacherAlertService->sendWeeklyRiskSummary();
                
                if ($classLogSuccess || $riskSummarySuccess) {
                    $summariesSent++;
                }
                
                $this->info("Sent summary to {$teacher->name}");
            }
            
            $this->info("Weekly teacher summaries completed. Sent to {$summariesSent} teachers.");
            
            Log::info('Weekly teacher summaries command executed', [
                'teachers_count' => $teachers->count(),
                'summaries_sent' => $summariesSent,
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Weekly teacher summaries failed: ' . $e->getMessage());
            
            Log::error('Weekly teacher summaries command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}