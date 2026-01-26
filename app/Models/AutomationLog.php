<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_id',
        'trigger_data',
        'executed_actions',
        'status',
        'error_message',
        'executed_at',
        'retry_count',
        'next_retry_at',
    ];

    protected $casts = [
        'trigger_data' => 'array',
        'executed_actions' => 'array',
        'executed_at' => 'datetime',
        'next_retry_at' => 'datetime',
        'retry_count' => 'integer',
    ];

    /**
     * Get the automation rule that owns this log
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'rule_id');
    }

    /**
     * Scope to get pending logs
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get failed logs
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope to get logs ready for retry
     */
    public function scopeReadyForRetry($query)
    {
        return $query->where('status', 'failed')
                    ->where('next_retry_at', '<=', now())
                    ->where('retry_count', '<', 3); // Max 3 retries
    }

    /**
     * Mark as completed
     */
    public function markCompleted(array $executedActions = []): void
    {
        $this->update([
            'status' => 'completed',
            'executed_actions' => $executedActions,
            'executed_at' => now(),
        ]);
    }

    /**
     * Mark as failed and schedule retry
     */
    public function markFailed(string $errorMessage): void
    {
        $retryCount = $this->retry_count + 1;
        $nextRetryAt = now()->addMinutes(pow(2, $retryCount)); // Exponential backoff
        
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'retry_count' => $retryCount,
            'next_retry_at' => $nextRetryAt,
        ]);
    }

    /**
     * Mark as retrying
     */
    public function markRetrying(): void
    {
        $this->update([
            'status' => 'retrying',
        ]);
    }
}