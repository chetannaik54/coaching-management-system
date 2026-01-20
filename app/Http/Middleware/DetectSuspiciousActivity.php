<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SecurityService;
use Symfony\Component\HttpFoundation\Response;

class DetectSuspiciousActivity
{
    protected $securityService;

    public function __construct(SecurityService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Detect suspicious activity
        $suspiciousIndicators = $this->securityService->detectSuspiciousActivity($request);
        
        if (!empty($suspiciousIndicators)) {
            // Log the suspicious activity
            $this->securityService->logSecurityEvent('Suspicious request blocked', [
                'indicators' => $suspiciousIndicators,
                'url' => $request->fullUrl(),
                'method' => $request->method()
            ]);
            
            // Block highly suspicious requests
            $criticalIndicators = array_filter($suspiciousIndicators, function($indicator) {
                return strpos($indicator, 'SQL injection') !== false || 
                       strpos($indicator, 'XSS attempt') !== false;
            });
            
            if (!empty($criticalIndicators)) {
                abort(403, 'Suspicious activity detected');
            }
        }

        return $next($request);
    }
}