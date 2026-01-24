<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

// Contracts
use App\Contracts\AttendanceMonitorInterface;
use App\Contracts\ProfileManagerInterface;
use App\Contracts\CalendarServiceInterface;
use App\Contracts\ScheduleServiceInterface;
use App\Contracts\AssignmentManagerInterface;
use App\Contracts\DoubtSystemInterface;
use App\Contracts\AnnouncementSystemInterface;
use App\Contracts\TeacherAttendanceInterface;

// Services
use App\Services\AttendanceMonitorService;
use App\Services\ProfileService;

class DashboardServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register interface bindings
        
        $this->app->bind(AttendanceMonitorInterface::class, AttendanceMonitorService::class);
        $this->app->bind(ProfileManagerInterface::class, ProfileService::class);
        // $this->app->bind(CalendarServiceInterface::class, CalendarService::class);
        // $this->app->bind(ScheduleServiceInterface::class, ScheduleService::class);
        // $this->app->bind(AssignmentManagerInterface::class, AssignmentGradingService::class);
        // $this->app->bind(DoubtSystemInterface::class, DoubtManagementService::class);
        // $this->app->bind(AnnouncementSystemInterface::class, AnnouncementApprovalService::class);
        // $this->app->bind(TeacherAttendanceInterface::class, TeacherAttendanceService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register view composers, event listeners, etc.
        // This will be expanded in subsequent tasks
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [
            AttendanceMonitorInterface::class,
            ProfileManagerInterface::class,
            CalendarServiceInterface::class,
            ScheduleServiceInterface::class,
            AssignmentManagerInterface::class,
            DoubtSystemInterface::class,
            AnnouncementSystemInterface::class,
            TeacherAttendanceInterface::class,
        ];
    }
}