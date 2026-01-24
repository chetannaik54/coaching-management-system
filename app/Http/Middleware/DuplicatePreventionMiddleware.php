<?php

namespace App\Http\Middleware;

use App\Services\DuplicatePreventionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class DuplicatePreventionMiddleware
{
    protected DuplicatePreventionService $duplicateService;

    public function __construct(DuplicatePreventionService $duplicateService)
    {
        $this->duplicateService = $duplicateService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $modelType = null): Response
    {
        // Only apply to POST and PUT requests
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            return $next($request);
        }

        // Skip if no model type specified
        if (!$modelType) {
            return $next($request);
        }

        // Skip if request is for API endpoints that handle duplicates differently
        if ($request->is('api/*') && $request->header('X-Skip-Duplicate-Check')) {
            return $next($request);
        }

        // Perform duplicate check based on model type
        $this->performDuplicateCheck($request, $modelType);

        return $next($request);
    }

    /**
     * Perform duplicate check for the specified model type
     */
    protected function performDuplicateCheck(Request $request, string $modelType): void
    {
        try {
            $data = $request->all();
            $excludeId = null;

            // For update operations, exclude the current record
            if (in_array($request->method(), ['PUT', 'PATCH'])) {
                $excludeId = $this->extractIdFromRoute($request);
            }

            // Set branch_id if not provided and user is not owner
            if (!isset($data['branch_id']) && auth()->check() && !auth()->user()->hasRole('owner')) {
                $data['branch_id'] = auth()->user()->branch_id;
            }

            $duplicateCheck = $this->duplicateService->checkDuplicates($modelType, $data, $excludeId);

            if ($duplicateCheck['has_duplicates']) {
                // Add duplicate information to request for controllers to handle
                $request->merge([
                    '_duplicate_check_result' => $duplicateCheck,
                    '_has_duplicates' => true
                ]);

                // Log the duplicate detection
                Log::info('Duplicate prevention middleware detected duplicates', [
                    'model_type' => $modelType,
                    'user_id' => auth()->id(),
                    'duplicate_count' => $duplicateCheck['duplicate_count'],
                    'route' => $request->route()->getName(),
                    'method' => $request->method()
                ]);
            }

        } catch (\Exception $e) {
            // Log error but don't block the request
            Log::error('Duplicate prevention middleware error', [
                'model_type' => $modelType,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Extract ID from route parameters
     */
    protected function extractIdFromRoute(Request $request): ?int
    {
        $route = $request->route();
        
        if (!$route) {
            return null;
        }

        // Try common parameter names
        $paramNames = ['id', 'student', 'batch', 'lead', 'user'];
        
        foreach ($paramNames as $paramName) {
            $param = $route->parameter($paramName);
            if ($param) {
                // If it's a model instance, get the ID
                if (is_object($param) && method_exists($param, 'getKey')) {
                    return $param->getKey();
                }
                // If it's already an ID
                if (is_numeric($param)) {
                    return (int) $param;
                }
            }
        }

        return null;
    }
}