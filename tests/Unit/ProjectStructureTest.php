<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Contracts\AttendanceMonitorInterface;
use App\Contracts\ProfileManagerInterface;
use App\Contracts\CalendarServiceInterface;
use App\Contracts\ScheduleServiceInterface;
use App\Contracts\AssignmentManagerInterface;
use App\Contracts\DoubtSystemInterface;
use App\Contracts\AnnouncementSystemInterface;
use App\Contracts\TeacherAttendanceInterface;
use App\Services\BaseService;
use App\Repositories\BaseRepository;
use App\Components\BaseComponent;

class ProjectStructureTest extends TestCase
{
    /**
     * Test that all core interfaces exist and are properly defined
     */
    public function test_core_interfaces_exist(): void
    {
        $interfaces = [
            AttendanceMonitorInterface::class,
            ProfileManagerInterface::class,
            CalendarServiceInterface::class,
            ScheduleServiceInterface::class,
            AssignmentManagerInterface::class,
            DoubtSystemInterface::class,
            AnnouncementSystemInterface::class,
            TeacherAttendanceInterface::class,
        ];

        foreach ($interfaces as $interface) {
            $this->assertTrue(
                interface_exists($interface),
                "Interface {$interface} should exist"
            );
        }
    }

    /**
     * Test that base classes exist and are properly defined
     */
    public function test_base_classes_exist(): void
    {
        $this->assertTrue(class_exists(BaseService::class));
        $this->assertTrue(class_exists(BaseRepository::class));
        $this->assertTrue(class_exists(BaseComponent::class));
    }

    /**
     * Test that required directories exist
     */
    public function test_required_directories_exist(): void
    {
        $directories = [
            app_path('Services'),
            app_path('Repositories'),
            app_path('Components'),
            app_path('Contracts'),
            base_path('tests/Property'),
        ];

        foreach ($directories as $directory) {
            $this->assertTrue(
                is_dir($directory),
                "Directory {$directory} should exist"
            );
        }
    }

    /**
     * Test that Eris is properly installed for property-based testing
     */
    public function test_eris_is_available(): void
    {
        $this->assertTrue(
            trait_exists(\Eris\TestTrait::class),
            'Eris TestTrait should be available for property-based testing'
        );
    }

    /**
     * Test that the DashboardServiceProvider is registered
     */
    public function test_dashboard_service_provider_is_registered(): void
    {
        $providers = config('app.providers', []);
        $bootstrapProviders = require base_path('bootstrap/providers.php');
        
        $allProviders = array_merge($providers, $bootstrapProviders);
        
        $this->assertContains(
            \App\Providers\DashboardServiceProvider::class,
            $allProviders,
            'DashboardServiceProvider should be registered'
        );
    }
}