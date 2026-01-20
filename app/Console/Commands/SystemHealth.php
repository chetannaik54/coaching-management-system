<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MonitoringService;
use App\Services\PerformanceService;
use App\Services\SecurityService;

class SystemHealth extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'system:health {--report : Generate detailed health report} {--json : Output as JSON}';

    /**
     * The console command description.
     */
    protected $description = 'Check system health and generate status report';

    protected $monitoringService;
    protected $performanceService;
    protected $securityService;

    public function __construct(
        MonitoringService $monitoringService,
        PerformanceService $performanceService,
        SecurityService $securityService
    ) {
        parent::__construct();
        $this->monitoringService = $monitoringService;
        $this->performanceService = $performanceService;
        $this->securityService = $securityService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('json')) {
            return $this->handleJsonOutput();
        }

        $this->info('Checking system health...');
        
        // Get system health
        $health = $this->monitoringService->checkSystemHealth();
        
        // Display basic health status
        $this->displayHealthStatus($health);
        
        if ($this->option('report')) {
            $this->generateDetailedReport();
        }
        
        // Return appropriate exit code
        return match($health['status']) {
            'healthy' => Command::SUCCESS,
            'warning' => 1,
            'critical' => 2,
            default => Command::FAILURE
        };
    }

    /**
     * Handle JSON output
     */
    protected function handleJsonOutput()
    {
        $report = $this->monitoringService->generateSystemReport();
        $this->line(json_encode($report, JSON_PRETTY_PRINT));
        return Command::SUCCESS;
    }

    /**
     * Display health status
     */
    protected function displayHealthStatus(array $health): void
    {
        $this->newLine();
        
        // Overall status
        $statusColor = match($health['status']) {
            'healthy' => 'green',
            'warning' => 'yellow',
            'critical' => 'red',
            default => 'white'
        };
        
        $statusIcon = match($health['status']) {
            'healthy' => '✓',
            'warning' => '⚠',
            'critical' => '✗',
            default => '?'
        };
        
        $this->line("<fg={$statusColor}>{$statusIcon} System Status: " . strtoupper($health['status']) . "</>");
        $this->line("Last Check: {$health['timestamp']->format('Y-m-d H:i:s')}");
        
        $this->newLine();
        $this->line('<fg=cyan>=== Health Checks ===</fg=cyan>');
        
        // Individual checks
        foreach ($health['checks'] as $checkName => $result) {
            $checkStatusColor = match($result['status']) {
                'ok' => 'green',
                'warning' => 'yellow',
                'critical' => 'red',
                default => 'white'
            };
            
            $checkIcon = match($result['status']) {
                'ok' => '✓',
                'warning' => '⚠',
                'critical' => '✗',
                default => '?'
            };
            
            $checkTitle = ucfirst(str_replace('_', ' ', $checkName));
            $this->line("<fg={$checkStatusColor}>{$checkIcon} {$checkTitle}: {$result['message']}</>");
            
            // Show additional details for warnings/errors
            if ($result['status'] !== 'ok' && isset($result['error'])) {
                $this->line("    Error: {$result['error']}");
            }
            
            if (isset($result['response_time'])) {
                $this->line("    Response Time: {$result['response_time']}");
            }
            
            if (isset($result['percentage'])) {
                $this->line("    Usage: {$result['percentage']}%");
            }
        }
        
        $this->newLine();
        
        // Summary
        $okChecks = collect($health['checks'])->where('status', 'ok')->count();
        $warningChecks = collect($health['checks'])->where('status', 'warning')->count();
        $criticalChecks = collect($health['checks'])->where('status', 'critical')->count();
        $totalChecks = count($health['checks']);
        
        $this->info("Health Summary: {$okChecks}/{$totalChecks} checks passed");
        
        if ($warningChecks > 0) {
            $this->warn("Warnings: {$warningChecks}");
        }
        
        if ($criticalChecks > 0) {
            $this->error("Critical Issues: {$criticalChecks}");
        }
        
        if ($health['status'] !== 'healthy') {
            $this->newLine();
            $this->warn('Run with --report flag for detailed analysis');
        }
    }

    /**
     * Generate detailed report
     */
    protected function generateDetailedReport(): void
    {
        $this->newLine();
        $this->info('Generating detailed system report...');
        
        $report = $this->monitoringService->generateSystemReport();
        
        $this->newLine();
        $this->line('<fg=cyan>=== DETAILED SYSTEM REPORT ===</fg=cyan>');
        $this->line('Generated: ' . $report['generated_at']->format('Y-m-d H:i:s'));
        
        // Performance Metrics
        $this->newLine();
        $this->line('<fg=magenta>PERFORMANCE METRICS</fg=magenta>');
        $this->line(str_repeat('-', 40));
        
        $perf = $report['performance_metrics'];
        $this->line("Response Time: {$perf['response_time']}");
        $this->line("Memory Usage: {$perf['memory_usage']}");
        $this->line("Peak Memory: {$perf['peak_memory']}");
        $this->line("Included Files: {$perf['included_files']}");
        $this->line("PHP Version: {$perf['php_version']}");
        $this->line("Laravel Version: {$perf['laravel_version']}");
        
        // Database Metrics
        if (isset($report['database_metrics'])) {
            $this->newLine();
            $this->line('<fg=blue>DATABASE METRICS</fg=blue>');
            $this->line(str_repeat('-', 40));
            
            $db = $report['database_metrics'];
            if (isset($db['database_type'])) {
                $this->line("Database Type: {$db['database_type']}");
            }
            if (isset($db['database_size_mb'])) {
                $this->line("Database Size: {$db['database_size_mb']} MB");
            }
            if (isset($db['total_tables'])) {
                $this->line("Total Tables: {$db['total_tables']}");
            }
        }
        
        // Error Statistics
        $this->newLine();
        $this->line('<fg=red>ERROR STATISTICS</fg=red>');
        $this->line(str_repeat('-', 40));
        
        $errors = $report['error_statistics'];
        $this->line("Errors Today: {$errors['errors']}");
        $this->line("Warnings Today: {$errors['warnings']}");
        $this->line("Last Check: {$errors['last_check']->format('Y-m-d H:i:s')}");
        
        // Security Metrics
        $this->newLine();
        $this->line('<fg=yellow>SECURITY METRICS</fg=yellow>');
        $this->line(str_repeat('-', 40));
        
        $security = $report['security_metrics'];
        $this->line("Failed Logins (24h): {$security['failed_logins_24h']}");
        $this->line("Blocked IPs: {$security['blocked_ips']}");
        $this->line("Suspicious Activities: {$security['suspicious_activities']}");
        $this->line("Last Security Scan: {$security['last_security_scan']}");
        
        // Uptime
        $this->newLine();
        $this->line('<fg=green>SYSTEM UPTIME</fg=green>');
        $this->line(str_repeat('-', 40));
        
        $uptime = $report['uptime'];
        $this->line("Started: {$uptime['started_at']->format('Y-m-d H:i:s')}");
        $this->line("Uptime: {$uptime['duration']}");
        $this->line("Days Running: {$uptime['days']}");
        
        // Recommendations
        $this->newLine();
        $this->line('<fg=cyan>RECOMMENDATIONS</fg=cyan>');
        $this->line(str_repeat('-', 40));
        
        $recommendations = $this->generateRecommendations($report);
        foreach ($recommendations as $recommendation) {
            $this->line("→ {$recommendation}");
        }
        
        $this->newLine();
        $this->info('Detailed report completed.');
    }

    /**
     * Generate recommendations based on report
     */
    protected function generateRecommendations(array $report): array
    {
        $recommendations = [];
        
        // Performance recommendations
        $perf = $report['performance_metrics'];
        $memoryUsage = (int) filter_var($perf['memory_usage'], FILTER_SANITIZE_NUMBER_INT);
        
        if ($memoryUsage > 100) { // More than 100MB
            $recommendations[] = 'Consider optimizing memory usage - current usage is high';
        }
        
        // Security recommendations
        $security = $report['security_metrics'];
        if ($security['failed_logins_24h'] > 10) {
            $recommendations[] = 'High number of failed logins detected - review security logs';
        }
        
        if ($security['last_security_scan'] === 'Never') {
            $recommendations[] = 'Run security scan: php artisan security:scan';
        }
        
        // Error recommendations
        $errors = $report['error_statistics'];
        if ($errors['errors'] > 0) {
            $recommendations[] = 'Errors detected in logs - review and fix application errors';
        }
        
        // Health recommendations
        $health = $report['system_health'];
        if ($health['status'] !== 'healthy') {
            $recommendations[] = 'System health issues detected - address critical and warning items';
        }
        
        // General recommendations
        $recommendations[] = 'Set up automated monitoring and alerting';
        $recommendations[] = 'Schedule regular performance optimization';
        $recommendations[] = 'Implement log rotation and cleanup';
        $recommendations[] = 'Monitor disk space and database growth';
        
        return $recommendations;
    }
}