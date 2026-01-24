<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register custom middleware aliases
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'branch.scope' => \App\Http\Middleware\BranchScopeMiddleware::class,
            'teacher.batch' => \App\Http\Middleware\TeacherBatchAccessMiddleware::class,
            'security.headers' => \App\Http\Middleware\SecurityHeaders::class,
            'security.detect' => \App\Http\Middleware\DetectSuspiciousActivity::class,
            'rate.limit' => \App\Http\Middleware\RateLimitMiddleware::class,
            'study.material.access' => \App\Http\Middleware\StudyMaterialAccessControl::class,
            'check.onboarding' => \App\Http\Middleware\CheckOnboardingStatus::class,
            'performance.monitor' => \App\Http\Middleware\PerformanceMonitoringMiddleware::class,
            'hierarchical.nav' => \App\Http\Middleware\HierarchicalNavigationMiddleware::class,
        ]);

        // Apply security middleware globally
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\DetectSuspiciousActivity::class,
            \App\Http\Middleware\PerformanceMonitoringMiddleware::class,
            \App\Http\Middleware\HierarchicalNavigationMiddleware::class,
        ]);

        // Don't add BranchScopeMiddleware globally - it should be applied selectively to routes that need it
        // $middleware->web(append: [
        //     \App\Http\Middleware\BranchScopeMiddleware::class,
        // ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
