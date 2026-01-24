<?php

namespace App\Repositories;

use App\Models\AttendanceThreshold;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AttendanceThresholdRepository extends BaseRepository
{
    /**
     * Create a new repository instance.
     */
    public function __construct(AttendanceThreshold $model)
    {
        parent::__construct($model);
    }

    /**
     * Get threshold for a specific batch or global default
     */
    public function getThreshold(?int $batchId = null, ?int $userId = null): ?AttendanceThreshold
    {
        // If no userId provided, try to get a system-wide threshold
        // For now, we'll use the first admin user as the system threshold owner
        if (!$userId) {
            $adminUser = \App\Models\User::role('admin')->first() ?? \App\Models\User::role('owner')->first();
            if ($adminUser) {
                $userId = $adminUser->id;
            } else {
                return null; // No admin user found
            }
        }

        if ($batchId) {
            // First try to find batch-specific threshold
            $batchThreshold = $this->model->enabled()
                ->where('user_id', $userId)
                ->where('batch_id', $batchId)
                ->first();
            if ($batchThreshold) {
                return $batchThreshold;
            }
        }

        // Fall back to global threshold for this user
        return $this->model->enabled()
            ->where('user_id', $userId)
            ->whereNull('batch_id')
            ->first();
    }

    /**
     * Get threshold for a specific batch or global default (including disabled ones)
     */
    public function getThresholdIncludingDisabled(?int $batchId = null, ?int $userId = null): ?AttendanceThreshold
    {
        // If no userId provided, try to get a system-wide threshold
        // For now, we'll use the first admin user as the system threshold owner
        if (!$userId) {
            $adminUser = \App\Models\User::role('admin')->first() ?? \App\Models\User::role('owner')->first();
            if ($adminUser) {
                $userId = $adminUser->id;
            } else {
                return null; // No admin user found
            }
        }

        if ($batchId) {
            // First try to find batch-specific threshold
            $batchThreshold = $this->model->newQuery()
                ->where('user_id', $userId)
                ->where('batch_id', $batchId)
                ->first();
            if ($batchThreshold) {
                return $batchThreshold;
            }
        }

        // Fall back to global threshold for this user
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->whereNull('batch_id')
            ->first();
    }

    /**
     * Get effective threshold for a user and batch combination
     */
    public function getEffectiveThreshold(int $userId, ?int $batchId = null): ?AttendanceThreshold
    {
        return AttendanceThreshold::getEffectiveThreshold($userId, $batchId);
    }

    /**
     * Create or update threshold for a batch or globally
     */
    public function createOrUpdateThreshold(?int $batchId, int $threshold, int $createdBy, bool $alertEnabled = true): AttendanceThreshold
    {
        return $this->model->updateOrCreate(
            [
                'user_id' => $createdBy, // Use the creator as the user_id
                'batch_id' => $batchId,
            ],
            [
                'threshold_count' => $threshold,
                'alert_enabled' => $alertEnabled,
                'created_by' => $createdBy,
            ]
        );
    }

    /**
     * Get all thresholds for a user
     */
    public function getThresholdsForUser(int $userId): Collection
    {
        return $this->model->where('user_id', $userId)
            ->with(['batch'])
            ->get();
    }

    /**
     * Get all global thresholds
     */
    public function getGlobalThresholds(): Collection
    {
        return $this->model->whereNull('batch_id')
            ->enabled()
            ->get();
    }

    /**
     * Get all batch-specific thresholds
     */
    public function getBatchThresholds(?int $batchId = null): Collection
    {
        $query = $this->model->whereNotNull('batch_id')->enabled();

        if ($batchId) {
            $query->where('batch_id', $batchId);
        }

        return $query->with(['batch'])->get();
    }

    /**
     * Delete threshold
     */
    public function deleteThreshold(?int $batchId, ?int $userId = null): bool
    {
        if (!$userId) {
            $adminUser = \App\Models\User::role('admin')->first() ?? \App\Models\User::role('owner')->first();
            if ($adminUser) {
                $userId = $adminUser->id;
            } else {
                return false;
            }
        }

        $query = $this->model->newQuery()->where('user_id', $userId);

        if ($batchId) {
            $query->where('batch_id', $batchId);
        } else {
            $query->whereNull('batch_id');
        }

        return $query->delete() > 0;
    }

    /**
     * Enable or disable threshold alerts
     */
    public function toggleAlerts(?int $batchId, bool $enabled, ?int $userId = null): bool
    {
        if (!$userId) {
            $adminUser = \App\Models\User::role('admin')->first() ?? \App\Models\User::role('owner')->first();
            if ($adminUser) {
                $userId = $adminUser->id;
            } else {
                return false;
            }
        }

        $query = $this->model->newQuery()->where('user_id', $userId);

        if ($batchId) {
            $query->where('batch_id', $batchId);
        } else {
            $query->whereNull('batch_id');
        }

        return $query->update(['alert_enabled' => $enabled]) > 0;
    }

    /**
     * Get thresholds that need to be checked for alerts
     */
    public function getActiveThresholds(): Collection
    {
        return $this->model->enabled()
            ->with(['batch', 'user'])
            ->get();
    }

    /**
     * Get default threshold value
     */
    public function getDefaultThreshold(): int
    {
        // Try to get a system-wide global threshold
        $adminUser = \App\Models\User::role('admin')->first() ?? \App\Models\User::role('owner')->first();
        
        if ($adminUser) {
            $globalThreshold = $this->model->where('user_id', $adminUser->id)
                ->whereNull('batch_id')
                ->enabled()
                ->first();

            if ($globalThreshold) {
                return $globalThreshold->threshold_count;
            }
        }

        return 5; // Default to 5 absences
    }

    /**
     * Get thresholds by batch with user information
     */
    public function getThresholdsWithUsers(?int $batchId = null): Collection
    {
        $query = $this->model->with(['user', 'batch', 'creator']);

        if ($batchId) {
            $query->where('batch_id', $batchId);
        }

        return $query->get();
    }

    /**
     * Get threshold statistics
     */
    public function getThresholdStats(): array
    {
        $totalThresholds = $this->model->count();
        $enabledThresholds = $this->model->enabled()->count();
        $globalThresholds = $this->model->whereNull('batch_id')->count();
        $batchSpecificThresholds = $this->model->whereNotNull('batch_id')->count();

        return [
            'total_thresholds' => $totalThresholds,
            'enabled_thresholds' => $enabledThresholds,
            'disabled_thresholds' => $totalThresholds - $enabledThresholds,
            'global_thresholds' => $globalThresholds,
            'batch_specific_thresholds' => $batchSpecificThresholds,
            'enabled_percentage' => $totalThresholds > 0 ? round(($enabledThresholds / $totalThresholds) * 100, 2) : 0,
        ];
    }

    /**
     * Bulk update thresholds for multiple batches
     */
    public function bulkUpdateBatchThresholds(array $batchThresholds, int $createdBy): array
    {
        $results = [];
        
        foreach ($batchThresholds as $batchId => $thresholdCount) {
            try {
                $threshold = $this->createOrUpdateThreshold($batchId, $thresholdCount, $createdBy);
                $results[$batchId] = [
                    'success' => true,
                    'threshold' => $threshold,
                ];
            } catch (\Exception $e) {
                $results[$batchId] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Get thresholds that are about to expire or need attention
     */
    public function getThresholdsNeedingAttention(): Collection
    {
        // For now, return thresholds that are disabled but could be enabled
        // In the future, this could include thresholds that haven't been updated in a while
        return $this->model->disabled()
            ->with(['user', 'batch', 'creator'])
            ->get();
    }

    /**
     * Search thresholds by various criteria
     */
    public function searchThresholds(array $criteria): Collection
    {
        $query = $this->model->with(['user', 'batch', 'creator']);

        if (isset($criteria['user_id'])) {
            $query->where('user_id', $criteria['user_id']);
        }

        if (isset($criteria['batch_id'])) {
            $query->where('batch_id', $criteria['batch_id']);
        }

        if (isset($criteria['threshold_min'])) {
            $query->where('threshold_count', '>=', $criteria['threshold_min']);
        }

        if (isset($criteria['threshold_max'])) {
            $query->where('threshold_count', '<=', $criteria['threshold_max']);
        }

        if (isset($criteria['alert_enabled'])) {
            $query->where('alert_enabled', $criteria['alert_enabled']);
        }

        if (isset($criteria['created_after'])) {
            $query->where('created_at', '>=', $criteria['created_after']);
        }

        if (isset($criteria['created_before'])) {
            $query->where('created_at', '<=', $criteria['created_before']);
        }

        return $query->get();
    }
}