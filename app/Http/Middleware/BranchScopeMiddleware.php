<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BranchScopeMiddleware
{
    /**
     * Handle an incoming request.
     *
     * This middleware ensures that users can only access data from their assigned branch,
     * except for owners who have access to all branches.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Check if user is active
        if (!$user->isActive()) {
            auth()->logout();
            return redirect()->route('login')->with('error', 'Your account has been deactivated.');
        }

        // Owners can access all branches
        if ($user->hasRole('owner')) {
            return $next($request);
        }

        // Check if user has a branch assigned
        if (!$user->branch_id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'No branch assigned to your account. Please contact administrator.'
                ], 403);
            }
            
            // For web requests, redirect with error message
            return redirect()->route('login')->with('error', 'No branch assigned to your account. Please contact administrator.');
        }

        // Check if the requested branch (if specified in route) matches user's branch
        $requestedBranchId = $request->route('branch');
        if ($requestedBranchId && $requestedBranchId != $user->branch_id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Access denied. You can only access data from your assigned branch.'
                ], 403);
            }
            
            // For web requests, show 403 error page
            abort(403, 'Access denied. You can only access data from your assigned branch.');
        }

        // Add branch context to request for use in controllers
        $request->merge(['user_branch_id' => $user->branch_id]);

        return $next($request);
    }
}