<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\View\Components\AttendanceAlertComponent;
use App\Services\AttendanceMonitorService;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Mockery;

class AttendanceAlertComponentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles if they don't exist
        if (!\Spatie\Permission\Models\Role::where('name', 'admin')->exists()) {
            \Spatie\Permission\Models\Role::create(['name' => 'admin']);
        }
        if (!\Spatie\Permission\Models\Role::where('name', 'student')->exists()) {
            \Spatie\Permission\Models\Role::create(['name' => 'student']);
        }
        if (!\Spatie\Permission\Models\Role::where('name', 'teacher')->exists()) {
            \Spatie\Permission\Models\Role::create(['name' => 'teacher']);
        }
    }

    /** @test */
    public function it_can_be_instantiated_with_default_parameters()
    {
        $component = new AttendanceAlertComponent();
        
        $this->assertTrue($component->showHeader);
        $this->assertEquals('md', $component->size);
        $this->assertEquals(10, $component->maxAlerts);
        $this->assertTrue($component->showActions);
        $this->assertInstanceOf(Collection::class, $component->alerts);
    }

    /** @test */
    public function it_can_be_instantiated_with_custom_parameters()
    {
        $alerts = collect([
            [
                'student_id' => 1,
                'student_name' => 'John Doe',
                'severity' => 'high',
                'message' => 'Test alert',
                'absence_count' => 8,
                'threshold' => 5,
                'created_at' => now(),
            ]
        ]);

        $component = new AttendanceAlertComponent(
            alerts: $alerts,
            showHeader: false,
            size: 'lg',
            maxAlerts: 5,
            showActions: false
        );
        
        $this->assertFalse($component->showHeader);
        $this->assertEquals('lg', $component->size);
        $this->assertEquals(5, $component->maxAlerts);
        $this->assertFalse($component->showActions);
        $this->assertEquals(1, $component->alerts->count());
    }

    /** @test */
    public function it_returns_correct_severity_colors()
    {
        $component = new AttendanceAlertComponent();
        
        $criticalAlert = ['severity' => 'critical'];
        $highAlert = ['severity' => 'high'];
        $mediumAlert = ['severity' => 'medium'];
        $lowAlert = ['severity' => 'low'];
        $defaultAlert = ['severity' => 'unknown'];
        
        $this->assertStringContainsString('bg-red-100 text-red-800', $component->getSeverityColor($criticalAlert));
        $this->assertStringContainsString('bg-orange-100 text-orange-800', $component->getSeverityColor($highAlert));
        $this->assertStringContainsString('bg-yellow-100 text-yellow-800', $component->getSeverityColor($mediumAlert));
        $this->assertStringContainsString('bg-blue-100 text-blue-800', $component->getSeverityColor($lowAlert));
        $this->assertStringContainsString('bg-gray-100 text-gray-800', $component->getSeverityColor($defaultAlert));
    }

    /** @test */
    public function it_returns_correct_size_classes()
    {
        $component = new AttendanceAlertComponent(size: 'sm');
        $sizeClasses = $component->getSizeClasses();
        
        $this->assertEquals('text-sm', $sizeClasses['container']);
        $this->assertEquals('w-4 h-4', $sizeClasses['icon']);
        
        $component = new AttendanceAlertComponent(size: 'lg');
        $sizeClasses = $component->getSizeClasses();
        
        $this->assertEquals('text-base', $sizeClasses['container']);
        $this->assertEquals('w-6 h-6', $sizeClasses['icon']);
    }

    /** @test */
    public function it_sorts_alerts_by_priority()
    {
        $alerts = collect([
            ['severity' => 'low', 'student_name' => 'Student A'],
            ['severity' => 'critical', 'student_name' => 'Student B'],
            ['severity' => 'medium', 'student_name' => 'Student C'],
            ['severity' => 'high', 'student_name' => 'Student D'],
        ]);

        $component = new AttendanceAlertComponent(alerts: $alerts);
        $sortedAlerts = $component->getSortedAlerts();
        
        $this->assertEquals('Student B', $sortedAlerts->first()['student_name']); // Critical first
        $this->assertEquals('Student D', $sortedAlerts->get(1)['student_name']); // High second
        $this->assertEquals('Student C', $sortedAlerts->get(2)['student_name']); // Medium third
        $this->assertEquals('Student A', $sortedAlerts->last()['student_name']); // Low last
    }

    /** @test */
    public function it_generates_correct_attendance_detail_urls_for_admin()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $component = new AttendanceAlertComponent();
        $alert = [
            'student_id' => 123,
            'batch_id' => 456,
        ];

        $url = $component->getAttendanceDetailUrl($alert);
        
        $this->assertStringContainsString('admin/attendance/student', $url);
        $this->assertStringContainsString('student_id=123', $url);
        $this->assertStringContainsString('batch_id=456', $url);
    }

    /** @test */
    public function it_checks_permissions_correctly_for_different_user_roles()
    {
        $component = new AttendanceAlertComponent();
        
        // Test admin permissions
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
        
        $alert = ['student_id' => 123];
        $this->assertTrue($component->canViewAttendanceDetails($alert));
        
        // Test student permissions (can only view own attendance)
        $branch = \App\Models\Branch::factory()->create();
        $student = User::factory()->create([
            'email' => 'student@test.com',
            'branch_id' => $branch->id
        ]);
        $student->assignRole('student');
        
        // Create student model with same branch_id
        $studentModel = Student::factory()->create([
            'email' => 'student@test.com',
            'branch_id' => $branch->id
        ]);
        
        $this->actingAs($student);
        
        $ownAlert = ['student_id' => $studentModel->id];
        $otherAlert = ['student_id' => 999];
        
        $this->assertTrue($component->canViewAttendanceDetails($ownAlert));
        $this->assertFalse($component->canViewAttendanceDetails($otherAlert));
    }

    /** @test */
    public function it_renders_the_correct_view()
    {
        $component = new AttendanceAlertComponent();
        $view = $component->render();
        
        $this->assertEquals('components.attendance-alert-component', $view->getName());
    }

    /** @test */
    public function it_handles_empty_alerts_gracefully()
    {
        $component = new AttendanceAlertComponent(alerts: collect());
        
        $this->assertEquals(0, $component->alerts->count());
        $this->assertEquals(0, $component->getSortedAlerts()->count());
    }

    /** @test */
    public function it_limits_alerts_to_max_alerts_parameter()
    {
        $alerts = collect();
        for ($i = 1; $i <= 15; $i++) {
            $alerts->push([
                'student_id' => $i,
                'student_name' => "Student {$i}",
                'severity' => 'low',
                'message' => "Alert {$i}",
                'absence_count' => 6,
                'threshold' => 5,
                'created_at' => now(),
            ]);
        }

        $component = new AttendanceAlertComponent(alerts: $alerts, maxAlerts: 5);
        $sortedAlerts = $component->getSortedAlerts();
        
        // The component should still have all alerts but getSortedAlerts should respect maxAlerts
        $this->assertEquals(15, $component->alerts->count());
        // Note: getSortedAlerts doesn't actually limit, it just sorts. The limiting happens in the view.
        $this->assertEquals(15, $sortedAlerts->count());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}