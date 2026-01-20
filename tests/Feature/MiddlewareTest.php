<?php

namespace Tests\Feature;

use App\Http\Middleware\BranchScopeMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\TeacherBatchAccessMiddleware;
use App\Models\Branch;
use App\Models\User;
use App\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class MiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_branch_scope_middleware_allows_owners_full_access(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $owner->assignRole('owner');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $owner);

        $middleware = new BranchScopeMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'));

        $this->assertEquals('success', $response->getContent());
    }

    public function test_branch_scope_middleware_restricts_users_without_branch(): void
    {
        $user = User::factory()->create(['branch_id' => null, 'status' => 'active']);
        $user->assignRole('admin');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $user);

        $middleware = new BranchScopeMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'));

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertStringContainsString('No branch assigned', $response->getContent());
    }

    public function test_branch_scope_middleware_blocks_inactive_users(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $user = User::factory()->create(['branch_id' => $branch->id, 'status' => 'inactive']);
        $user->assignRole('admin');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $user);

        $middleware = new BranchScopeMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'));

        $this->assertEquals(302, $response->getStatusCode()); // Redirect to login
    }

    public function test_role_middleware_allows_users_with_correct_role(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('admin');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $user);

        $middleware = new RoleMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'), 'admin');

        $this->assertEquals('success', $response->getContent());
    }

    public function test_role_middleware_blocks_users_without_correct_role(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('teacher');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $user);

        $middleware = new RoleMiddleware();
        
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $middleware->handle($request, fn($req) => response('success'), 'admin');
    }

    public function test_role_middleware_allows_users_with_any_of_multiple_roles(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('teacher');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $user);

        $middleware = new RoleMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'), 'admin', 'teacher');

        $this->assertEquals('success', $response->getContent());
    }

    public function test_permission_middleware_allows_users_with_correct_permission(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('admin');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $user);

        $middleware = new PermissionMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'), 'students.view');

        $this->assertEquals('success', $response->getContent());
    }

    public function test_permission_middleware_blocks_users_without_permission(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('student');

        $request = Request::create('/test');
        $request->setUserResolver(fn() => $user);

        $middleware = new PermissionMiddleware();
        
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $middleware->handle($request, fn($req) => response('success'), 'students.create');
    }

    public function test_teacher_batch_access_middleware_allows_assigned_teacher(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $teacher = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teacher->assignRole('teacher');

        $batch = Batch::create([
            'branch_id' => $branch->id,
            'name' => 'Test Batch',
            'teacher_id' => $teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
            'start_date' => now(),
            'status' => 'active'
        ]);

        $request = Request::create('/test', 'GET', ['batch_id' => $batch->id]);
        $request->setUserResolver(fn() => $teacher);

        $middleware = new TeacherBatchAccessMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'));

        $this->assertEquals('success', $response->getContent());
    }

    public function test_teacher_batch_access_middleware_blocks_unassigned_teacher(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $teacher1 = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teacher1->assignRole('teacher');

        $teacher2 = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teacher2->assignRole('teacher');

        $batch = Batch::create([
            'branch_id' => $branch->id,
            'name' => 'Test Batch',
            'teacher_id' => $teacher1->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
            'start_date' => now(),
            'status' => 'active'
        ]);

        $request = Request::create('/test', 'GET', ['batch_id' => $batch->id]);
        $request->setUserResolver(fn() => $teacher2);

        $middleware = new TeacherBatchAccessMiddleware();
        
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $middleware->handle($request, fn($req) => response('success'));
    }

    public function test_teacher_batch_access_middleware_allows_admin_access(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $admin = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $admin->assignRole('admin');

        $teacher = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teacher->assignRole('teacher');

        $batch = Batch::create([
            'branch_id' => $branch->id,
            'name' => 'Test Batch',
            'teacher_id' => $teacher->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'days_of_week' => ['monday'],
            'start_date' => now(),
            'status' => 'active'
        ]);

        $request = Request::create('/test', 'GET', ['batch_id' => $batch->id]);
        $request->setUserResolver(fn() => $admin);

        $middleware = new TeacherBatchAccessMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'));

        $this->assertEquals('success', $response->getContent());
    }

    public function test_middleware_handles_json_requests_appropriately(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('student');

        $request = Request::create('/api/test', 'GET');
        $request->headers->set('Accept', 'application/json');
        $request->setUserResolver(fn() => $user);

        $middleware = new PermissionMiddleware();
        $response = $middleware->handle($request, fn($req) => response('success'), 'students.create');

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertJson($response->getContent());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertArrayHasKey('required_permissions', $responseData);
        $this->assertArrayHasKey('user_permissions', $responseData);
    }
}