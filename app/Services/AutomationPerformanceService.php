<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\AutomationLog;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppService;
use Carbon\Carbon;

class AutomationPerformanceService
{
    protected WhatsAppService $whatsAppService;
    protected AutomationCacheService $cacheService;

    public function __construct(
        WhatsAppService $whatsAppService,
        AutomationCacheService $cacheService
    ) {
        $this->whatsAppService = $whatsAppService;
        $this->cacheService = $cacheService;
    }

    /**
     * Monitor automation performance and send alerts if needed
     */
    public function monitorPerformance(): void
    {
        $metrics = $this->collectPerformanceMetrics();
        $alerts = $this->analyzeMetrics($metrics);
        
        if (!empty($alerts)) {
            $this->sendPerformanceAlerts($alerts);
        }
        
        // Store metrics for historical analysis
        $this->storeMetrics($metrics);
        
        Log::info('Performance monitoring completed', [
            'metrics_collected' => count($metrics),
            'alerts_generated' => count($alerts),
        ]);
    }

    /**
     * Collect comprehensive performance metrics
     */
    public function collectPerformanceMetrics(): array
    {
        $metrics = [];
        
        // Automation execution metrics
        $metrics['automation'] = $this->getAutomationMetrics();
        
        // WhatsApp delivery metrics
        $metrics['whatsapp'] = $this->getWhatsAppMetrics();
        
        // Database performance metrics
        $metrics['database'] = $this->getDatabaseMetrics();
        
        // Queue performance metrics
        $metrics['queue'] = $this->getQueueMetrics();
        
        // System resource metrics
        $metrics['system'] = $this->getSystemMetrics();
        
        return $metrics;
    }

    /**
     * Get automation execution metrics
     */
    protected function getAutomationMetrics(): array
    {
        $last24Hours = now()->subDay();
        
        $stats = AutomationLog::where('created_at', '>=', $last24Hours)
            ->selectRaw('
                COUNT(*) as total_executions,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as successful_executions,
                SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_executions,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_executions,
                AVG(CAST((julianday(updated_at) - julianday(created_at)) * 86400 AS INTEGER)) as avg_execution_time
            ')
            ->first();
        
        $successRate = $stats->total_executions > 0 ? 
            ($stats->successful_executions / $stats->total_executions) * 100 : 0;
        
        return [
            'total_executions' => $stats->total_executions ?? 0,
            'successful_executions' => $stats->successful_executions ?? 0,
            'failed_executions' => $stats->failed_executions ?? 0,
            'pending_executions' => $stats->pending_executions ?? 0,
            'success_rate' => round($successRate, 2),
            'avg_execution_time' => round($stats->avg_execution_time ?? 0, 2),
        ];
    }

    /**
     * Get WhatsApp delivery metrics
     */
    protected function getWhatsAppMetrics(): array
    {
        $last24Hours = now()->subDay();
        
        $stats = WhatsAppMessage::where('created_at', '>=', $last24Hours)
            ->selectRaw('
                COUNT(*) as total_messages,
                SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent_messages,
                SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered_messages,
                SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_messages,
                SUM(CASE WHEN status = "queued" THEN 1 ELSE 0 END) as queued_messages,
                AVG(CAST((julianday(sent_at) - julianday(created_at)) * 86400 AS INTEGER)) as avg_send_time,
                AVG(CAST((julianday(delivered_at) - julianday(sent_at)) * 86400 AS INTEGER)) as avg_delivery_time
            ')
            ->first();
        
        $deliveryRate = $stats->total_messages > 0 ? 
            ($stats->delivered_messages / $stats->total_messages) * 100 : 0;
        
        return [
            'total_messages' => $stats->total_messages ?? 0,
            'sent_messages' => $stats->sent_messages ?? 0,
            'delivered_messages' => $stats->delivered_messages ?? 0,
            'failed_messages' => $stats->failed_messages ?? 0,
            'queued_messages' => $stats->queued_messages ?? 0,
            'delivery_rate' => round($deliveryRate, 2),
            'avg_send_time' => round($stats->avg_send_time ?? 0, 2),
            'avg_delivery_time' => round($stats->avg_delivery_time ?? 0, 2),
        ];
    }

    /**
     * Get database performance metrics
     */
    protected function getDatabaseMetrics(): array
    {
        $slowQueries = $this->getSlowQueries();
        $connectionStats = $this->getDatabaseConnectionStats();
        
        return [
            'slow_queries_count' => count($slowQueries),
            'avg_query_time' => $this->getAverageQueryTime(),
            'active_connections' => $connectionStats['active_connections'] ?? 0,
            'max_connections' => $connectionStats['max_connections'] ?? 0,
            'connection_usage' => $connectionStats['usage_percentage'] ?? 0,
        ];
    }

    /**
     * Get queue performance metrics
     */
    protected function getQueueMetrics(): array
    {
        $queueStats = DB::table('jobs')
            ->selectRaw('
                COUNT(*) as total_jobs,
                SUM(CASE WHEN attempts = 0 THEN 1 ELSE 0 END) as pending_jobs,
                SUM(CASE WHEN attempts > 0 THEN 1 ELSE 0 END) as processing_jobs,
                MAX(attempts) as max_attempts,
                AVG(attempts) as avg_attempts
            ')
            ->first();
        
        $failedJobs = DB::table('failed_jobs')
            ->where('failed_at', '>=', now()->subDay())
            ->count();
        
        return [
            'total_jobs' => $queueStats->total_jobs ?? 0,
            'pending_jobs' => $queueStats->pending_jobs ?? 0,
            'processing_jobs' => $queueStats->processing_jobs ?? 0,
            'failed_jobs' => $failedJobs,
            'max_attempts' => $queueStats->max_attempts ?? 0,
            'avg_attempts' => round($queueStats->avg_attempts ?? 0, 2),
        ];
    }

    /**
     * Get system resource metrics
     */
    protected function getSystemMetrics(): array
    {
        return [
            'memory_usage' => $this->getMemoryUsage(),
            'cpu_usage' => $this->getCpuUsage(),
            'disk_usage' => $this->getDiskUsage(),
            'cache_hit_rate' => $this->getCacheHitRate(),
        ];
    }

    /**
     * Analyze metrics and generate alerts
     */
    protected function analyzeMetrics(array $metrics): array
    {
        $alerts = [];
        
        // Check automation success rate
        if ($metrics['automation']['success_rate'] < 95) {
            $alerts[] = [
                'type' => 'automation_failure',
                'severity' => 'high',
                'message' => "Automation success rate is {$metrics['automation']['success_rate']}% (below 95% threshold)",
                'metric' => $metrics['automation']['success_rate'],
                'threshold' => 95,
            ];
        }
        
        // Check WhatsApp delivery rate
        if ($metrics['whatsapp']['delivery_rate'] < 90) {
            $alerts[] = [
                'type' => 'whatsapp_delivery',
                'severity' => 'high',
                'message' => "WhatsApp delivery rate is {$metrics['whatsapp']['delivery_rate']}% (below 90% threshold)",
                'metric' => $metrics['whatsapp']['delivery_rate'],
                'threshold' => 90,
            ];
        }
        
        // Check queue backlog
        if ($metrics['queue']['pending_jobs'] > 100) {
            $alerts[] = [
                'type' => 'queue_backlog',
                'severity' => 'medium',
                'message' => "Queue has {$metrics['queue']['pending_jobs']} pending jobs (above 100 threshold)",
                'metric' => $metrics['queue']['pending_jobs'],
                'threshold' => 100,
            ];
        }
        
        // Check failed jobs
        if ($metrics['queue']['failed_jobs'] > 10) {
            $alerts[] = [
                'type' => 'failed_jobs',
                'severity' => 'high',
                'message' => "Found {$metrics['queue']['failed_jobs']} failed jobs in last 24 hours (above 10 threshold)",
                'metric' => $metrics['queue']['failed_jobs'],
                'threshold' => 10,
            ];
        }
        
        // Check database performance
        if ($metrics['database']['slow_queries_count'] > 20) {
            $alerts[] = [
                'type' => 'slow_queries',
                'severity' => 'medium',
                'message' => "Found {$metrics['database']['slow_queries_count']} slow queries (above 20 threshold)",
                'metric' => $metrics['database']['slow_queries_count'],
                'threshold' => 20,
            ];
        }
        
        // Check memory usage
        if ($metrics['system']['memory_usage'] > 85) {
            $alerts[] = [
                'type' => 'memory_usage',
                'severity' => 'high',
                'message' => "Memory usage is {$metrics['system']['memory_usage']}% (above 85% threshold)",
                'metric' => $metrics['system']['memory_usage'],
                'threshold' => 85,
            ];
        }
        
        return $alerts;
    }

    /**
     * Send performance alerts to administrators
     */
    protected function sendPerformanceAlerts(array $alerts): void
    {
        $highSeverityAlerts = array_filter($alerts, fn($alert) => $alert['severity'] === 'high');
        $mediumSeverityAlerts = array_filter($alerts, fn($alert) => $alert['severity'] === 'medium');
        
        if (!empty($highSeverityAlerts)) {
            $this->sendHighSeverityAlert($highSeverityAlerts);
        }
        
        if (!empty($mediumSeverityAlerts)) {
            $this->sendMediumSeverityAlert($mediumSeverityAlerts);
        }
    }

    /**
     * Send high severity alert
     */
    protected function sendHighSeverityAlert(array $alerts): void
    {
        $message = "🚨 URGENT: Automation System Alert\n\n";
        $message .= "Critical performance issues detected:\n\n";
        
        foreach ($alerts as $alert) {
            $message .= "❌ {$alert['message']}\n";
        }
        
        $message .= "\nImmediate attention required!\n";
        $message .= "Check system logs and take corrective action.";
        
        // Send to owners and admins
        $this->sendAlertToAdministrators($message, 'urgent');
    }

    /**
     * Send medium severity alert
     */
    protected function sendMediumSeverityAlert(array $alerts): void
    {
        $message = "⚠️ Automation System Warning\n\n";
        $message .= "Performance issues detected:\n\n";
        
        foreach ($alerts as $alert) {
            $message .= "⚠️ {$alert['message']}\n";
        }
        
        $message .= "\nPlease review and optimize as needed.";
        
        // Send to admins only
        $this->sendAlertToAdministrators($message, 'warning');
    }

    /**
     * Send alert to administrators
     */
    protected function sendAlertToAdministrators(string $message, string $priority): void
    {
        $admins = \App\Models\User::role(['owner', 'admin'])->get();
        
        foreach ($admins as $admin) {
            if ($admin->phone) {
                $this->whatsAppService->sendText($admin->phone, $message);
            }
        }
        
        Log::warning('Performance alert sent', [
            'priority' => $priority,
            'admins_notified' => $admins->count(),
        ]);
    }

    /**
     * Store metrics for historical analysis
     */
    protected function storeMetrics(array $metrics): void
    {
        DB::table('automation_performance_metrics')->insert([
            'recorded_at' => now(),
            'automation_metrics' => json_encode($metrics['automation']),
            'whatsapp_metrics' => json_encode($metrics['whatsapp']),
            'database_metrics' => json_encode($metrics['database']),
            'queue_metrics' => json_encode($metrics['queue']),
            'system_metrics' => json_encode($metrics['system']),
            'created_at' => now(),
        ]);
    }

    /**
     * Get performance trends
     */
    public function getPerformanceTrends(int $days = 7): array
    {
        $trends = DB::table('automation_performance_metrics')
            ->where('recorded_at', '>=', now()->subDays($days))
            ->orderBy('recorded_at')
            ->get();
        
        return [
            'automation_success_rate' => $this->extractTrend($trends, 'automation_metrics', 'success_rate'),
            'whatsapp_delivery_rate' => $this->extractTrend($trends, 'whatsapp_metrics', 'delivery_rate'),
            'queue_pending_jobs' => $this->extractTrend($trends, 'queue_metrics', 'pending_jobs'),
            'memory_usage' => $this->extractTrend($trends, 'system_metrics', 'memory_usage'),
        ];
    }

    /**
     * Extract trend data from metrics
     */
    protected function extractTrend($metrics, string $category, string $field): array
    {
        return $metrics->map(function ($metric) use ($category, $field) {
            $data = json_decode($metric->$category, true);
            return [
                'timestamp' => $metric->recorded_at,
                'value' => $data[$field] ?? 0,
            ];
        })->toArray();
    }

    /**
     * Get slow queries (simplified implementation)
     */
    protected function getSlowQueries(): array
    {
        // This would require MySQL slow query log or similar
        // For now, return empty array
        return [];
    }

    /**
     * Get database connection stats
     */
    protected function getDatabaseConnectionStats(): array
    {
        try {
            // This would require specific database queries
            // For now, return mock data
            return [
                'active_connections' => 5,
                'max_connections' => 100,
                'usage_percentage' => 5,
            ];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get average query time
     */
    protected function getAverageQueryTime(): float
    {
        // This would require query profiling
        // For now, return mock data
        return 0.05; // 50ms average
    }

    /**
     * Get memory usage percentage
     */
    protected function getMemoryUsage(): float
    {
        if (function_exists('memory_get_usage')) {
            $used = memory_get_usage(true);
            $limit = $this->parseMemoryLimit(ini_get('memory_limit'));
            return $limit > 0 ? round(($used / $limit) * 100, 2) : 0;
        }
        return 0;
    }

    /**
     * Parse memory limit string
     */
    protected function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $limit = (int) $limit;
        
        switch ($last) {
            case 'g':
                $limit *= 1024;
            case 'm':
                $limit *= 1024;
            case 'k':
                $limit *= 1024;
        }
        
        return $limit;
    }

    /**
     * Get CPU usage (simplified)
     */
    protected function getCpuUsage(): float
    {
        // This would require system-specific commands
        // For now, return mock data
        return 25.5;
    }

    /**
     * Get disk usage
     */
    protected function getDiskUsage(): float
    {
        $total = disk_total_space('.');
        $free = disk_free_space('.');
        
        if ($total && $free) {
            return round((($total - $free) / $total) * 100, 2);
        }
        
        return 0;
    }

    /**
     * Get cache hit rate
     */
    protected function getCacheHitRate(): float
    {
        // This would require cache-specific metrics
        // For now, return mock data
        return 85.5;
    }

    /**
     * Generate performance report
     */
    public function generatePerformanceReport(int $days = 7): array
    {
        $metrics = $this->collectPerformanceMetrics();
        $trends = $this->getPerformanceTrends($days);
        
        return [
            'current_metrics' => $metrics,
            'trends' => $trends,
            'recommendations' => $this->generateRecommendations($metrics, $trends),
            'generated_at' => now(),
        ];
    }

    /**
     * Generate performance recommendations
     */
    protected function generateRecommendations(array $metrics, array $trends): array
    {
        $recommendations = [];
        
        // Automation performance recommendations
        if ($metrics['automation']['success_rate'] < 98) {
            $recommendations[] = [
                'category' => 'automation',
                'priority' => 'high',
                'recommendation' => 'Review failed automation logs and fix underlying issues',
                'impact' => 'Improved reliability and user experience',
            ];
        }
        
        // WhatsApp delivery recommendations
        if ($metrics['whatsapp']['delivery_rate'] < 95) {
            $recommendations[] = [
                'category' => 'whatsapp',
                'priority' => 'high',
                'recommendation' => 'Check WhatsApp API configuration and rate limits',
                'impact' => 'Better message delivery and communication',
            ];
        }
        
        // Queue performance recommendations
        if ($metrics['queue']['pending_jobs'] > 50) {
            $recommendations[] = [
                'category' => 'queue',
                'priority' => 'medium',
                'recommendation' => 'Consider increasing queue workers or optimizing job processing',
                'impact' => 'Faster automation execution and reduced delays',
            ];
        }
        
        // Memory usage recommendations
        if ($metrics['system']['memory_usage'] > 70) {
            $recommendations[] = [
                'category' => 'system',
                'priority' => 'medium',
                'recommendation' => 'Optimize memory usage or increase server memory',
                'impact' => 'Better system stability and performance',
            ];
        }
        
        return $recommendations;
    }
}