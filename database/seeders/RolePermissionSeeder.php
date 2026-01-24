<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear cache to avoid issues
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions organized by module
        $permissions = [
            // Student management
            'students.view',
            'students.create',
            'students.edit',
            'students.delete',
            'students.view-own', // Students can view their own profile
            
            // Batch management
            'batches.view',
            'batches.create',
            'batches.edit',
            'batches.delete',
            'batches.view-assigned', // Teachers can view assigned batches
            
            // Enrollment management
            'enrollments.view',
            'enrollments.create',
            'enrollments.edit',
            'enrollments.delete',
            
            // Attendance management
            'attendance.view',
            'attendance.mark',
            'attendance.edit',
            'attendance.view-own', // Students can view their own attendance
            'attendance.view-assigned', // Teachers can view attendance for assigned batches
            
            // Fee management
            'fees.view',
            'fees.create',
            'fees.edit',
            'fees.delete',
            'fees.assign',
            'fee-records.view',
            'fee-records.create',
            'fee-records.edit',
            'fee-records.delete',
            'payments.record',
            'payments.view',
            'fees.view-own', // Students can view their own fees
            
            // Lead management (CRM)
            'leads.view',
            'leads.create',
            'leads.edit',
            'leads.delete',
            'leads.convert',
            'leads.assign',
            'leads.view-assigned', // View only assigned leads
            
            // Test/Assessment management
            'tests.view',
            'tests.create',
            'tests.edit',
            'tests.delete',
            'tests.grade',
            'test-results.view',
            'test-results.create',
            'test-results.edit',
            'tests.view-own', // Students can view their own test results
            
            // Study material management
            'materials.view',
            'materials.upload',
            'materials.edit',
            'materials.delete',
            'materials.download',
            
            // Communication & Notifications
            'messages.send',
            'messages.view',
            'messages.create',
            'messages.edit',
            'messages.delete',
            'notifications.send',
            'notifications.view',
            
            // Reports & Analytics
            'reports.view',
            'reports.export',
            'reports.attendance',
            'reports.fees',
            'reports.students',
            'reports.batches',
            'analytics.view',
            
            // Branch management
            'branches.view',
            'branches.create',
            'branches.edit',
            'branches.delete',
            'branches.view-all', // Owners can view all branches
            'branches.view-own', // Admins can view their own branch
            
            // User management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'users.assign-roles',
            'users.manage-permissions',
            
            // System administration
            'system.settings',
            'system.backup',
            'system.maintenance',
            'system.logs',
            
            // Dashboard access
            'dashboard.owner',
            'dashboard.admin',
            'dashboard.teacher',
            'dashboard.student',
        ];

        // Create all permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles and assign permissions
        
        // Owner role - full system access
        $owner = Role::firstOrCreate(['name' => 'owner']);
        $owner->syncPermissions(Permission::all());

        // Admin role - branch level management
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            // Student management
            'students.view', 'students.create', 'students.edit', 'students.delete',
            
            // Batch management
            'batches.view', 'batches.create', 'batches.edit', 'batches.delete',
            
            // Enrollment management
            'enrollments.view', 'enrollments.create', 'enrollments.edit', 'enrollments.delete',
            
            // Attendance management
            'attendance.view', 'attendance.mark', 'attendance.edit',
            
            // Fee management
            'fees.view', 'fees.create', 'fees.edit', 'fees.delete', 'fees.assign',
            'fee-records.view', 'fee-records.create', 'fee-records.edit', 'fee-records.delete',
            'payments.record', 'payments.view',
            
            // Lead management
            'leads.view', 'leads.create', 'leads.edit', 'leads.delete', 'leads.convert', 'leads.assign',
            
            // Test management
            'tests.view', 'tests.create', 'tests.edit', 'tests.delete', 'tests.grade',
            'test-results.view', 'test-results.create', 'test-results.edit',
            
            // Study materials
            'materials.view', 'materials.upload', 'materials.edit', 'materials.delete', 'materials.download',
            
            // Communication
            'messages.send', 'messages.view', 'messages.create', 'messages.edit', 'messages.delete',
            'notifications.send', 'notifications.view',
            
            // Reports
            'reports.view', 'reports.export', 'reports.attendance', 'reports.fees', 
            'reports.students', 'reports.batches', 'analytics.view',
            
            // Branch access
            'branches.view-own',
            
            // User management (limited)
            'users.view', 'users.create', 'users.edit',
            
            // Dashboard
            'dashboard.admin',
        ]);

        // Teacher role - teaching focused access
        $teacher = Role::firstOrCreate(['name' => 'teacher']);
        $teacher->syncPermissions([
            // Student viewing (assigned batches only)
            'students.view',
            
            // Batch viewing (assigned only)
            'batches.view-assigned',
            
            // Attendance management (assigned batches)
            'attendance.view-assigned', 'attendance.mark',
            
            // Test management (assigned batches)
            'tests.view', 'tests.create', 'tests.edit', 'tests.grade',
            'test-results.view', 'test-results.create', 'test-results.edit',
            
            // Study materials (assigned batches)
            'materials.view', 'materials.upload', 'materials.edit', 'materials.download',
            
            // Basic communication
            'messages.view', 'notifications.view',
            
            // Basic reports (assigned batches)
            'reports.attendance', 'reports.students',
            
            // Dashboard
            'dashboard.teacher',
        ]);

        // Student role - self-service access
        $student = Role::firstOrCreate(['name' => 'student']);
        $student->syncPermissions([
            // Own profile
            'students.view-own',
            
            // Own attendance
            'attendance.view-own',
            
            // Own test results
            'tests.view-own',
            
            // Own fees
            'fees.view-own',
            
            // Study materials (enrolled batches)
            'materials.view', 'materials.download',
            
            // Basic communication
            'messages.view', 'notifications.view',
            
            // Dashboard
            'dashboard.student',
        ]);
    }
}