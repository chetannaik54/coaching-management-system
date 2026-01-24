<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'sender_id',
        'subject',
        'content',
        'type',
        'target_type',
        'target_ids',
        'delivery_method',
        'status',
        'scheduled_at',
        'sent_at',
        'total_recipients',
        'delivered_count',
        'failed_count',
        'delivery_errors',
        'archived_at',
    ];

    protected $casts = [
        'target_ids' => 'array',
        'delivery_errors' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    /**
     * Boot the model and add global scope for branch isolation
     */
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            if (auth()->check() && auth()->user()->branch_id) {
                $builder->where('branch_id', auth()->user()->branch_id);
            }
        });
    }

    /**
     * Get the branch that owns the message
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the user who sent the message
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Get the message recipients
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    /**
     * Get pending recipients
     */
    public function pendingRecipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class)->where('delivery_status', 'pending');
    }

    /**
     * Get delivered recipients
     */
    public function deliveredRecipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class)->where('delivery_status', 'delivered');
    }

    /**
     * Get failed recipients
     */
    public function failedRecipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class)->where('delivery_status', 'failed');
    }

    /**
     * Scope for draft messages
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope for sent messages
     */
    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', 'sent');
    }

    /**
     * Scope for scheduled messages
     */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope for archived messages
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Scope for active (non-archived) messages
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Scope for messages by type
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Check if message is draft
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if message is sent
     */
    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    /**
     * Check if message is scheduled
     */
    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    /**
     * Check if message failed
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Check if message is archived
     */
    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Archive the message
     */
    public function archive(): void
    {
        $this->update(['archived_at' => now()]);
    }

    /**
     * Unarchive the message
     */
    public function unarchive(): void
    {
        $this->update(['archived_at' => null]);
    }

    /**
     * Get delivery success rate
     */
    public function getDeliverySuccessRateAttribute(): float
    {
        if ($this->total_recipients === 0) {
            return 0;
        }
        
        return round(($this->delivered_count / $this->total_recipients) * 100, 2);
    }

    /**
     * Get delivery failure rate
     */
    public function getDeliveryFailureRateAttribute(): float
    {
        if ($this->total_recipients === 0) {
            return 0;
        }
        
        return round(($this->failed_count / $this->total_recipients) * 100, 2);
    }

    /**
     * Mark message as sent
     */
    public function markAsSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Mark message as failed
     */
    public function markAsFailed(array $errors = []): void
    {
        $this->update([
            'status' => 'failed',
            'delivery_errors' => $errors,
        ]);
    }

    /**
     * Update delivery counts
     */
    public function updateDeliveryCounts(): void
    {
        $this->update([
            'delivered_count' => $this->deliveredRecipients()->count(),
            'failed_count' => $this->failedRecipients()->count(),
        ]);
    }

    /**
     * Get target description for display
     */
    public function getTargetDescriptionAttribute(): string
    {
        switch ($this->target_type) {
            case 'all':
                return 'All users';
            case 'batch':
                if (empty($this->target_ids)) {
                    return 'No batches selected';
                }
                $batches = Batch::whereIn('id', $this->target_ids)->pluck('name');
                return 'Batches: ' . $batches->join(', ');
            case 'student':
                if (empty($this->target_ids)) {
                    return 'No students selected';
                }
                $students = Student::whereIn('id', $this->target_ids)->pluck('name');
                return 'Students: ' . $students->join(', ');
            case 'role':
                if (empty($this->target_ids)) {
                    return 'No roles selected';
                }
                return 'Roles: ' . collect($this->target_ids)->join(', ');
            default:
                return 'Unknown target';
        }
    }
}
