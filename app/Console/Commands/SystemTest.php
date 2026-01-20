<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SecurityService;
use App\Services\PerformanceService;
use App\Services\MonitoringService;
use App\Services\NotificationService;

class SystemTest extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'system:test {--comprehensive : Run comprehensive system tests}';

    /**
     * The console command description.
     */
    protected $description = 'Test all system components and services';

    protected $securityService;
    protected $performanceService;
    protected $monitoringService;
    protected $notificationService;

    public function __construct(
        SecurityService $securityService,
        PerformanceService $performanceService,
        MonitoringService $monitoringService,
        NotificationService $notificationService
    ) {
        parent::__construct();
        $this->securityService = $securityService;
        $this->performanceService = $performanceService;
        $this->monitoringService = $monitoringService;
        $this->notificationService = $notificationService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting system component tests...');
        
        $results = [
            'timestamp' => now(),
            'tests' => []
        ];

        // Test Security Service
        $this->line('Testing Security Service...');
        $results['tests']['security'] = $this->testSecurityService();
        
        // Test Performance Service
        $this->line('Testing Performance Service...');
        $results['tests']['performance'] = $this->testPerformanceService();
        
        // Test Monitoring Service
        $this->line('Testing Monitoring Service...');
        $results['tests']['monitoring'] = $this->testMonitoringService();
        
        // Test Notification Service
        $this->line('Testing Notification Service...');
        $results['tests']['notifications'] = $this->testNotificationService();

        if ($this->option('comprehensive')) {
            // Test Database Performance
            $this->line('Testing Database Performance...');
            $results['tests']['database'] = $this->testDatabasePerformance();
            
            // Test Cache Performance
            $this->line('Testing Cache Performance...');
            $results['tests']['cache'] = $this->testCachePerformance();
        }

        // Display results
        $this->displayTestResults($results);
        
        // Determine overall status
        $failedTests = collect($results['tests'])->filter(function($test) {
            return $test['status'] !== 'passed';
        });
        
        if ($failedTests->count() === 0) {
            $this->info('✅ All system tests passed!');
            return Command::SUCCESS;
        } else {
            $this->error('❌ Some tests failed. Check the results above.');
            return Command::FAILURE;
        }
    }

    /**
     * Test Security Service
     */
    protected function testSecurityService(): array
    {
        $tests = [];
        
        try {
            // Test password validation
            $weakPassword = 'weak';
            $strongPassword = 'StrongP@ssw0rd123!';
            
            $weakErrors = $this->securityService->validatePasswordStrength($weakPassword);
            $strongErrors = $this->securityService->validatePasswordStrength($strongPassword);
            
            $tests['password_validation'] = [
                'status' => (!empty($weakErrors) && empty($strongErrors)) ? 'passed' : 'failed',
                'message' => 'Password strength validation'
            ];
            
            // Test secure password generation
            $generatedPassword = $this->securityService->generateSecurePassword();
            $generatedErrors = $this->securityService->validatePasswordStrength($generatedPassword);
            
            $tests['password_generation'] = [
                'status' => empty($generatedErrors) ? 'passed' : 'failed',
                'message' => 'Secure password generation'
            ];
            
            // Test data encryption
            $testData = 'sensitive test data';
            $encrypted = $this->securityService->encryptSensitiveData($testData);
            $decrypted = $this->securityService->decryptSensitiveData($encrypted);
            
            $tests['data_encryption'] = [
                'status' => ($decrypted === $testData) ? 'passed' : 'failed',
                'message' => 'Data encryption/decryption'
            ];
            
            // Test security headers
            $headers = $this->securityService->getSecurityHeaders();
            
            $tests['security_headers'] = [
                'status' => (count($headers) >= 5) ? 'passed' : 'failed',
                'message' => 'Security headers generation'
            ];
            
        } catch (\Exception $e) {
            $tests['error'] = [
                'status' => 'failed',
                'message' => 'Security service error: ' . $e->getMessage()
            ];
        }
        
        $passedCount = collect($tests)->where('status', 'passed')->count();
        $totalCount = count($tests);
        
        return [
            'status' => ($passedCount === $totalCount) ? 'passed' : 'failed',
            'tests' => $tests,
            'summary' => "{$passedCount}/{$totalCount} tests passed"
        ];
    }

    /**
     * Test Performance Service
     */
    protected function testPerformanceService(): array
    {
        $tests = [];
        
        try {
            // Test cache functionality
            $cacheKey = 'test_cache_' . time();
            $cacheValue = 'test_value';
            
            $cached = $this->performanceService->cacheQuery($cacheKey, function() use ($cacheValue) {
                return $cacheValue;
            }, 60);
            
            $tests['cache_query'] = [
                'status' => ($cached === $cacheValue) ? 'passed' : 'failed',
                'message' => 'Query caching functionality'
            ];
            
            // Test performance metrics
            $metrics = $this->performanceService->getPerformanceMetrics();
            
            $tests['performance_metrics'] = [
                'status' => (isset($metrics['memory_usage']) && isset($metrics['response_time'])) ? 'passed' : 'failed',
                'message' => 'Performance metrics collection'
            ];
            
            // Test database metrics
            $dbMetrics = $this->performanceService->getDatabaseMetrics();
            
            $tests['database_metrics'] = [
                'status' => (isset($dbMetrics['database_type'])) ? 'passed' : 'failed',
                'message' => 'Database metrics collection'
            ];
            
            // Test CSS minification
            $css = 'body { color: red; /* comment */ }';
            $minified = $this->performanceService->minifyCSS($css);
            
            $tests['css_minification'] = [
                'status' => (strlen($minified) < strlen($css)) ? 'passed' : 'failed',
                'message' => 'CSS minification'
            ];
            
        } catch (\Exception $e) {
            $tests['error'] = [
                'status' => 'failed',
                'message' => 'Performance service error: ' . $e->getMessage()
            ];
        }
        
        $passedCount = collect($tests)->where('status', 'passed')->count();
        $totalCount = count($tests);
        
        return [
            'status' => ($passedCount === $totalCount) ? 'passed' : 'failed',
            'tests' => $tests,
            'summary' => "{$passedCount}/{$totalCount} tests passed"
        ];
    }

    /**
     * Test Monitoring Service
     */
    protected function testMonitoringService(): array
    {
        $tests = [];
        
        try {
            // Test system health check
            $health = $this->monitoringService->checkSystemHealth();
            
            $tests['system_health'] = [
                'status' => (isset($health['status']) && isset($health['checks'])) ? 'passed' : 'failed',
                'message' => 'System health monitoring'
            ];
            
            // Test error monitoring
            $errorStats = $this->monitoringService->monitorErrors();
            
            $tests['error_monitoring'] = [
                'status' => (isset($errorStats['errors']) && isset($errorStats['warnings'])) ? 'passed' : 'failed',
                'message' => 'Error statistics monitoring'
            ];
            
            // Test security metrics
            $securityMetrics = $this->monitoringService->getSecurityMetrics();
            
            $tests['security_metrics'] = [
                'status' => (isset($securityMetrics['failed_logins_24h'])) ? 'passed' : 'failed',
                'message' => 'Security metrics collection'
            ];
            
            // Test system report generation
            $report = $this->monitoringService->generateSystemReport();
            
            $tests['system_report'] = [
                'status' => (isset($report['system_health']) && isset($report['performance_metrics'])) ? 'passed' : 'failed',
                'message' => 'System report generation'
            ];
            
        } catch (\Exception $e) {
            $tests['error'] = [
                'status' => 'failed',
                'message' => 'Monitoring service error: ' . $e->getMessage()
            ];
        }
        
        $passedCount = collect($tests)->where('status', 'passed')->count();
        $totalCount = count($tests);
        
        return [
            'status' => ($passedCount === $totalCount) ? 'passed' : 'failed',
            'tests' => $tests,
            'summary' => "{$passedCount}/{$totalCount} tests passed"
        ];
    }

    /**
     * Test Notification Service
     */
    protected function testNotificationService(): array
    {
        $tests = [];
        
        try {
            // Test service instantiation
            $tests['service_instantiation'] = [
                'status' => ($this->notificationService instanceof NotificationService) ? 'passed' : 'failed',
                'message' => 'Notification service instantiation'
            ];
            
            // Test method availability
            $methods = ['sendWelcomeEmail', 'sendSystemAnnouncement', 'queueNotification'];
            $methodsExist = true;
            
            foreach ($methods as $method) {
                if (!method_exists($this->notificationService, $method)) {
                    $methodsExist = false;
                    break;
                }
            }
            
            $tests['method_availability'] = [
                'status' => $methodsExist ? 'passed' : 'failed',
                'message' => 'Required methods available'
            ];
            
        } catch (\Exception $e) {
            $tests['error'] = [
                'status' => 'failed',
                'message' => 'Notification service error: ' . $e->getMessage()
            ];
        }
        
        $passedCount = collect($tests)->where('status', 'passed')->count();
        $totalCount = count($tests);
        
        return [
            'status' => ($passedCount === $totalCount) ? 'passed' : 'failed',
            'tests' => $tests,
            'summary' => "{$passedCount}/{$totalCount} tests passed"
        ];
    }

    /**
     * Test Database Performance
     */
    protected function testDatabasePerformance(): array
    {
        $tests = [];
        
        try {
            // Test database connection
            $startTime = microtime(true);
            \DB::select('SELECT 1');
            $connectionTime = (microtime(true) - $startTime) * 1000;
            
            $tests['database_connection'] = [
                'status' => ($connectionTime < 100) ? 'passed' : 'warning',
                'message' => "Database connection time: {$connectionTime}ms"
            ];
            
            // Test query performance
            $startTime = microtime(true);
            \App\Models\User::count();
            $queryTime = (microtime(true) - $startTime) * 1000;
            
            $tests['query_performance'] = [
                'status' => ($queryTime < 50) ? 'passed' : 'warning',
                'message' => "Query execution time: {$queryTime}ms"
            ];
            
        } catch (\Exception $e) {
            $tests['error'] = [
                'status' => 'failed',
                'message' => 'Database performance error: ' . $e->getMessage()
            ];
        }
        
        $passedCount = collect($tests)->where('status', 'passed')->count();
        $totalCount = count($tests);
        
        return [
            'status' => ($passedCount === $totalCount) ? 'passed' : 'warning',
            'tests' => $tests,
            'summary' => "{$passedCount}/{$totalCount} tests passed"
        ];
    }

    /**
     * Test Cache Performance
     */
    protected function testCachePerformance(): array
    {
        $tests = [];
        
        try {
            // Test cache write performance
            $key = 'performance_test_' . time();
            $value = 'test_value_' . rand(1000, 9999);
            
            $startTime = microtime(true);
            \Cache::put($key, $value, 60);
            $writeTime = (microtime(true) - $startTime) * 1000;
            
            $tests['cache_write'] = [
                'status' => ($writeTime < 10) ? 'passed' : 'warning',
                'message' => "Cache write time: {$writeTime}ms"
            ];
            
            // Test cache read performance
            $startTime = microtime(true);
            $retrieved = \Cache::get($key);
            $readTime = (microtime(true) - $startTime) * 1000;
            
            $tests['cache_read'] = [
                'status' => ($readTime < 5 && $retrieved === $value) ? 'passed' : 'warning',
                'message' => "Cache read time: {$readTime}ms"
            ];
            
            // Clean up
            \Cache::forget($key);
            
        } catch (\Exception $e) {
            $tests['error'] = [
                'status' => 'failed',
                'message' => 'Cache performance error: ' . $e->getMessage()
            ];
        }
        
        $passedCount = collect($tests)->where('status', 'passed')->count();
        $totalCount = count($tests);
        
        return [
            'status' => ($passedCount === $totalCount) ? 'passed' : 'warning',
            'tests' => $tests,
            'summary' => "{$passedCount}/{$totalCount} tests passed"
        ];
    }

    /**
     * Display test results
     */
    protected function displayTestResults(array $results): void
    {
        $this->newLine();
        $this->info('=== System Test Results ===');
        $this->line('Test Run: ' . $results['timestamp']->format('Y-m-d H:i:s'));
        
        foreach ($results['tests'] as $serviceName => $serviceResult) {
            $this->newLine();
            
            $statusColor = match($serviceResult['status']) {
                'passed' => 'green',
                'warning' => 'yellow',
                'failed' => 'red',
                default => 'white'
            };
            
            $statusIcon = match($serviceResult['status']) {
                'passed' => '✅',
                'warning' => '⚠️',
                'failed' => '❌',
                default => '❓'
            };
            
            $this->line("<fg={$statusColor}>{$statusIcon} " . strtoupper($serviceName) . " SERVICE</>");
            $this->line("Status: {$serviceResult['status']} ({$serviceResult['summary']})");
            
            if (isset($serviceResult['tests'])) {
                foreach ($serviceResult['tests'] as $testName => $test) {
                    $testIcon = $test['status'] === 'passed' ? '  ✓' : '  ✗';
                    $testColor = $test['status'] === 'passed' ? 'green' : 'red';
                    $this->line("<fg={$testColor}>{$testIcon} {$test['message']}</>");
                }
            }
        }
        
        $this->newLine();
        
        // Overall summary
        $totalServices = count($results['tests']);
        $passedServices = collect($results['tests'])->where('status', 'passed')->count();
        $warningServices = collect($results['tests'])->where('status', 'warning')->count();
        $failedServices = collect($results['tests'])->where('status', 'failed')->count();
        
        $this->info("=== SUMMARY ===");
        $this->info("Total Services Tested: {$totalServices}");
        $this->info("Passed: {$passedServices}");
        
        if ($warningServices > 0) {
            $this->warn("Warnings: {$warningServices}");
        }
        
        if ($failedServices > 0) {
            $this->error("Failed: {$failedServices}");
        }
        
        if ($failedServices === 0 && $warningServices === 0) {
            $this->info("🎉 All systems operational!");
        }
    }
}