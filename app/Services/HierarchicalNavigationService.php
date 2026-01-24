<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Batch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;

class HierarchicalNavigationService
{
    const SESSION_CURRENT_BRANCH = 'hierarchical_nav.current_branch';
    const SESSION_CURRENT_BATCH = 'hierarchical_nav.current_batch';
    const SESSION_NAVIGATION_CONTEXT = 'hierarchical_nav.context';

    /**
     * Get all branches accessible to the current user
     */
    public function getBranches(): Collection
    {
        $user = Auth::user();
        
        if (!$user) {
            return collect();
        }

        // Owner can see all branches
        if ($user->hasRole('owner')) {
            return Branch::active()->orderBy('name')->get();
        }

        // Other users can only see their assigned branch
        if ($user->branch_id) {
            return Branch::where('id', $user->branch_id)->active()->get();
        }

        return collect();
    }

    /**
     * Get batches for a specific branch
     */
    public function getBatchesByBranch(int $branchId): Collection
    {
        $user = Auth::user();
        
        if (!$user) {
            return collect();
        }

        // Verify user has access to this branch
        if (!$this->canAccessBranch($branchId)) {
            return collect();
        }

        return Batch::where('branch_id', $branchId)
                   ->active()
                   ->orderBy('name')
                   ->get();
    }

    /**
     * Set the current branch in session
     */
    public function setCurrentBranch(int $branchId): void
    {
        if (!$this->canAccessBranch($branchId)) {
            throw new \InvalidArgumentException('Access denied to branch');
        }

        Session::put(self::SESSION_CURRENT_BRANCH, $branchId);
        
        // Clear current batch when branch changes
        Session::forget(self::SESSION_CURRENT_BATCH);
        
        $this->updateNavigationContext();
    }

    /**
     * Set the current batch in session
     */
    public function setCurrentBatch(int $batchId): void
    {
        $batch = Batch::find($batchId);
        
        if (!$batch || !$this->canAccessBranch($batch->branch_id)) {
            throw new \InvalidArgumentException('Access denied to batch');
        }

        // Ensure the branch is set correctly
        if ($this->getCurrentBranchId() !== $batch->branch_id) {
            $this->setCurrentBranch($batch->branch_id);
        }

        Session::put(self::SESSION_CURRENT_BATCH, $batchId);
        $this->updateNavigationContext();
    }

    /**
     * Get the current navigation context
     */
    public function getCurrentContext(): array
    {
        $branchId = $this->getCurrentBranchId();
        $batchId = $this->getCurrentBatchId();

        $context = [
            'branch_id' => $branchId,
            'batch_id' => $batchId,
            'branch' => null,
            'batch' => null,
            'breadcrumbs' => [],
            'available_branches' => $this->getBranches(),
            'available_batches' => collect()
        ];

        if ($branchId) {
            $context['branch'] = Branch::find($branchId);
            $context['available_batches'] = $this->getBatchesByBranch($branchId);
            
            if ($context['branch']) {
                $context['breadcrumbs'][] = [
                    'label' => $context['branch']->name,
                    'url' => null,
                    'type' => 'branch'
                ];
            }
        }

        if ($batchId && $context['branch']) {
            $context['batch'] = Batch::find($batchId);
            
            if ($context['batch']) {
                $context['breadcrumbs'][] = [
                    'label' => $context['batch']->name,
                    'url' => null,
                    'type' => 'batch'
                ];
            }
        }

        return $context;
    }

    /**
     * Get current branch ID from session
     */
    public function getCurrentBranchId(): ?int
    {
        return Session::get(self::SESSION_CURRENT_BRANCH);
    }

    /**
     * Get current batch ID from session
     */
    public function getCurrentBatchId(): ?int
    {
        return Session::get(self::SESSION_CURRENT_BATCH);
    }

    /**
     * Get current branch model
     */
    public function getCurrentBranch(): ?Branch
    {
        $branchId = $this->getCurrentBranchId();
        return $branchId ? Branch::find($branchId) : null;
    }

    /**
     * Get current batch model
     */
    public function getCurrentBatch(): ?Batch
    {
        $batchId = $this->getCurrentBatchId();
        return $batchId ? Batch::find($batchId) : null;
    }

    /**
     * Clear navigation context
     */
    public function clearContext(): void
    {
        Session::forget([
            self::SESSION_CURRENT_BRANCH,
            self::SESSION_CURRENT_BATCH,
            self::SESSION_NAVIGATION_CONTEXT
        ]);
    }

    /**
     * Check if user can access a specific branch
     */
    public function canAccessBranch(int $branchId): bool
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        // Owner can access all branches
        if ($user->hasRole('owner')) {
            return true;
        }

        // Other users can only access their assigned branch
        return $user->branch_id === $branchId;
    }

    /**
     * Check if user can access a specific batch
     */
    public function canAccessBatch(int $batchId): bool
    {
        $batch = Batch::find($batchId);
        
        if (!$batch) {
            return false;
        }

        return $this->canAccessBranch($batch->branch_id);
    }

    /**
     * Auto-select branch for non-owner users
     */
    public function autoSelectBranchForUser(): void
    {
        $user = Auth::user();
        
        if (!$user || $user->hasRole('owner')) {
            return;
        }

        // Auto-select user's branch if not already selected
        if (!$this->getCurrentBranchId() && $user->branch_id) {
            $this->setCurrentBranch($user->branch_id);
        }
    }

    /**
     * Get navigation state for frontend
     */
    public function getNavigationState(): array
    {
        $context = $this->getCurrentContext();
        
        return [
            'current_branch_id' => $context['branch_id'],
            'current_batch_id' => $context['batch_id'],
            'branches' => $context['available_branches']->map(function ($branch) {
                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'status' => $branch->status
                ];
            }),
            'batches' => $context['available_batches']->map(function ($batch) {
                return [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'status' => $batch->status,
                    'student_count' => $batch->getCurrentEnrollmentCount(),
                    'max_students' => $batch->max_students,
                    'seat_availability' => $batch->getSeatAvailabilityDisplay()
                ];
            }),
            'breadcrumbs' => $context['breadcrumbs'],
            'can_change_branch' => Auth::user()?->hasRole('owner') ?? false
        ];
    }

    /**
     * Apply hierarchical filters to a query builder
     */
    public function applyHierarchicalFilters($query, array $options = [])
    {
        $branchId = $options['branch_id'] ?? $this->getCurrentBranchId();
        $batchId = $options['batch_id'] ?? $this->getCurrentBatchId();

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($batchId && $query->getModel()->getTable() !== 'branches') {
            // Only apply batch filter if the model has a batch_id column
            $columns = \Schema::getColumnListing($query->getModel()->getTable());
            if (in_array('batch_id', $columns)) {
                $query->where('batch_id', $batchId);
            }
        }

        return $query;
    }

    /**
     * Get filtered data with hierarchical context
     */
    public function getFilteredData(string $modelClass, array $options = []): Collection
    {
        $query = $modelClass::query();
        
        // Apply hierarchical filters
        $this->applyHierarchicalFilters($query, $options);
        
        // Apply additional filters if provided
        if (isset($options['filters'])) {
            foreach ($options['filters'] as $field => $value) {
                if ($value !== null && $value !== '') {
                    $query->where($field, $value);
                }
            }
        }

        // Apply ordering
        if (isset($options['order_by'])) {
            $direction = $options['order_direction'] ?? 'asc';
            $query->orderBy($options['order_by'], $direction);
        }

        return $query->get();
    }

    /**
     * Update navigation context in session
     */
    private function updateNavigationContext(): void
    {
        $context = $this->getCurrentContext();
        Session::put(self::SESSION_NAVIGATION_CONTEXT, $context);
    }

    /**
     * Validate navigation state and fix inconsistencies
     */
    public function validateAndFixNavigationState(): void
    {
        $branchId = $this->getCurrentBranchId();
        $batchId = $this->getCurrentBatchId();

        // Check if current branch is still accessible
        if ($branchId && !$this->canAccessBranch($branchId)) {
            $this->clearContext();
            $this->autoSelectBranchForUser();
            return;
        }

        // Check if current batch still belongs to current branch
        if ($batchId && $branchId) {
            $batch = Batch::find($batchId);
            if (!$batch || $batch->branch_id !== $branchId) {
                Session::forget(self::SESSION_CURRENT_BATCH);
                $this->updateNavigationContext();
            }
        }

        // Auto-select branch if none selected
        if (!$branchId) {
            $this->autoSelectBranchForUser();
        }
    }

    /**
     * Get summary statistics for current context
     */
    public function getContextSummary(): array
    {
        $context = $this->getCurrentContext();
        $summary = [
            'branch_count' => $context['available_branches']->count(),
            'batch_count' => $context['available_batches']->count(),
            'current_branch_name' => $context['branch']?->name,
            'current_batch_name' => $context['batch']?->name
        ];

        if ($context['branch']) {
            $summary['branch_stats'] = [
                'total_students' => $context['branch']->getTotalStudents(),
                'active_batches' => $context['branch']->getActiveBatches()->count(),
                'active_employees' => $context['branch']->getActiveEmployees()->count()
            ];
        }

        if ($context['batch']) {
            $summary['batch_stats'] = [
                'enrolled_students' => $context['batch']->getCurrentEnrollmentCount(),
                'max_capacity' => $context['batch']->max_students,
                'seat_availability' => $context['batch']->getSeatAvailabilityDisplay(),
                'capacity_percentage' => $context['batch']->getSeatAvailabilityPercentage()
            ];
        }

        return $summary;
    }
}