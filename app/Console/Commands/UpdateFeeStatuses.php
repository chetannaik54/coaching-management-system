<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\FeeService;
use Illuminate\Support\Facades\Log;

class UpdateFeeStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fees:update-statuses 
                            {--dry-run : Show what would be updated without making changes}
                            {--branch= : Update fees for specific branch only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update fee statuses automatically (Paid, Due, Overdue)';

    protected $feeService;

    /**
     * Create a new command instance.
     */
    public function __construct(FeeService $feeService)
    {
        parent::__construct();
        $this->feeService = $feeService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting fee status update process...');

        $dryRun = $this->option('dry-run');
        $branchId = $this->option('branch');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        try {
            if ($dryRun) {
                $this->performDryRun($branchId);
            } else {
                $results = $this->feeService->calculateAndUpdateAllFeeStatuses();
                $this->displayResults($results);
            }

            $this->info('Fee status update process completed successfully!');

        } catch (\Exception $e) {
            $this->error('Fee status update failed: ' . $e->getMessage());
            Log::error('Fee status update command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }

        return 0;
    }

    /**
     * Perform a dry run to show what would be updated
     */
    protected function performDryRun($branchId = null)
    {
        $this->info('Analyzing fee records...');

        // Get records that would be updated to overdue
        $overdueQuery = \App\Models\FeeRecord::where('due_date', '<', now())
            ->whereIn('status', ['pending', 'partial']);

        if ($branchId) {
            $overdueQuery->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        $overdueRecords = $overdueQuery->with(['student', 'fee'])->get();

        // Get records that need status recalculation
        $recalcQuery = \App\Models\FeeRecord::whereIn('status', ['pending', 'partial', 'overdue']);

        if ($branchId) {
            $recalcQuery->whereHas('student', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        $recalcRecords = $recalcQuery->with(['student', 'fee'])->get();

        $this->table(
            ['Type', 'Count', 'Details'],
            [
                ['Records to mark overdue', $overdueRecords->count(), 'Past due date'],
                ['Records to recalculate', $recalcRecords->count(), 'Status verification'],
            ]
        );

        if ($overdueRecords->count() > 0) {
            $this->info("\nRecords that would be marked as overdue:");
            $this->table(
                ['Student', 'Fee', 'Amount Due', 'Due Date', 'Days Overdue'],
                $overdueRecords->map(function ($record) {
                    return [
                        $record->student->name,
                        $record->fee->name,
                        '₹' . number_format($record->getRemainingAmount(), 2),
                        $record->due_date->format('d M Y'),
                        now()->diffInDays($record->due_date) . ' days'
                    ];
                })->toArray()
            );
        }

        // Show potential status changes
        $statusChanges = [];
        foreach ($recalcRecords as $record) {
            $currentStatus = $record->status;
            $newStatus = $this->feeService->calculateFeeStatus($record);
            
            if ($currentStatus !== $newStatus) {
                $statusChanges[] = [
                    $record->student->name,
                    $record->fee->name,
                    $currentStatus,
                    $newStatus,
                    '₹' . number_format($record->getRemainingAmount(), 2)
                ];
            }
        }

        if (count($statusChanges) > 0) {
            $this->info("\nStatus changes that would be made:");
            $this->table(
                ['Student', 'Fee', 'Current Status', 'New Status', 'Amount Due'],
                $statusChanges
            );
        } else {
            $this->info("\nNo status changes needed for existing records.");
        }
    }

    /**
     * Display the results of the fee status update
     */
    protected function displayResults(array $results)
    {
        $this->info("\nFee Status Update Results:");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total records processed', $results['total_processed']],
                ['Updated to overdue', $results['updated_to_overdue']],
                ['Updated to paid', $results['updated_to_paid']],
                ['Updated to partial', $results['updated_to_partial']],
                ['Errors encountered', count($results['errors'])],
            ]
        );

        if (count($results['errors']) > 0) {
            $this->warn("\nErrors encountered:");
            $this->table(
                ['Fee Record ID', 'Student', 'Error'],
                collect($results['errors'])->map(function ($error) {
                    return [
                        $error['fee_record_id'],
                        $error['student_name'],
                        $error['error']
                    ];
                })->toArray()
            );
        }

        // Log the results
        Log::info('Fee status update completed via command', $results);
    }
}