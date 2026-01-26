<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\WhatsAppMessage;
use App\Models\Lead;
use App\Models\Student;
use App\Models\CounsellorTask;
use App\Services\WhatsAppService;
use Carbon\Carbon;

class AutomationAnalyticsService
{
    protected WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Generate comprehensive automation analytics report
     */
    public function generateAnalyticsReport(int $days = 30): array
    {
        $startDate = now()->subDays($days);
        
        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => now()->toDateString(),
                'days' => $days,
            ],
            'automation_effectiveness' => $this->getAutomationEffectiveness($startDate),
            'roi_analysis' => $this->getROIAnalysis($startDate),
            'usage_analytics' => $this->getUsageAnalytics($startDate),
            'optimization_suggestions' => $this->getOptimizationSuggestions($startDate),
            'predictive_insights' => $this->getPredictiveInsights($startDate),
            'generated_at' => now(),
        ];
    }

    /**
     * Get automation effectiveness metrics
     */
    protected function getAutomationEffectiveness(Carbon $startDate): array
    {
        // Overall automation performance
        $overallStats = AutomationLog::where('created_at', '>=', $startDate)
            ->selectRaw('
                COUNT(*) as total_executions,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as successful_executions,
                SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_executions,
                AVG(CAST((julianday(updated_at) - julianday(created_at)) * 86400 AS INTEGER)) as avg_execution_time
            ')
            ->first();

        // Performance by automation type
        $performanceByType = AutomationLog::join('automation_rules', 'automation_logs.rule_id', '=', 'automation_rules.id')
            ->where('automation_logs.created_at', '>=', $startDate)
            ->selectRaw('
                automation_rules.trigger_type,
                COUNT(*) as executions,
                SUM(CASE WHEN automation_logs.status = "completed" THEN 1 ELSE 0 END) as successful,
                ROUND(SUM(CASE WHEN automation_logs.status = "completed" THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as success_rate,
                AVG(CAST((julianday(automation_logs.updated_at) - julianday(automation_logs.created_at)) * 86400 AS INTEGER)) as avg_time
            ')
            ->groupBy('automation_rules.trigger_type')
            ->orderByDesc('executions')
            ->get();

        // Message delivery effectiveness
        $messageStats = WhatsAppMessage::where('created_at', '>=', $startDate)
            ->selectRaw('
                COUNT(*) as total_messages,
                SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered_messages,
                ROUND(SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(*), 0), 2) as delivery_rate,
                AVG(CAST((julianday(delivered_at) - julianday(created_at)) * 86400 AS INTEGER)) as avg_delivery_time
            ')
            ->first();

        return [
            'overall_performance' => [
                'total_executions' => $overallStats->total_executions ?? 0,
                'successful_executions' => $overallStats->successful_executions ?? 0,
                'failed_executions' => $overallStats->failed_executions ?? 0,
                'success_rate' => $overallStats->total_executions > 0 ? 
                    round(($overallStats->successful_executions / $overallStats->total_executions) * 100, 2) : 0,
                'avg_execution_time' => round($overallStats->avg_execution_time ?? 0, 2),
            ],
            'performance_by_type' => $performanceByType->toArray(),
            'message_delivery' => [
                'total_messages' => $messageStats->total_messages ?? 0,
                'delivered_messages' => $messageStats->delivered_messages ?? 0,
                'delivery_rate' => $messageStats->delivery_rate ?? 0,
                'avg_delivery_time' => round($messageStats->avg_delivery_time ?? 0, 2),
            ],
        ];
    }

    /**
     * Calculate ROI for each automation type
     */
    protected function getROIAnalysis(Carbon $startDate): array
    {
        $roiAnalysis = [];

        // Lead automation ROI
        $leadROI = $this->calculateLeadAutomationROI($startDate);
        $roiAnalysis['lead_automation'] = $leadROI;

        // Fee reminder ROI
        $feeROI = $this->calculateFeeReminderROI($startDate);
        $roiAnalysis['fee_reminders'] = $feeROI;

        // Attendance automation ROI
        $attendanceROI = $this->calculateAttendanceAutomationROI($startDate);
        $roiAnalysis['attendance_automation'] = $attendanceROI;

        // Teacher automation ROI
        $teacherROI = $this->calculateTeacherAutomationROI($startDate);
        $roiAnalysis['teacher_automation'] = $teacherROI;

        return $roiAnalysis;
    }

    /**
     * Calculate lead automation ROI
     */
    protected function calculateLeadAutomationROI(Carbon $startDate): array
    {
        $totalLeads = Lead::where('created_at', '>=', $startDate)->count();
        $convertedLeads = Lead::where('created_at', '>=', $startDate)
            ->where('status', 'converted')
            ->count();
        
        $conversionRate = $totalLeads > 0 ? ($convertedLeads / $totalLeads) * 100 : 0;
        
        // Estimate revenue impact (assuming average fee per student)
        $avgFeePerStudent = 50000; // This should come from actual data
        $revenueGenerated = $convertedLeads * $avgFeePerStudent;
        
        // Estimate cost savings (manual follow-up time saved)
        $avgFollowUpTimePerLead = 30; // minutes
        $timeSaved = $totalLeads * $avgFollowUpTimePerLead; // minutes
        $costSavings = ($timeSaved / 60) * 500; // Assuming ₹500/hour cost
        
        return [
            'total_leads_processed' => $totalLeads,
            'converted_leads' => $convertedLeads,
            'conversion_rate' => round($conversionRate, 2),
            'estimated_revenue_generated' => $revenueGenerated,
            'estimated_cost_savings' => $costSavings,
            'total_roi' => $revenueGenerated + $costSavings,
            'roi_per_lead' => $totalLeads > 0 ? round(($revenueGenerated + $costSavings) / $totalLeads, 2) : 0,
        ];
    }

    /**
     * Calculate fee reminder ROI
     */
    protected function calculateFeeReminderROI(Carbon $startDate): array
    {
        // Get fee reminders sent
        $feeReminders = WhatsAppMessage::where('created_at', '>=', $startDate)
            ->where('message_content', 'like', '%fee%')
            ->orWhere('message_content', 'like', '%payment%')
            ->count();
        
        // Estimate collection improvement (this would need actual before/after data)
        $estimatedCollectionImprovement = 15; // 15% improvement
        $avgMonthlyFees = 2000000; // ₹20 lakh monthly fees
        $additionalCollection = ($avgMonthlyFees * $estimatedCollectionImprovement / 100) * ($startDate->diffInDays(now()) / 30);
        
        // Cost of manual reminders
        $manualReminderCost = $feeReminders * 10; // ₹10 per manual reminder
        
        return [
            'reminders_sent' => $feeReminders,
            'estimated_additional_collection' => $additionalCollection,
            'manual_reminder_cost_saved' => $manualReminderCost,
            'total_roi' => $additionalCollection + $manualReminderCost,
            'roi_per_reminder' => $feeReminders > 0 ? round(($additionalCollection + $manualReminderCost) / $feeReminders, 2) : 0,
        ];
    }

    /**
     * Calculate attendance automation ROI
     */
    protected function calculateAttendanceAutomationROI(Carbon $startDate): array
    {
        // Get attendance-related tasks created
        $attendanceTasks = CounsellorTask::where('created_at', '>=', $startDate)
            ->where('task_type', 'attendance_followup')
            ->where('auto_created', true)
            ->count();
        
        // Estimate retention improvement
        $estimatedRetentionImprovement = 10; // 10% improvement
        $avgStudentValue = 50000; // ₹50k per student annually
        $totalStudents = Student::count();
        $retentionValue = ($totalStudents * $estimatedRetentionImprovement / 100) * $avgStudentValue;
        
        // Cost of manual tracking
        $manualTrackingCost = $attendanceTasks * 30; // ₹30 per manual follow-up
        
        return [
            'automated_interventions' => $attendanceTasks,
            'estimated_retention_value' => $retentionValue,
            'manual_tracking_cost_saved' => $manualTrackingCost,
            'total_roi' => $retentionValue + $manualTrackingCost,
            'roi_per_intervention' => $attendanceTasks > 0 ? round(($retentionValue + $manualTrackingCost) / $attendanceTasks, 2) : 0,
        ];
    }

    /**
     * Calculate teacher automation ROI
     */
    protected function calculateTeacherAutomationROI(Carbon $startDate): array
    {
        // Get teacher-related automations
        $teacherAlerts = WhatsAppMessage::where('created_at', '>=', $startDate)
            ->where('message_content', 'like', '%teacher%')
            ->orWhere('message_content', 'like', '%class%')
            ->orWhere('message_content', 'like', '%substitute%')
            ->count();
        
        // Estimate time savings
        $avgTimePerAlert = 15; // 15 minutes saved per alert
        $timeSaved = $teacherAlerts * $avgTimePerAlert; // minutes
        $costSavings = ($timeSaved / 60) * 800; // ₹800/hour for teacher time
        
        // Estimate productivity improvement
        $productivityImprovement = $costSavings * 0.2; // 20% additional productivity
        
        return [
            'automated_alerts' => $teacherAlerts,
            'time_saved_minutes' => $timeSaved,
            'cost_savings' => $costSavings,
            'productivity_improvement' => $productivityImprovement,
            'total_roi' => $costSavings + $productivityImprovement,
            'roi_per_alert' => $teacherAlerts > 0 ? round(($costSavings + $productivityImprovement) / $teacherAlerts, 2) : 0,
        ];
    }

    /**
     * Get usage analytics
     */
    protected function getUsageAnalytics(Carbon $startDate): array
    {
        // Most active automation rules
        $mostActiveRules = AutomationLog::join('automation_rules', 'automation_logs.rule_id', '=', 'automation_rules.id')
            ->where('automation_logs.created_at', '>=', $startDate)
            ->selectRaw('
                automation_rules.name,
                automation_rules.trigger_type,
                COUNT(*) as execution_count,
                SUM(CASE WHEN automation_logs.status = "completed" THEN 1 ELSE 0 END) as success_count
            ')
            ->groupBy('automation_rules.id', 'automation_rules.name', 'automation_rules.trigger_type')
            ->orderByDesc('execution_count')
            ->limit(10)
            ->get();

        // Peak usage hours
        $peakHours = AutomationLog::where('created_at', '>=', $startDate)
            ->selectRaw('strftime("%H", created_at) as hour, COUNT(*) as execution_count')
            ->groupBy('hour')
            ->orderByDesc('execution_count')
            ->limit(5)
            ->get();

        // Usage by day of week
        $usageByDay = AutomationLog::where('created_at', '>=', $startDate)
            ->selectRaw('strftime("%w", created_at) as day_num, COUNT(*) as execution_count')
            ->groupBy('day_num')
            ->orderByDesc('execution_count')
            ->get()
            ->map(function ($item) {
                $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                $item->day_name = $dayNames[$item->day_num] ?? 'Unknown';
                return $item;
            });

        return [
            'most_active_rules' => $mostActiveRules->toArray(),
            'peak_hours' => $peakHours->toArray(),
            'usage_by_day' => $usageByDay->toArray(),
            'total_unique_rules_used' => AutomationLog::join('automation_rules', 'automation_logs.rule_id', '=', 'automation_rules.id')
                ->where('automation_logs.created_at', '>=', $startDate)
                ->distinct('automation_rules.id')
                ->count(),
        ];
    }

    /**
     * Generate optimization suggestions
     */
    protected function getOptimizationSuggestions(Carbon $startDate): array
    {
        $suggestions = [];

        // Analyze failed automations
        $failedRules = AutomationLog::join('automation_rules', 'automation_logs.rule_id', '=', 'automation_rules.id')
            ->where('automation_logs.created_at', '>=', $startDate)
            ->where('automation_logs.status', 'failed')
            ->selectRaw('
                automation_rules.name,
                automation_rules.trigger_type,
                COUNT(*) as failure_count
            ')
            ->groupBy('automation_rules.id', 'automation_rules.name', 'automation_rules.trigger_type')
            ->having('failure_count', '>', 5)
            ->get();

        foreach ($failedRules as $rule) {
            $suggestions[] = [
                'type' => 'reliability',
                'priority' => 'high',
                'rule_name' => $rule->name,
                'issue' => "Rule has {$rule->failure_count} failures",
                'suggestion' => 'Review rule conditions and error handling',
                'impact' => 'Improved automation reliability',
            ];
        }

        // Analyze underutilized rules
        $underutilizedRules = AutomationRule::leftJoin('automation_logs', function ($join) use ($startDate) {
            $join->on('automation_rules.id', '=', 'automation_logs.rule_id')
                 ->where('automation_logs.created_at', '>=', $startDate);
        })
        ->selectRaw('
            automation_rules.name,
            automation_rules.trigger_type,
            COUNT(automation_logs.id) as execution_count
        ')
        ->groupBy('automation_rules.id', 'automation_rules.name', 'automation_rules.trigger_type')
        ->having('execution_count', '<', 5)
        ->get();

        foreach ($underutilizedRules as $rule) {
            $suggestions[] = [
                'type' => 'utilization',
                'priority' => 'medium',
                'rule_name' => $rule->name,
                'issue' => "Rule executed only {$rule->execution_count} times",
                'suggestion' => 'Review rule conditions or consider deactivating',
                'impact' => 'Reduced system overhead',
            ];
        }

        // Analyze message delivery issues
        $lowDeliveryRate = WhatsAppMessage::where('created_at', '>=', $startDate)
            ->selectRaw('
                COUNT(*) as total_messages,
                SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered_messages
            ')
            ->first();

        if ($lowDeliveryRate->total_messages > 0) {
            $deliveryRate = ($lowDeliveryRate->delivered_messages / $lowDeliveryRate->total_messages) * 100;
            
            if ($deliveryRate < 90) {
                $suggestions[] = [
                    'type' => 'delivery',
                    'priority' => 'high',
                    'rule_name' => 'WhatsApp Delivery',
                    'issue' => "Message delivery rate is {$deliveryRate}%",
                    'suggestion' => 'Check WhatsApp API configuration and phone number validity',
                    'impact' => 'Improved communication effectiveness',
                ];
            }
        }

        return $suggestions;
    }

    /**
     * Generate predictive insights
     */
    protected function getPredictiveInsights(Carbon $startDate): array
    {
        $insights = [];

        // Predict automation load trends
        $dailyExecutions = AutomationLog::where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as executions')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        if ($dailyExecutions->count() > 7) {
            $trend = $this->calculateTrend($dailyExecutions->pluck('executions')->toArray());
            
            $insights[] = [
                'type' => 'load_prediction',
                'trend' => $trend > 0 ? 'increasing' : 'decreasing',
                'change_rate' => abs($trend),
                'prediction' => $trend > 0 ? 
                    'Automation load is increasing. Consider scaling resources.' :
                    'Automation load is stable or decreasing.',
            ];
        }

        // Predict peak usage times
        $hourlyUsage = AutomationLog::where('created_at', '>=', $startDate)
            ->selectRaw('strftime("%H", created_at) as hour, COUNT(*) as executions')
            ->groupBy('hour')
            ->orderByDesc('executions')
            ->limit(3)
            ->get();

        $insights[] = [
            'type' => 'peak_usage_prediction',
            'peak_hours' => $hourlyUsage->pluck('hour')->toArray(),
            'prediction' => 'Schedule maintenance and updates outside peak hours: ' . 
                           implode(', ', $hourlyUsage->pluck('hour')->map(fn($h) => $h . ':00')->toArray()),
        ];

        // Predict failure patterns
        $failuresByHour = AutomationLog::where('created_at', '>=', $startDate)
            ->where('status', 'failed')
            ->selectRaw('strftime("%H", created_at) as hour, COUNT(*) as failures')
            ->groupBy('hour')
            ->orderByDesc('failures')
            ->first();

        if ($failuresByHour && $failuresByHour->failures > 5) {
            $insights[] = [
                'type' => 'failure_pattern',
                'peak_failure_hour' => $failuresByHour->hour,
                'failure_count' => $failuresByHour->failures,
                'prediction' => "Most failures occur at {$failuresByHour->hour}:00. Investigate system load or external dependencies.",
            ];
        }

        return $insights;
    }

    /**
     * Calculate trend from array of values
     */
    protected function calculateTrend(array $values): float
    {
        $n = count($values);
        if ($n < 2) return 0;

        $sumX = array_sum(range(1, $n));
        $sumY = array_sum($values);
        $sumXY = 0;
        $sumX2 = 0;

        for ($i = 0; $i < $n; $i++) {
            $x = $i + 1;
            $y = $values[$i];
            $sumXY += $x * $y;
            $sumX2 += $x * $x;
        }

        return ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
    }

    /**
     * Send analytics report to owners
     */
    public function sendAnalyticsReport(array $report): void
    {
        $message = $this->buildAnalyticsMessage($report);
        
        $owners = \App\Models\User::role('owner')->get();
        
        foreach ($owners as $owner) {
            if ($owner->phone) {
                $this->whatsAppService->sendText($owner->phone, $message);
            }
        }

        Log::info('Analytics report sent', [
            'owners_notified' => $owners->count(),
            'report_period' => $report['period'],
        ]);
    }

    /**
     * Build analytics message for WhatsApp
     */
    protected function buildAnalyticsMessage(array $report): string
    {
        $period = $report['period'];
        $effectiveness = $report['automation_effectiveness'];
        $roi = $report['roi_analysis'];

        $message = "📊 Automation Analytics Report\n";
        $message .= "Period: {$period['start_date']} to {$period['end_date']}\n\n";

        $message .= "🎯 Performance Summary:\n";
        $message .= "• Total Executions: {$effectiveness['overall_performance']['total_executions']}\n";
        $message .= "• Success Rate: {$effectiveness['overall_performance']['success_rate']}%\n";
        $message .= "• Message Delivery: {$effectiveness['message_delivery']['delivery_rate']}%\n\n";

        $message .= "💰 ROI Highlights:\n";
        if (isset($roi['lead_automation'])) {
            $message .= "• Lead ROI: ₹" . number_format($roi['lead_automation']['total_roi']) . "\n";
        }
        if (isset($roi['fee_reminders'])) {
            $message .= "• Fee Collection ROI: ₹" . number_format($roi['fee_reminders']['total_roi']) . "\n";
        }

        $message .= "\n🔍 Key Insights:\n";
        foreach (array_slice($report['optimization_suggestions'], 0, 2) as $suggestion) {
            $message .= "• {$suggestion['suggestion']}\n";
        }

        $message .= "\nDetailed report available in dashboard 📱";

        return $message;
    }

    /**
     * Get automation health score
     */
    public function getAutomationHealthScore(): array
    {
        $metrics = [
            'success_rate' => $this->getOverallSuccessRate(),
            'delivery_rate' => $this->getMessageDeliveryRate(),
            'response_time' => $this->getAverageResponseTime(),
            'uptime' => $this->getSystemUptime(),
        ];

        $healthScore = (
            $metrics['success_rate'] * 0.3 +
            $metrics['delivery_rate'] * 0.3 +
            (100 - min(100, $metrics['response_time'])) * 0.2 +
            $metrics['uptime'] * 0.2
        );

        return [
            'health_score' => round($healthScore, 1),
            'metrics' => $metrics,
            'status' => $this->getHealthStatus($healthScore),
            'calculated_at' => now(),
        ];
    }

    /**
     * Get overall success rate
     */
    protected function getOverallSuccessRate(): float
    {
        $stats = AutomationLog::where('created_at', '>=', now()->subDay())
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as successful
            ')
            ->first();

        return $stats->total > 0 ? ($stats->successful / $stats->total) * 100 : 100;
    }

    /**
     * Get message delivery rate
     */
    protected function getMessageDeliveryRate(): float
    {
        $stats = WhatsAppMessage::where('created_at', '>=', now()->subDay())
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered
            ')
            ->first();

        return $stats->total > 0 ? ($stats->delivered / $stats->total) * 100 : 100;
    }

    /**
     * Get average response time
     */
    protected function getAverageResponseTime(): float
    {
        $avgTime = AutomationLog::where('created_at', '>=', now()->subDay())
            ->whereNotNull('updated_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, created_at, updated_at)) as avg_time')
            ->first();

        return $avgTime->avg_time ?? 0;
    }

    /**
     * Get system uptime (simplified)
     */
    protected function getSystemUptime(): float
    {
        // This would require actual uptime monitoring
        // For now, return based on recent activity
        $recentActivity = AutomationLog::where('created_at', '>=', now()->subHour())->count();
        return $recentActivity > 0 ? 99.9 : 95.0;
    }

    /**
     * Get health status based on score
     */
    protected function getHealthStatus(float $score): string
    {
        if ($score >= 95) return 'excellent';
        if ($score >= 85) return 'good';
        if ($score >= 70) return 'fair';
        return 'poor';
    }
}