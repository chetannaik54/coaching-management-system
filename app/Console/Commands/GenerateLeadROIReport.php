<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\LeadAutomationService;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;

class GenerateLeadROIReport extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:generate-lead-roi-report {--days=30 : Number of days to analyze}';

    /**
     * The console command description.
     */
    protected $description = 'Generate and send lead source ROI report to owners';

    protected LeadAutomationService $leadAutomationService;
    protected WhatsAppService $whatsAppService;

    /**
     * Create a new command instance.
     */
    public function __construct(
        LeadAutomationService $leadAutomationService,
        WhatsAppService $whatsAppService
    ) {
        parent::__construct();
        $this->leadAutomationService = $leadAutomationService;
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Generating lead ROI report...');
        
        try {
            $days = (int) $this->option('days');
            $roiData = $this->leadAutomationService->calculateLeadSourceROI($days);
            
            if (empty($roiData)) {
                $this->info('No lead data found for the specified period.');
                return Command::SUCCESS;
            }
            
            $this->sendROIReportToOwners($roiData, $days);
            
            $this->info('Lead ROI report generated and sent successfully.');
            
            Log::info('Lead ROI report command executed', [
                'days_analyzed' => $days,
                'sources_analyzed' => count($roiData),
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Lead ROI report generation failed: ' . $e->getMessage());
            
            Log::error('Lead ROI report command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }

    /**
     * Send ROI report to owners
     */
    protected function sendROIReportToOwners(array $roiData, int $days): void
    {
        $owners = User::role('owner')->get();
        
        foreach ($owners as $owner) {
            if ($owner->phone) {
                $message = $this->buildROIReportMessage($roiData, $days);
                $this->whatsAppService->sendText($owner->phone, $message);
            }
        }
    }

    /**
     * Build ROI report message
     */
    protected function buildROIReportMessage(array $roiData, int $days): string
    {
        $message = "📊 Lead Source ROI Report ({$days} days)\n\n";
        
        $totalLeads = array_sum(array_column($roiData, 'total_leads'));
        $totalConversions = array_sum(array_column($roiData, 'converted_leads'));
        $overallConversionRate = $totalLeads > 0 ? round(($totalConversions / $totalLeads) * 100, 1) : 0;
        
        $message .= "📈 Overall Performance:\n";
        $message .= "• Total Leads: {$totalLeads}\n";
        $message .= "• Conversions: {$totalConversions}\n";
        $message .= "• Conversion Rate: {$overallConversionRate}%\n\n";
        
        $message .= "🎯 Source Performance:\n";
        
        foreach (array_slice($roiData, 0, 5) as $index => $source) {
            $rank = $index + 1;
            $emoji = $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : '📍'));
            
            $message .= "{$emoji} " . ucfirst($source['source']) . "\n";
            $message .= "   Leads: {$source['total_leads']} | Conversions: {$source['converted_leads']}\n";
            $message .= "   Rate: {$source['conversion_rate']}% | ROI Score: " . round($source['roi_score'], 1) . "\n\n";
        }
        
        // Recommendations
        $bestSource = $roiData[0];
        $worstSource = end($roiData);
        
        $message .= "💡 Recommendations:\n";
        $message .= "• Focus more on: " . ucfirst($bestSource['source']) . " ({$bestSource['conversion_rate']}%)\n";
        
        if ($worstSource['conversion_rate'] < 5) {
            $message .= "• Review strategy for: " . ucfirst($worstSource['source']) . " ({$worstSource['conversion_rate']}%)\n";
        }
        
        $message .= "\nOptimize your lead sources for better ROI! 🚀";
        
        return $message;
    }
}