<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckOnboardingStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        
        // Skip check for certain routes
        $skipRoutes = [
            'onboarding.*',
            'logout',
            'profile.*',
            'notifications.*',
        ];
        
        foreach ($skipRoutes as $pattern) {
            if ($request->routeIs($pattern)) {
                return $next($request);
            }
        }
        
        // Only check for admin and owner roles
        if ($user && ($user->hasRole('admin') || $user->hasRole('owner'))) {
            // Check if onboarding is completed
            if (!$user->onboarding_completed) {
                // Check if user has basic setup (branch assigned)
                if (!$user->branch_id) {
                    return redirect()->route('onboarding.index');
                }
                
                // If they have a branch but haven't completed onboarding, 
                // show a gentle reminder but don't force it
                if (!$request->session()->has('onboarding_reminder_shown')) {
                    $request->session()->put('onboarding_reminder_shown', true);
                    $request->session()->flash('info', 'Complete your system setup to unlock all features. <a href="' . route('onboarding.index') . '" class="underline">Continue Setup</a>');
                }
            }
        }
        
        return $next($request);
    }
}
