<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AttendanceThreshold extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'batch_id',
        'threshold_count',
        'alert_enabled',
        'created_by',
    ];

    protected $casts = [
        'threshold_count' => 'integer',
        'alert_enabled' => 'boolean',
    ];

    // Global scope for branch isolation
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = auth()->user();
            if ($user && !$user->hasRole('owner')) {
                $builder->whereHas('user', function ($query) use ($user) {
                    $query->where('branch_id', $user->branch_id);
                });
            }
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeEnabled($query)
    {
        return $query->where('alert_enabled', true);
    }

    public function scopeDisabled($query)
    {
        return $query->where('alert_enabled', false);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    public function scopeGlobal($query)
    {
        return $query->whereNull('batch_id');
    }

    public function scopeBatchSpecific($query)
    {
        return $query->whereNotNull('batch_id');
    }

    // Helper methods
    public function isEnabled()
    {
        return $this->alert_enabled;
    }

    public function isGlobal()
    {
        return is_null($this->batch_id);
    }

    public function isBatchSpecific()
    {
        return !is_null($this->batch_id);
    }

    /**
     * Check if a student's absence count exceeds this threshold
     */
    public function isExceededBy($absenceCount)
    {
        return $absenceCount > $this->threshold_count;
    }

    /**
     * Get the effective threshold for a user and batch combination
     */
    public static function getEffectiveThreshold($userId, $batchId = null)
    {
        // First try to find batch-specific threshold
        if ($batchId) {
            $batchThreshold = static::where('user_id', $userId)
                ->where('batch_id', $batchId)
                ->where('alert_enabled', true)
                ->first();
            
            if ($batchThreshold) {
                return $batchThreshold;
            }
        }

        // Fall back to global threshold for the user
        return static::where('user_id', $userId)
            ->whereNull('batch_id')
            ->where('alert_enabled', true)
            ->first();
    }
}