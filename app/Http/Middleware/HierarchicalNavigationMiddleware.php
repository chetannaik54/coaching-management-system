<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\HierarchicalNavigationService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;

class HierarchicalNavigationMiddleware
{
    protected $navigationService;

    public function __construct(HierarchicalNavigationService $navigationService)
    {
        $this->navigationService = $navigationService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only apply to authenticated users
        if (!Auth::check()) {
            return $next($request);
        }

        // Handle branch/batch selection from request
        $this->handleNavigationRequests($request);

        // Validate and fix navigation state
        $this->navigationService->validateAndFixNavigationState();

        // Share navigation data with all views
        $this->shareNavigationDataWithViews();

        // Add navigation context to request for controllers
        $request->merge([
            'navigation_context' => $this->navigationService->getCurrentContext(),
            'current_branch_id' => $this->navigationService->getCurrentBranchId(),
            'current_batch_id' => $this->navigationService->getCurrentBatchId()
        ]);

        return $next($request);
    }

    /**
     * Handle navigation requests (branch/batch selection)
     */
    protected function handleNavigationRequests(Request $request): void
    {
        // Handle branch selection
        if ($request->has('select_branch')) {
            $branchId = (int) $request->get('select_branch');
            try {
                $this->navigationService->setCurrentBranch($branchId);
                
                // Redirect to clean URL if this was a GET request
                if ($request->isMethod('GET')) {
                    $cleanUrl = $request->url();
                    redirect($cleanUrl)->send();
                }
            } catch (\InvalidArgumentException $e) {
                // Log error and continue with current state
                \Log::warning('Invalid branch selection attempt', [
                    'user_id' => Auth::id(),
                    'branch_id' => $branchId,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Handle batch selection
        if ($request->has('select_batch')) {
            $batchId = (int) $request->get('select_batch');
            try {
                $this->navigationService->setCurrentBatch($batchId);
                
                // Redirect to clean URL if this was a GET request
                if ($request->isMethod('GET')) {
                    $cleanUrl = $request->url();
                    redirect($cleanUrl)->send();
                }
            } catch (\InvalidArgumentException $e) {
                // Log error and continue with current state
                \Log::warning('Invalid batch selection attempt', [
                    'user_id' => Auth::id(),
                    'batch_id' => $batchId,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Handle navigation reset
        if ($request->has('reset_navigation')) {
            $this->navigationService->clearContext();
            $this->navigationService->autoSelectBranchForUser();
        }
    }

    /**
     * Share navigation data with all views
     */
    protected function shareNavigationDataWithViews(): void
    {
        $navigationState = $this->navigationService->getNavigationState();
        $contextSummary = $this->navigationService->getContextSummary();

        View::share([
            'navigationState' => $navigationState,
            'navigationContext' => $this->navigationService->getCurrentContext(),
            'contextSummary' => $contextSummary,
            'currentBranch' => $this->navigationService->getCurrentBranch(),
            'currentBatch' => $this->navigationService->getCurrentBatch()
        ]);
    }
}
