<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SecurityService;
use App\Services\MonitoringService;
use Illuminate\Support\Facades\Cache;

class SecurityScan extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'security:scan {--report : Generate detailed security report}';

    /**
     * The console command description.
     */
    protected $description = 'Perform security scan and generate report';

    protected $securityService;
    protected $monitoringService;

    public function __construct(SecurityService $securityService, MonitoringService $monitoringService)
    {
        parent::__construct();
        $this->securityService = $securityService;
        $this->monitoringService = $monitoringService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting security scan...');
        
        $results = [
            'scan_time' => now(),
            'checks' => []
        ];

        // Check for weak passwords
        $this->line('Checking password policies...');
        $results['checks']['password_policy'] = $this->checkPasswordPolicies();
        
        // Check for locked accounts
        $this->line('Checking account security...');
        $results['checks']['account_security'] = $this->checkAccountSecurity();
        
        // Check system configuration
        $this->line('Checking system configuration...');
        $results['checks']['system_config'] = $this->checkSystemConfiguration();
        
        // Check file permissions
        $this->line('Checking file permissions...');
        $results['checks']['file_permissions'] = $this->checkFilePermissions();
        
        // Check for security updates
        $this->line('Checking for security updates...');
        $results['checks']['security_updates'] = $this->checkSecurityUpdates();

        // Store scan results
        Cache::put('last_security_scan', now(), 86400);
        Cache::put('security_scan_results', $results, 86400);

        // Display summary
        $this->displayScanSummary($results);

        if ($this->option('report')) {
            $this->generateDetailedReport($results);
        }

        $this->info('Security scan completed.');
        
        return Command::SUCCESS;
    }

    /**
     * Check password policies
     */
    protected function checkPasswordPolicies(): array
    {
        $issues = [];
        $recommendations = [];

        // Check if password validation is enforced
        if (!config('auth.password_validation', false)) {
            $issues[] = 'Password validation not enforced';
            $recommendations[] = 'Enable strong password validation';
        }

        // Check password reset settings
        $resetExpiry = config('auth.passwords.users.expire', 60);
        if ($resetExpiry > 60) {
            $issues[] = 'Password reset tokens expire too late';
            $recommendations[] = 'Set password reset expiry to 60 minutes or less';
        }

        return [
            'status' => empty($issues) ? 'ok' : 'warning',
            'issues' => $issues,
            'recommendations' => $recommendations
        ];
    }

    /**
     * Check account security
     */
    protected function checkAccountSecurity(): array
    {
        $issues = [];
        $recommendations = [];

        // Check for accounts without 2FA (if implemented)
        $adminUsers = \App\Models\User::role(['admin', 'owner'])->count();
        $adminsWith2FA = \App\Models\User::role(['admin', 'owner'])
            ->whereNotNull('two_factor_secret')->count();

        if ($adminsWith2FA < $adminUsers) {
            $issues[] = ($adminUsers - $adminsWith2FA) . ' admin users without 2FA';
            $recommendations[] = 'Enable 2FA for all admin users';
        }

        // Check for inactive users
        $inactiveUsers = \App\Models\User::where('updated_at', '<', now()->subMonths(6))->count();
        if ($inactiveUsers > 0) {
            $issues[] = $inactiveUsers . ' users inactive for 6+ months';
            $recommendations[] = 'Review and deactivate unused accounts';
        }

        return [
            'status' => empty($issues) ? 'ok' : 'warning',
            'issues' => $issues,
            'recommendations' => $recommendations
        ];
    }

    /**
     * Check system configuration
     */
    protected function checkSystemConfiguration(): array
    {
        $issues = [];
        $recommendations = [];

        // Check if app is in debug mode in production
        if (config('app.debug') && config('app.env') === 'production') {
            $issues[] = 'Debug mode enabled in production';
            $recommendations[] = 'Disable debug mode in production';
        }

        // Check HTTPS configuration
        if (!request()->isSecure() && config('app.env') === 'production') {
            $issues[] = 'HTTPS not enforced';
            $recommendations[] = 'Enable HTTPS for all requests';
        }

        // Check session configuration
        if (config('session.secure') === false && config('app.env') === 'production') {
            $issues[] = 'Session cookies not secure';
            $recommendations[] = 'Enable secure session cookies';
        }

        // Check CSRF protection
        if (!in_array(\App\Http\Middleware\VerifyCsrfToken::class, config('app.middleware', []))) {
            $issues[] = 'CSRF protection may not be enabled';
            $recommendations[] = 'Ensure CSRF protection is enabled';
        }

        return [
            'status' => empty($issues) ? 'ok' : (count($issues) > 2 ? 'critical' : 'warning'),
            'issues' => $issues,
            'recommendations' => $recommendations
        ];
    }

    /**
     * Check file permissions
     */
    protected function checkFilePermissions(): array
    {
        $issues = [];
        $recommendations = [];

        // Check storage directory permissions
        $storagePath = storage_path();
        if (!is_writable($storagePath)) {
            $issues[] = 'Storage directory not writable';
            $recommendations[] = 'Set proper permissions on storage directory';
        }

        // Check .env file permissions
        $envPath = base_path('.env');
        if (file_exists($envPath)) {
            $perms = fileperms($envPath) & 0777;
            if ($perms > 0644) {
                $issues[] = '.env file has overly permissive permissions';
                $recommendations[] = 'Set .env file permissions to 644 or more restrictive';
            }
        }

        // Check if sensitive files are accessible
        $sensitiveFiles = ['.env', 'composer.json', 'composer.lock'];
        foreach ($sensitiveFiles as $file) {
            $path = public_path($file);
            if (file_exists($path)) {
                $issues[] = "Sensitive file {$file} accessible in public directory";
                $recommendations[] = "Remove {$file} from public directory";
            }
        }

        return [
            'status' => empty($issues) ? 'ok' : 'warning',
            'issues' => $issues,
            'recommendations' => $recommendations
        ];
    }

    /**
     * Check for security updates
     */
    protected function checkSecurityUpdates(): array
    {
        $issues = [];
        $recommendations = [];

        // Check PHP version
        $phpVersion = PHP_VERSION;
        $minPhpVersion = '8.2.0';
        if (version_compare($phpVersion, $minPhpVersion, '<')) {
            $issues[] = "PHP version {$phpVersion} is outdated";
            $recommendations[] = "Update PHP to {$minPhpVersion} or later";
        }

        // Check Laravel version
        $laravelVersion = app()->version();
        // This is a simplified check - in production you'd check against known vulnerabilities
        $recommendations[] = 'Regularly check for Laravel security updates';

        return [
            'status' => empty($issues) ? 'ok' : 'warning',
            'issues' => $issues,
            'recommendations' => $recommendations
        ];
    }

    /**
     * Display scan summary
     */
    protected function displayScanSummary(array $results): void
    {
        $this->newLine();
        $this->info('=== Security Scan Summary ===');
        
        $totalIssues = 0;
        $criticalIssues = 0;
        
        foreach ($results['checks'] as $checkName => $result) {
            $status = $result['status'];
            $issueCount = count($result['issues']);
            $totalIssues += $issueCount;
            
            if ($status === 'critical') {
                $criticalIssues += $issueCount;
            }
            
            $statusColor = match($status) {
                'ok' => 'green',
                'warning' => 'yellow',
                'critical' => 'red',
                default => 'white'
            };
            
            $this->line("<fg={$statusColor}>" . ucfirst(str_replace('_', ' ', $checkName)) . ": {$status} ({$issueCount} issues)</>");
        }
        
        $this->newLine();
        $this->info("Total Issues: {$totalIssues}");
        if ($criticalIssues > 0) {
            $this->error("Critical Issues: {$criticalIssues}");
        }
        
        if ($totalIssues === 0) {
            $this->info('✓ No security issues found!');
        } else {
            $this->warn('⚠ Security issues detected. Run with --report for detailed information.');
        }
    }

    /**
     * Generate detailed report
     */
    protected function generateDetailedReport(array $results): void
    {
        $this->newLine();
        $this->info('=== Detailed Security Report ===');
        
        foreach ($results['checks'] as $checkName => $result) {
            $this->newLine();
            $this->line("<fg=cyan>" . strtoupper(str_replace('_', ' ', $checkName)) . "</>");
            $this->line(str_repeat('-', 40));
            
            if (!empty($result['issues'])) {
                $this->error('Issues Found:');
                foreach ($result['issues'] as $issue) {
                    $this->line("  • {$issue}");
                }
            }
            
            if (!empty($result['recommendations'])) {
                $this->info('Recommendations:');
                foreach ($result['recommendations'] as $recommendation) {
                    $this->line("  → {$recommendation}");
                }
            }
            
            if (empty($result['issues'])) {
                $this->info('✓ No issues found in this category');
            }
        }
        
        $this->newLine();
        $this->info('Report generated at: ' . $results['scan_time']);
    }
}