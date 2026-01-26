<?php

namespace App\Console\Commands;

use App\Services\AcademicAutomationService;
use App\Models\Test;
use Illuminate\Console\Command;
use Carbon\Carbon;

class ProcessAcademicAutomation extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-academic {--test-id= : Process specific test ID} {--date= : Process tests published on specific date (Y-m-d format)}';

    /**
     * The console command description.
     */
    protected $description = 'Process academic automation (test results, performance alerts)';

    protected AcademicAutomationService $academicService;

    public function __construct(AcademicAutomationService $academicService)
    {
        parent::__construct();
        $this->academicService = $academicService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting academic automation processing...');

        try {
            if ($testId = $this->option('test-id')) {
                $this->processSpecificTest($testId);
            } else {
                $this->processRecentTests();
            }
            
            // Get and display statistics
            $stats = $this->academicService->getAcademicStats(1);
            
            $this->info('✅ Academic automation completed successfully!');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Results Published', $stats['results_published']],
                    ['Notifications Sent', $stats['notifications_sent']],
                    ['Intervention Tasks', $stats['intervention_tasks']],
                    ['Top Performers', $stats['top_performers']],
                    ['Average Performance', $stats['avg_performance'] . '%'],
                ]
            );
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('❌ Failed to process academic automation: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Process specific test
     */
    protected function processSpecificTest(int $testId): void
    {
        $test = Test::find($testId);
        
        if (!$test) {
            throw new \Exception("Test with ID {$testId} not found");
        }

        $this->info("Processing test: {$test->title}");
        $this->academicService->processTestResultPublication($test);
    }

    /**
     * Process recently published tests
     */
    protected function processRecentTests(): void
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now();
        
        $tests = Test::whereDate('results_published_at', $date)
            ->whereNotNull('results_published_at')
            ->get();

        $this->info("Processing {$tests->count()} tests published on " . $date->toDateString());

        foreach ($tests as $test) {
            $this->info("Processing: {$test->title}");
            $this->academicService->processTestResultPublication($test);
        }
    }
}