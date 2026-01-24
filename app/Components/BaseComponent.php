<?php

namespace App\Components;

use Illuminate\View\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\View\View;

abstract class BaseComponent extends Component
{
    /**
     * The authenticated user
     */
    protected $user;

    /**
     * Component cache TTL in seconds
     */
    protected int $cacheTtl = 300; // 5 minutes

    /**
     * Whether this component should be cached
     */
    protected bool $cacheable = false;

    /**
     * Create a new component instance
     */
    public function __construct()
    {
        $this->user = Auth::user();
    }

    /**
     * Get the view / contents that represent the component
     */
    abstract public function render(): View;

    /**
     * Get the cache key for this component
     */
    protected function getCacheKey(): string
    {
        $className = class_basename(static::class);
        $userId = $this->user ? $this->user->id : 'guest';
        
        return "component:{$className}:{$userId}";
    }

    /**
     * Check if user has required role
     */
    protected function hasRole(string $role): bool
    {
        return $this->user && $this->user->hasRole($role);
    }

    /**
     * Check if user has any of the required roles
     */
    protected function hasAnyRole(array $roles): bool
    {
        return $this->user && $this->user->hasAnyRole($roles);
    }

    /**
     * Check if user has required permission
     */
    protected function hasPermission(string $permission): bool
    {
        return $this->user && $this->user->can($permission);
    }

    /**
     * Get user's branch ID
     */
    protected function getUserBranchId(): ?int
    {
        return $this->user ? $this->user->branch_id : null;
    }

    /**
     * Check if user is owner (has access to all branches)
     */
    protected function isOwner(): bool
    {
        return $this->hasRole('owner');
    }

    /**
     * Check if user is admin
     */
    protected function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is teacher
     */
    protected function isTeacher(): bool
    {
        return $this->hasRole('teacher');
    }

    /**
     * Check if user is student
     */
    protected function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    /**
     * Get component data for view
     */
    protected function getComponentData(): array
    {
        return [
            'user' => $this->user,
            'userRole' => $this->getUserRole(),
            'branchId' => $this->getUserBranchId(),
        ];
    }

    /**
     * Get user's primary role
     */
    protected function getUserRole(): ?string
    {
        if (!$this->user) {
            return null;
        }

        $roles = $this->user->getRoleNames();
        
        // Return the first role (assuming single role per user)
        return $roles->first();
    }

    /**
     * Format data for JSON response
     */
    protected function formatForJson(array $data): array
    {
        return array_map(function ($item) {
            if ($item instanceof \Illuminate\Database\Eloquent\Model) {
                return $item->toArray();
            }
            if ($item instanceof \Illuminate\Support\Collection) {
                return $item->toArray();
            }
            return $item;
        }, $data);
    }

    /**
     * Handle component errors gracefully
     */
    protected function handleError(\Exception $e, string $fallbackMessage = 'An error occurred'): array
    {
        \Log::error("Component error in " . static::class . ": " . $e->getMessage(), [
            'exception' => $e,
            'user_id' => $this->user ? $this->user->id : null,
        ]);

        return [
            'error' => true,
            'message' => app()->environment('production') ? $fallbackMessage : $e->getMessage(),
        ];
    }

    /**
     * Get default component attributes
     */
    protected function getDefaultAttributes(): array
    {
        return [
            'class' => 'component-' . \Illuminate\Support\Str::kebab(class_basename(static::class)),
            'data-component' => class_basename(static::class),
        ];
    }

    /**
     * Merge component attributes with defaults
     */
    protected function mergeAttributes(array $attributes = []): array
    {
        return array_merge($this->getDefaultAttributes(), $attributes);
    }

    /**
     * Check if component should be rendered based on user permissions
     */
    public function shouldRender(): bool
    {
        // Override in child classes to add permission checks
        return true;
    }

    /**
     * Get component view name based on class name
     */
    protected function getViewName(): string
    {
        $className = class_basename(static::class);
        return 'components.' . \Illuminate\Support\Str::kebab(str_replace('Component', '', $className));
    }
}