<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AutomationAnalyticsService;
use Illuminate\Support\Facades\Log;

class GenerateAutomationAnalytics extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:generate-analytics {--days=30 : Number of days to analyze} {--send : Send report to owners}';

    /**
     * The console command description.
     */
    protected $description = 'Generate comprehensive automation analytics report';

    protected AutomationAnalyticsService $analyticsService;

    /**
     * Create a new command instance.
     */
    public function __construct(AutomationAnalyticsService $analyticsService)
    {
        parent::__construct();
        $this->analyticsService = $analyticsService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Generating automation analytics report...');
        
        try {
            $days = (int) $this->option('days');
            $report = $this->analyticsService->generateAnalyticsReport($days);
            
            // Display summary in console
            $this->displayReportSummary($report);
            
            // Send to owners if requested
            if ($this->option('send')) {
                $this->analyticsService->sendAnalyticsReport($report);
                $this->info('Report sent to owners via WhatsApp.');
            }
            
            Log::info('Analytics report generated', [
                'days_analyzed' => $days,
                'sent_to_owners' => $this->option('send'),
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Analytics generation failed: ' . $e->getMessage());
            
            Log::error('Analytics generation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }

    /**
     * Display report summary in console
     */
    protected function displayReportSummary(array $report): void
    {
        $this->info("\n📊 Automation Analytics Summary");
        $this->info("Period: {$report['period']['start_date']} to {$report['period']['end_date']}");
        
        $effectiveness = $report['automation_effectiveness'];
        $this->info("\n🎯 Performance:");
        $this->info("• Total Executions: {$effectiveness['overall_performance']['total_executions']}");
        $this->info("• Success Rate: {$effectiveness['overall_performance']['success_rate']}%");
        $this->info("• Message Delivery Rate: {$effectiveness['message_delivery']['delivery_rate']}%");
        
        $roi = $report['roi_analysis'];
        $this->info("\n💰 ROI Summary:");
        if (isset($roi['lead_automation'])) {
            $this->info("• Lead Automation ROI: ₹" . number_format($roi['lead_automation']['total_roi']));
        }
        if (isset($roi['fee_reminders'])) {
            $this->info("• Fee Reminders ROI: ₹" . number_format($roi['fee_reminders']['total_roi']));
        }
        
        $suggestions = $report['optimization_suggestions'];
        if (!empty($suggestions)) {
            $this->info("\n🔍 Top Optimization Suggestions:");
            foreach (array_slice($suggestions, 0, 3) as $suggestion) {
                $this->info("• {$suggestion['suggestion']}");
            }
        }
        
        $this->info("\nFull report stored in system logs.");
    }
}