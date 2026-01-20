<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RoleBasedAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    /**
     * Property 2: Role-based Access Control Enforcement
     * For any user with a specific role (Teacher, Admin, Owner), they should only be able 
     * to access and modify data appropriate to their role and branch assignment.
     * Validates: Requirements 1.4, 7.1, 7.2, 7.4, 8.1, 8.2, 8.3, 14.3, 14.4
     * 
     * Feature: education-management-system, Property 2: Role-based Access Control Enforcement
     */
    public function test_owner_has_full_system_access(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $owner->assignRole('owner');

        // Test that owner has all permissions
        $this->assertTrue($owner->hasRole('owner'));
        
        // Test key permissions across all modules
        $this->assertTrue($owner->can('students.view'));
        $this->assertTrue($owner->can('students.create'));
        $this->assertTrue($owner->can('students.edit'));
        $this->assertTrue($owner->can('students.delete'));
        
        $this->assertTrue($owner->can('batches.view'));
        $this->assertTrue($owner->can('batches.create'));
        $this->assertTrue($owner->can('batches.edit'));
        $this->assertTrue($owner->can('batches.delete'));
        
        $this->assertTrue($owner->can('fees.view'));
        $this->assertTrue($owner->can('fees.create'));
        $this->assertTrue($owner->can('payments.record'));
        
        $this->assertTrue($owner->can('leads.view'));
        $this->assertTrue($owner->can('leads.convert'));
        
        $this->assertTrue($owner->can('branches.view-all'));
        $this->assertTrue($owner->can('users.create'));
        $this->assertTrue($owner->can('users.assign-roles'));
        
        $this->assertTrue($owner->can('system.settings'));
        $this->assertTrue($owner->can('dashboard.owner'));
    }

    public function test_admin_has_branch_level_access(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $admin = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $admin->assignRole('admin');

        // Test that admin has appropriate permissions
        $this->assertTrue($admin->hasRole('admin'));
        
        // Should have student management permissions
        $this->assertTrue($admin->can('students.view'));
        $this->assertTrue($admin->can('students.create'));
        $this->assertTrue($admin->can('students.edit'));
        $this->assertTrue($admin->can('students.delete'));
        
        // Should have batch management permissions
        $this->assertTrue($admin->can('batches.view'));
        $this->assertTrue($admin->can('batches.create'));
        $this->assertTrue($admin->can('batches.edit'));
        $this->assertTrue($admin->can('batches.delete'));
        
        // Should have fee management permissions
        $this->assertTrue($admin->can('fees.view'));
        $this->assertTrue($admin->can('fees.create'));
        $this->assertTrue($admin->can('payments.record'));
        
        // Should have lead management permissions
        $this->assertTrue($admin->can('leads.view'));
        $this->assertTrue($admin->can('leads.convert'));
        
        // Should have attendance permissions
        $this->assertTrue($admin->can('attendance.view'));
        $this->assertTrue($admin->can('attendance.mark'));
        
        // Should have reporting permissions
        $this->assertTrue($admin->can('reports.view'));
        $this->assertTrue($admin->can('reports.export'));
        
        // Should have dashboard access
        $this->assertTrue($admin->can('dashboard.admin'));
        
        // Should NOT have system-wide permissions
        $this->assertFalse($admin->can('branches.view-all'));
        $this->assertFalse($admin->can('system.settings'));
        $this->assertFalse($admin->can('users.assign-roles'));
        $this->assertFalse($admin->can('dashboard.owner'));
        
        // Should have branch-specific access
        $this->assertTrue($admin->can('branches.view-own'));
        $this->assertTrue($admin->canAccessBranch($branch->id));
    }

    public function test_teacher_has_limited_teaching_access(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $teacher = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teacher->assignRole('teacher');

        // Test that teacher has appropriate permissions
        $this->assertTrue($teacher->hasRole('teacher'));
        
        // Should have limited student viewing
        $this->assertTrue($teacher->can('students.view'));
        $this->assertFalse($teacher->can('students.create'));
        $this->assertFalse($teacher->can('students.edit'));
        $this->assertFalse($teacher->can('students.delete'));
        
        // Should have limited batch access (assigned only)
        $this->assertTrue($teacher->can('batches.view-assigned'));
        $this->assertFalse($teacher->can('batches.view'));
        $this->assertFalse($teacher->can('batches.create'));
        $this->assertFalse($teacher->can('batches.edit'));
        $this->assertFalse($teacher->can('batches.delete'));
        
        // Should have attendance permissions for assigned batches
        $this->assertTrue($teacher->can('attendance.view-assigned'));
        $this->assertTrue($teacher->can('attendance.mark'));
        $this->assertFalse($teacher->can('attendance.view'));
        
        // Should have test management permissions
        $this->assertTrue($teacher->can('tests.view'));
        $this->assertTrue($teacher->can('tests.create'));
        $this->assertTrue($teacher->can('tests.grade'));
        
        // Should have study material permissions
        $this->assertTrue($teacher->can('materials.view'));
        $this->assertTrue($teacher->can('materials.upload'));
        
        // Should have dashboard access
        $this->assertTrue($teacher->can('dashboard.teacher'));
        
        // Should NOT have administrative permissions
        $this->assertFalse($teacher->can('fees.view'));
        $this->assertFalse($teacher->can('leads.view'));
        $this->assertFalse($teacher->can('users.create'));
        $this->assertFalse($teacher->can('branches.view-all'));
        $this->assertFalse($teacher->can('dashboard.admin'));
        $this->assertFalse($teacher->can('dashboard.owner'));
    }

    public function test_student_has_self_service_access_only(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        $student = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $student->assignRole('student');

        // Test that student has appropriate permissions
        $this->assertTrue($student->hasRole('student'));
        
        // Should have own profile access
        $this->assertTrue($student->can('students.view-own'));
        $this->assertFalse($student->can('students.view'));
        $this->assertFalse($student->can('students.create'));
        $this->assertFalse($student->can('students.edit'));
        $this->assertFalse($student->can('students.delete'));
        
        // Should have own attendance access
        $this->assertTrue($student->can('attendance.view-own'));
        $this->assertFalse($student->can('attendance.view'));
        $this->assertFalse($student->can('attendance.mark'));
        
        // Should have own test results access
        $this->assertTrue($student->can('tests.view-own'));
        $this->assertFalse($student->can('tests.view'));
        $this->assertFalse($student->can('tests.create'));
        $this->assertFalse($student->can('tests.grade'));
        
        // Should have own fee access
        $this->assertTrue($student->can('fees.view-own'));
        $this->assertFalse($student->can('fees.view'));
        $this->assertFalse($student->can('fees.create'));
        
        // Should have study material access
        $this->assertTrue($student->can('materials.view'));
        $this->assertTrue($student->can('materials.download'));
        $this->assertFalse($student->can('materials.upload'));
        $this->assertFalse($student->can('materials.edit'));
        
        // Should have dashboard access
        $this->assertTrue($student->can('dashboard.student'));
        
        // Should NOT have any administrative permissions
        $this->assertFalse($student->can('batches.view'));
        $this->assertFalse($student->can('leads.view'));
        $this->assertFalse($student->can('users.view'));
        $this->assertFalse($student->can('reports.view'));
        $this->assertFalse($student->can('dashboard.admin'));
        $this->assertFalse($student->can('dashboard.teacher'));
        $this->assertFalse($student->can('dashboard.owner'));
    }

    public function test_branch_access_control_works_correctly(): void
    {
        $branch1 = Branch::create(['name' => 'Branch 1', 'status' => 'active']);
        $branch2 = Branch::create(['name' => 'Branch 2', 'status' => 'active']);

        $admin1 = User::factory()->create(['branch_id' => $branch1->id, 'status' => 'active']);
        $admin1->assignRole('admin');

        $admin2 = User::factory()->create(['branch_id' => $branch2->id, 'status' => 'active']);
        $admin2->assignRole('admin');

        $owner = User::factory()->create(['branch_id' => null, 'status' => 'active']);
        $owner->assignRole('owner');

        // Test branch access control
        $this->assertTrue($admin1->canAccessBranch($branch1->id));
        $this->assertFalse($admin1->canAccessBranch($branch2->id));

        $this->assertTrue($admin2->canAccessBranch($branch2->id));
        $this->assertFalse($admin2->canAccessBranch($branch1->id));

        // Owner should access all branches
        $this->assertTrue($owner->canAccessBranch($branch1->id));
        $this->assertTrue($owner->canAccessBranch($branch2->id));

        // Test accessible branches
        $this->assertEquals(1, $admin1->getAccessibleBranches()->count());
        $this->assertEquals($branch1->id, $admin1->getAccessibleBranches()->first()->id);

        $this->assertEquals(1, $admin2->getAccessibleBranches()->count());
        $this->assertEquals($branch2->id, $admin2->getAccessibleBranches()->first()->id);

        $this->assertEquals(2, $owner->getAccessibleBranches()->count());
    }

    public function test_role_hierarchy_and_permissions_are_enforced(): void
    {
        $branch = Branch::create(['name' => 'Test Branch', 'status' => 'active']);
        
        $owner = User::factory()->create(['status' => 'active']);
        $owner->assignRole('owner');
        
        $admin = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $admin->assignRole('admin');
        
        $teacher = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $teacher->assignRole('teacher');
        
        $student = User::factory()->create(['branch_id' => $branch->id, 'status' => 'active']);
        $student->assignRole('student');

        // Test permission hierarchy - higher roles should have more permissions
        $ownerPermissions = $owner->getAllPermissions()->count();
        $adminPermissions = $admin->getAllPermissions()->count();
        $teacherPermissions = $teacher->getAllPermissions()->count();
        $studentPermissions = $student->getAllPermissions()->count();

        $this->assertGreaterThan($adminPermissions, $ownerPermissions);
        $this->assertGreaterThan($teacherPermissions, $adminPermissions);
        $this->assertGreaterThan($studentPermissions, $teacherPermissions);

        // Test specific permission escalation
        $this->assertTrue($owner->can('system.settings'));
        $this->assertFalse($admin->can('system.settings'));
        $this->assertFalse($teacher->can('system.settings'));
        $this->assertFalse($student->can('system.settings'));

        $this->assertTrue($owner->can('users.create'));
        $this->assertTrue($admin->can('users.create'));
        $this->assertFalse($teacher->can('users.create'));
        $this->assertFalse($student->can('users.create'));

        $this->assertTrue($owner->can('attendance.mark'));
        $this->assertTrue($admin->can('attendance.mark'));
        $this->assertTrue($teacher->can('attendance.mark'));
        $this->assertFalse($student->can('attendance.mark'));
    }

    public function test_permission_groups_are_logically_organized(): void
    {
        $permissionConfig = config('permissions.groups');
        
        // Test that all expected permission groups exist
        $expectedGroups = [
            'students', 'batches', 'enrollments', 'attendance', 'fees', 
            'leads', 'tests', 'materials', 'communication', 'reports', 
            'branches', 'users', 'system', 'dashboard'
        ];

        foreach ($expectedGroups as $group) {
            $this->assertArrayHasKey($group, $permissionConfig);
            $this->assertArrayHasKey('label', $permissionConfig[$group]);
            $this->assertArrayHasKey('permissions', $permissionConfig[$group]);
            $this->assertNotEmpty($permissionConfig[$group]['permissions']);
        }

        // Test that permissions exist in database
        foreach ($permissionConfig as $group => $config) {
            foreach (array_keys($config['permissions']) as $permission) {
                $this->assertDatabaseHas('permissions', ['name' => $permission]);
            }
        }
    }

    public function test_role_definitions_are_properly_configured(): void
    {
        $roleConfig = config('permissions.roles');
        
        // Test that all expected roles exist
        $expectedRoles = ['owner', 'admin', 'teacher', 'student'];

        foreach ($expectedRoles as $roleName) {
            $this->assertArrayHasKey($roleName, $roleConfig);
            $this->assertArrayHasKey('label', $roleConfig[$roleName]);
            $this->assertArrayHasKey('description', $roleConfig[$roleName]);
            $this->assertArrayHasKey('level', $roleConfig[$roleName]);
            
            // Test that role exists in database
            $this->assertDatabaseHas('roles', ['name' => $roleName]);
        }

        // Test role hierarchy levels
        $this->assertEquals(1, $roleConfig['owner']['level']);
        $this->assertEquals(2, $roleConfig['admin']['level']);
        $this->assertEquals(3, $roleConfig['teacher']['level']);
        $this->assertEquals(4, $roleConfig['student']['level']);
    }

    public function test_users_can_only_access_appropriate_data_based_on_role(): void
    {
        $branch1 = Branch::create(['name' => 'Branch 1', 'status' => 'active']);
        $branch2 = Branch::create(['name' => 'Branch 2', 'status' => 'active']);

        // Create users in different branches
        $admin1 = User::factory()->create(['branch_id' => $branch1->id, 'status' => 'active']);
        $admin1->assignRole('admin');

        $teacher1 = User::factory()->create(['branch_id' => $branch1->id, 'status' => 'active']);
        $teacher1->assignRole('teacher');

        $teacher2 = User::factory()->create(['branch_id' => $branch2->id, 'status' => 'active']);
        $teacher2->assignRole('teacher');

        // Create students in different branches
        $student1 = Student::create([
            'branch_id' => $branch1->id,
            'name' => 'Student 1',
            'email' => 'student1@test.com',
            'status' => 'active'
        ]);

        $student2 = Student::create([
            'branch_id' => $branch2->id,
            'name' => 'Student 2',
            'email' => 'student2@test.com',
            'status' => 'active'
        ]);

        // Test data access with authentication
        $this->actingAs($admin1);
        
        // Admin1 should only see students from branch1 due to global scope
        $this->assertEquals(1, Student::count());
        $this->assertEquals($student1->id, Student::first()->id);

        // Switch to teacher1 (same branch)
        $this->actingAs($teacher1);
        $this->assertEquals(1, Student::count());
        $this->assertEquals($student1->id, Student::first()->id);

        // Switch to teacher2 (different branch)
        $this->actingAs($teacher2);
        $this->assertEquals(1, Student::count());
        $this->assertEquals($student2->id, Student::first()->id);
    }
}