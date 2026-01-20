<?php

namespace App\Services;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class PermissionService
{
    /**
     * Get all permission groups from configuration
     */
    public function getPermissionGroups(): array
    {
        return config('permissions.groups', []);
    }

    /**
     * Get all role definitions from configuration
     */
    public function getRoleDefinitions(): array
    {
        return config('permissions.roles', []);
    }

    /**
     * Check if user can access a specific branch
     */
    public function canAccessBranch(User $user, int $branchId): bool
    {
        // Owners can access all branches
        if ($user->hasRole('owner')) {
            return true;
        }

        // Other users can only access their assigned branch
        return $user->branch_id === $branchId;
    }

    /**
     * Get accessible branches for a user
     */
    public function getAccessibleBranches(User $user)
    {
        return $user->getAccessibleBranches();
    }

    /**
     * Check if user can access a specific batch
     */
    public function canAccessBatch(User $user, int $batchId): bool
    {
        // Owners and admins can access all batches (within their branch scope)
        if ($user->hasAnyRole(['owner', 'admin'])) {
            return true;
        }

        // Teachers can only access assigned batches
        if ($user->hasRole('teacher')) {
            return $user->teachingBatches()->where('id', $batchId)->exists();
        }

        // Students can access batches they are enrolled in
        if ($user->hasRole('student')) {
            // This would need to be implemented when we have student-user relationship
            return false;
        }

        return false;
    }

    /**
     * Get permissions by group
     */
    public function getPermissionsByGroup(string $group): array
    {
        $groups = $this->getPermissionGroups();
        return $groups[$group]['permissions'] ?? [];
    }

    /**
     * Get all permissions for a role
     */
    public function getRolePermissions(string $roleName): array
    {
        $role = Role::findByName($roleName);
        return $role ? $role->permissions->pluck('name')->toArray() : [];
    }

    /**
     * Assign role to user with branch validation
     */
    public function assignRoleToUser(User $user, string $roleName, ?int $branchId = null): bool
    {
        // Validate role exists
        if (!Role::where('name', $roleName)->exists()) {
            return false;
        }

        // For non-owner roles, ensure branch is assigned
        if ($roleName !== 'owner' && !$branchId && !$user->branch_id) {
            return false;
        }

        // Update branch if provided
        if ($branchId) {
            $user->update(['branch_id' => $branchId]);
        }

        // Assign role
        $user->syncRoles([$roleName]);

        return true;
    }

    /**
     * Get user's effective permissions (including role-based permissions)
     */
    public function getUserEffectivePermissions(User $user): array
    {
        return $user->getAllPermissions()->pluck('name')->toArray();
    }

    /**
     * Check if user has permission with context
     */
    public function hasPermissionWithContext(User $user, string $permission, array $context = []): bool
    {
        // Basic permission check
        if (!$user->can($permission)) {
            return false;
        }

        // Context-specific checks
        if (isset($context['branch_id'])) {
            if (!$this->canAccessBranch($user, $context['branch_id'])) {
                return false;
            }
        }

        if (isset($context['batch_id'])) {
            if (!$this->canAccessBatch($user, $context['batch_id'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get dashboard permissions for user
     */
    public function getDashboardPermissions(User $user): array
    {
        $permissions = [];

        if ($user->can('dashboard.owner')) {
            $permissions[] = 'owner';
        }

        if ($user->can('dashboard.admin')) {
            $permissions[] = 'admin';
        }

        if ($user->can('dashboard.teacher')) {
            $permissions[] = 'teacher';
        }

        if ($user->can('dashboard.student')) {
            $permissions[] = 'student';
        }

        return $permissions;
    }

    /**
     * Get navigation menu items based on user permissions
     */
    public function getNavigationItems(User $user): array
    {
        $items = [];

        // Dashboard
        if ($user->can('dashboard.owner') || $user->can('dashboard.admin') || 
            $user->can('dashboard.teacher') || $user->can('dashboard.student')) {
            $items['dashboard'] = [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => 'home'
            ];
        }

        // Students
        if ($user->can('students.view')) {
            $items['students'] = [
                'label' => 'Students',
                'route' => 'students.index',
                'icon' => 'users'
            ];
        }

        // Batches
        if ($user->can('batches.view') || $user->can('batches.view-assigned')) {
            $items['batches'] = [
                'label' => 'Batches',
                'route' => 'batches.index',
                'icon' => 'academic-cap'
            ];
        }

        // Attendance
        if ($user->can('attendance.view') || $user->can('attendance.view-assigned')) {
            $items['attendance'] = [
                'label' => 'Attendance',
                'route' => 'attendance.index',
                'icon' => 'clipboard-check'
            ];
        }

        // Fees
        if ($user->can('fees.view')) {
            $items['fees'] = [
                'label' => 'Fees',
                'route' => 'fees.index',
                'icon' => 'currency-dollar'
            ];
        }

        // Leads
        if ($user->can('leads.view')) {
            $items['leads'] = [
                'label' => 'Leads',
                'route' => 'leads.index',
                'icon' => 'user-plus'
            ];
        }

        // Reports
        if ($user->can('reports.view')) {
            $items['reports'] = [
                'label' => 'Reports',
                'route' => 'reports.index',
                'icon' => 'chart-bar'
            ];
        }

        // Users (Admin only)
        if ($user->can('users.view')) {
            $items['users'] = [
                'label' => 'Users',
                'route' => 'users.index',
                'icon' => 'user-group'
            ];
        }

        return $items;
    }
}