<?php

namespace App\Console\Commands;

use App\Services\DailySummaryService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class GenerateDailySummary extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:daily-summary {--date= : Generate summary for specific date (Y-m-d format)}';

    /**
     * The console command description.
     */
    protected $description = 'Generate daily summary for all branches and send to owners';

    protected DailySummaryService $summaryService;

    public function __construct(DailySummaryService $summaryService)
    {
        parent::__construct();
        $this->summaryService = $summaryService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting daily summary generation...');

        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now();
        
        $this->info("Generating summaries for: " . $date->toDateString());

        try {
            $this->summaryService->generateDailySummaries($date);
            
            $this->info('✅ Daily summaries generated successfully!');
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('❌ Failed to generate daily summaries: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}