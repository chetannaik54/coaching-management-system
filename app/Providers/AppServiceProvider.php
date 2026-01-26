<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\AttendanceMonitorInterface;
use App\Contracts\ScheduleServiceInterface;
use App\Contracts\AssignmentManagerInterface;
use App\Services\AttendanceMonitorService;
use App\Services\ScheduleService;
use App\Services\AssignmentGradingService;
use App\Repositories\AttendanceThresholdRepository;
use App\Repositories\TimetableRepository;
use App\Models\AttendanceThreshold;
use App\Models\Batch;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\FeeRecord;
use App\Models\Fee;
use App\Models\Lead;
use App\Models\User;
use App\Observers\CacheInvalidationObserver;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register AttendanceThresholdRepository
        $this->app->bind(AttendanceThresholdRepository::class, function ($app) {
            return new AttendanceThresholdRepository(new AttendanceThreshold());
        });

        // Register TimetableRepository
        $this->app->bind(TimetableRepository::class, function ($app) {
            return new TimetableRepository(new Batch());
        });

        // Register AttendanceMonitorService
        $this->app->bind(AttendanceMonitorInterface::class, AttendanceMonitorService::class);

        // Register ScheduleService
        $this->app->bind(ScheduleServiceInterface::class, ScheduleService::class);

        // Register AssignmentGradingService
        $this->app->bind(AssignmentManagerInterface::class, AssignmentGradingService::class);

        // Register InstituteHealthService
        $this->app->singleton(\App\Services\InstituteHealthService::class, function ($app) {
            return new \App\Services\InstituteHealthService(
                $app->make(\App\Services\CacheService::class),
                $app->make(\App\Services\BusinessAnalyticsService::class),
                $app->make(\App\Services\LeadAnalyticsService::class)
            );
        });

        // Register DashboardService - temporarily disabled due to circular dependency
        // $this->app->singleton(\App\Services\DashboardService::class);

        // Register RealTimeService
        // $this->app->singleton(\App\Services\RealTimeService::class);

        // Register CacheService
        $this->app->singleton(\App\Services\CacheService::class);

        // Register QueryOptimizationService
        $this->app->singleton(\App\Services\QueryOptimizationService::class);

        // Register PerformanceService
        $this->app->singleton(\App\Services\PerformanceService::class);

        // Register ReportService
        $this->app->singleton(\App\Services\ReportService::class);

        // Register Automation Services
        $this->app->singleton(\App\Services\WhatsAppService::class);
        $this->app->singleton(\App\Services\RiskCalculationService::class);
        $this->app->singleton(\App\Services\DailySummaryService::class);
        $this->app->singleton(\App\Services\AutomationEngine::class);
        
        // Register Phase 3 Automation Services
        $this->app->singleton(\App\Services\AttendanceAutomationService::class);
        $this->app->singleton(\App\Services\FeeReminderService::class);
        $this->app->singleton(\App\Services\AcademicAutomationService::class);
        
        // Register Phase 4 Automation Services
        $this->app->singleton(\App\Services\ClassLoggingService::class);
        $this->app->singleton(\App\Services\TeacherAlertService::class);
        $this->app->singleton(\App\Services\ScheduleAutomationService::class);
        $this->app->singleton(\App\Services\SubstituteManagementService::class);
        
        // Register Phase 5 Automation Services
        $this->app->singleton(\App\Services\LeadAutomationService::class);
        
        // Register Phase 6 Automation Services
        $this->app->singleton(\App\Services\AutomationCacheService::class);
        $this->app->singleton(\App\Services\AutomationPerformanceService::class);
        $this->app->singleton(\App\Services\AutomationAnalyticsService::class);
        
        // Register NotificationService
        $this->app->singleton(\App\Services\NotificationService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Blade components
        Blade::component('schedule-table-component', \App\Components\ScheduleTableComponent::class);
        
        // Register cache invalidation observers
        Student::observe(CacheInvalidationObserver::class);
        Batch::observe(CacheInvalidationObserver::class);
        Attendance::observe(CacheInvalidationObserver::class);
        Enrollment::observe(CacheInvalidationObserver::class);
        Enrollment::observe(\App\Observers\EnrollmentObserver::class);
        FeeRecord::observe(CacheInvalidationObserver::class);
        Fee::observe(CacheInvalidationObserver::class);
        Lead::observe(CacheInvalidationObserver::class);
        User::observe(CacheInvalidationObserver::class);
    }
}
