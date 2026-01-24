<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SecurityService
{
    /**
     * Track failed login attempts
     */
    public function trackFailedLogin(string $email, string $ip)
    {
        $key = "failed_login:{$email}:{$ip}";
        $attempts = Cache::get($key, 0) + 1;
        
        // Store for 15 minutes
        Cache::put($key, $attempts, 900);
        
        Log::warning('Failed login attempt', [
            'email' => $email,
            'ip' => $ip,
            'attempts' => $attempts,
            'timestamp' => now()
        ]);
        
        // Lock account after 5 failed attempts
        if ($attempts >= 5) {
            $this->lockAccount($email, $ip);
        }
        
        return $attempts;
    }

    /**
     * Lock account temporarily
     */
    public function lockAccount(string $email, string $ip)
    {
        $lockKey = "account_locked:{$email}";
        $ipLockKey = "ip_locked:{$ip}";
        
        // Lock account for 30 minutes
        Cache::put($lockKey, true, 1800);
        Cache::put($ipLockKey, true, 1800);
        
        Log::alert('Account locked due to failed login attempts', [
            'email' => $email,
            'ip' => $ip,
            'locked_until' => now()->addMinutes(30)
        ]);
        
        // Send security alert email
        $user = User::where('email', $email)->first();
        if ($user) {
            $this->sendSecurityAlert($user, 'account_locked', [
                'ip' => $ip,
                'attempts' => 5,
                'locked_until' => now()->addMinutes(30)
            ]);
        }
    }

    /**
     * Check if account is locked
     */
    public function isAccountLocked(string $email, string $ip): bool
    {
        $accountLocked = Cache::has("account_locked:{$email}");
        $ipLocked = Cache::has("ip_locked:{$ip}");
        
        return $accountLocked || $ipLocked;
    }

    /**
     * Clear failed login attempts on successful login
     */
    public function clearFailedAttempts(string $email, string $ip)
    {
        Cache::forget("failed_login:{$email}:{$ip}");
        Cache::forget("account_locked:{$email}");
        Cache::forget("ip_locked:{$ip}");
        
        Log::info('Successful login - cleared failed attempts', [
            'email' => $email,
            'ip' => $ip
        ]);
    }

    /**
     * Validate password strength
     */
    public function validatePasswordStrength(string $password): array
    {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }
        
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Password must contain at least one special character';
        }
        
        // Check against common passwords
        $commonPasswords = [
            'password', '123456', '123456789', 'qwerty', 'abc123',
            'password123', 'admin', 'letmein', 'welcome', 'monkey'
        ];
        
        if (in_array(strtolower($password), $commonPasswords)) {
            $errors[] = 'Password is too common and easily guessable';
        }
        
        return $errors;
    }

    /**
     * Generate secure password
     */
    public function generateSecurePassword(int $length = 12): string
    {
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers = '0123456789';
        $symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        $password = '';
        
        // Ensure at least one character from each set
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];
        
        // Fill the rest randomly
        $allChars = $uppercase . $lowercase . $numbers . $symbols;
        for ($i = 4; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        // Shuffle the password
        return str_shuffle($password);
    }

    /**
     * Log security event
     */
    public function logSecurityEvent(string $event, array $data = [])
    {
        Log::channel('security')->info($event, array_merge($data, [
            'timestamp' => now(),
            'user_agent' => request()->userAgent(),
            'ip' => request()->ip(),
            'user_id' => auth()->id()
        ]));
    }

    /**
     * Detect suspicious activity
     */
    public function detectSuspiciousActivity(Request $request): array
    {
        $suspiciousIndicators = [];
        
        // Check for SQL injection patterns
        $sqlPatterns = [
            '/(\bUNION\b|\bSELECT\b|\bINSERT\b|\bUPDATE\b|\bDELETE\b|\bDROP\b)/i',
            '/(\bOR\b|\bAND\b)\s+\d+\s*=\s*\d+/i',
            '/[\'";]/',
            '/--/',
            '/\/\*.*\*\//'
        ];
        
        foreach ($request->all() as $key => $value) {
            if (is_string($value)) {
                foreach ($sqlPatterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        $suspiciousIndicators[] = "Potential SQL injection in {$key}";
                        break;
                    }
                }
            }
        }
        
        // Check for XSS patterns
        $xssPatterns = [
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe/i',
            '/<object/i',
            '/<embed/i'
        ];
        
        foreach ($request->all() as $key => $value) {
            if (is_string($value)) {
                foreach ($xssPatterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        $suspiciousIndicators[] = "Potential XSS attempt in {$key}";
                        break;
                    }
                }
            }
        }
        
        // Check for unusual request patterns
        $userAgent = $request->userAgent();
        if (empty($userAgent) || strlen($userAgent) < 10) {
            $suspiciousIndicators[] = "Suspicious or missing User-Agent";
        }
        
        // Check for rapid requests from same IP
        $ip = $request->ip();
        $requestKey = "requests:{$ip}";
        $requestCount = Cache::get($requestKey, 0) + 1;
        Cache::put($requestKey, $requestCount, 60); // 1 minute window
        
        if ($requestCount > 100) { // More than 100 requests per minute
            $suspiciousIndicators[] = "High request rate from IP: {$ip}";
        }
        
        if (!empty($suspiciousIndicators)) {
            $this->logSecurityEvent('Suspicious activity detected', [
                'indicators' => $suspiciousIndicators,
                'request_data' => $request->except(['password', 'password_confirmation'])
            ]);
        }
        
        return $suspiciousIndicators;
    }

    /**
     * Sanitize input data
     */
    public function sanitizeInput(array $data): array
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                // Remove potential XSS
                $value = strip_tags($value);
                $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                
                // Remove potential SQL injection
                $value = str_replace(['--', '/*', '*/', ';'], '', $value);
                
                $sanitized[$key] = trim($value);
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeInput($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }

    /**
     * Check if user needs to update password
     */
    public function needsPasswordUpdate(User $user): bool
    {
        if (!$user->password_updated_at) {
            return true; // Never updated
        }
        
        // Require password update every 90 days for admin users
        if ($user->hasRole(['admin', 'owner'])) {
            return $user->password_updated_at->diffInDays(now()) > 90;
        }
        
        // Require password update every 180 days for other users
        return $user->password_updated_at->diffInDays(now()) > 180;
    }

    /**
     * Send security alert
     */
    public function sendSecurityAlert(User $user, string $alertType, array $data = [])
    {
        // This would integrate with your notification service
        Log::alert('Security alert sent', [
            'user_id' => $user->id,
            'alert_type' => $alertType,
            'data' => $data
        ]);
        
        // TODO: Integrate with NotificationService to send email
    }

    /**
     * Encrypt sensitive data
     */
    public function encryptSensitiveData(string $data): string
    {
        return encrypt($data);
    }

    /**
     * Decrypt sensitive data
     */
    public function decryptSensitiveData(string $encryptedData): string
    {
        try {
            return decrypt($encryptedData);
        } catch (\Exception $e) {
            Log::error('Failed to decrypt data', ['error' => $e->getMessage()]);
            throw new \Exception('Data decryption failed');
        }
    }

    /**
     * Generate CSRF token
     */
    public function generateCSRFToken(): string
    {
        return csrf_token();
    }

    /**
     * Validate CSRF token
     */
    public function validateCSRFToken(string $token): bool
    {
        return hash_equals(csrf_token(), $token);
    }

    /**
     * Rate limit check
     */
    public function checkRateLimit(string $key, int $maxAttempts = 60, int $decayMinutes = 1): bool
    {
        return RateLimiter::tooManyAttempts($key, $maxAttempts);
    }

    /**
     * Apply rate limit
     */
    public function applyRateLimit(string $key, int $decayMinutes = 1)
    {
        RateLimiter::hit($key, $decayMinutes * 60);
    }

    /**
     * Get security headers
     */
    public function getSecurityHeaders(): array
    {
        return [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://checkout.razorpay.com https://education-management-system.test:5173; style-src 'self' 'unsafe-inline' https://fonts.bunny.net https://education-management-system.test:5173; img-src 'self' data: https:; font-src 'self' https: https://fonts.bunny.net; connect-src 'self' https: ws: wss:; frame-src https://api.razorpay.com;",
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()'
        ];
    }
}