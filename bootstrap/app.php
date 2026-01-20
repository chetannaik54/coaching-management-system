<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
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
        ]);

        // Apply security middleware globally
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\DetectSuspiciousActivity::class,
        ]);

        // Don't add BranchScopeMiddleware globally - it should be applied selectively to routes that need it
        // $middleware->web(append: [
        //     \App\Http\Middleware\BranchScopeMiddleware::class,
        // ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
