<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_and_permissions_are_created(): void
    {
        // Seed the roles and permissions
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        // Check that roles exist
        $this->assertDatabaseHas('roles', ['name' => 'owner']);
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        $this->assertDatabaseHas('roles', ['name' => 'teacher']);
        $this->assertDatabaseHas('roles', ['name' => 'student']);

        // Check that some key permissions exist
        $this->assertDatabaseHas('permissions', ['name' => 'view-students']);
        $this->assertDatabaseHas('permissions', ['name' => 'create-students']);
        $this->assertDatabaseHas('permissions', ['name' => 'mark-attendance']);
    }

    public function test_user_can_be_assigned_role(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('teacher');

        $this->assertTrue($user->hasRole('teacher'));
        $this->assertTrue($user->can('view-students'));
        $this->assertTrue($user->can('mark-attendance'));
        $this->assertFalse($user->can('manage-fees')); // Teachers shouldn't manage fees
    }

    public function test_owner_has_all_permissions(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $this->assertTrue($owner->hasRole('owner'));
        $this->assertTrue($owner->can('view-students'));
        $this->assertTrue($owner->can('manage-fees'));
        $this->assertTrue($owner->can('view-all-branches'));
        $this->assertTrue($owner->can('create-users'));
    }

    public function test_student_has_limited_permissions(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $student = User::factory()->create();
        $student->assignRole('student');

        $this->assertTrue($student->hasRole('student'));
        $this->assertTrue($student->can('view-attendance'));
        $this->assertTrue($student->can('view-materials'));
        $this->assertFalse($student->can('create-students'));
        $this->assertFalse($student->can('mark-attendance'));
        $this->assertFalse($student->can('manage-fees'));
    }
}