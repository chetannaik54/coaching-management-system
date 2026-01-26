<?php

namespace App\Console\Commands;

use App\Services\FeeReminderService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class ProcessFeeReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-fee-reminders {--date= : Process fee reminders for specific date (Y-m-d format)}';

    /**
     * The console command description.
     */
    protected $description = 'Process daily fee reminders (advance, due date, overdue alerts)';

    protected FeeReminderService $feeReminderService;

    public function __construct(FeeReminderService $feeReminderService)
    {
        parent::__construct();
        $this->feeReminderService = $feeReminderService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting fee reminder processing...');

        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now();
        
        $this->info("Processing fee reminders for: " . $date->toDateString());

        try {
            $this->feeReminderService->processDailyFeeReminders($date);
            
            // Get and display statistics
            $stats = $this->feeReminderService->getFeeReminderStats(1);
            
            $this->info('✅ Fee reminder processing completed successfully!');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Reminders Sent', $stats['reminders_sent']],
                    ['Overdue Fees', $stats['overdue_fees']],
                    ['Overdue Amount', '₹' . number_format($stats['overdue_amount'])],
                    ['Collection Rate', $stats['collection_rate'] . '%'],
                    ['Tasks Created', $stats['tasks_created']],
                ]
            );
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('❌ Failed to process fee reminders: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}