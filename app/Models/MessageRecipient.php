<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class MessageRecipient extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'user_id',
        'recipient_type',
        'contact_method',
        'contact_address',
        'delivery_status',
        'sent_at',
        'delivered_at',
        'read_at',
        'error_message',
        'retry_count',
        'processed_at',
        'failed_at',
        'delivery_error',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'processed_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    /**
     * Get the message that owns the recipient
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Get the user that owns the recipient
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for pending recipients
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('delivery_status', 'pending');
    }

    /**
     * Scope for sent recipients
     */
    public function scopeSent(Builder $query): Builder
    {
        return $query->where('delivery_status', 'sent');
    }

    /**
     * Scope for delivered recipients
     */
    public function scopeDelivered(Builder $query): Builder
    {
        return $query->where('delivery_status', 'delivered');
    }

    /**
     * Scope for failed recipients
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('delivery_status', 'failed');
    }

    /**
     * Scope for read recipients
     */
    public function scopeRead(Builder $query): Builder
    {
        return $query->where('delivery_status', 'read');
    }

    /**
     * Check if recipient is pending
     */
    public function isPending(): bool
    {
        return $this->delivery_status === 'pending';
    }

    /**
     * Check if recipient is sent
     */
    public function isSent(): bool
    {
        return $this->delivery_status === 'sent';
    }

    /**
     * Check if recipient is delivered
     */
    public function isDelivered(): bool
    {
        return $this->delivery_status === 'delivered';
    }

    /**
     * Check if recipient failed
     */
    public function isFailed(): bool
    {
        return $this->delivery_status === 'failed';
    }

    /**
     * Check if recipient read the message
     */
    public function isRead(): bool
    {
        return $this->delivery_status === 'read';
    }

    /**
     * Mark as sent
     */
    public function markAsSent(): void
    {
        $this->update([
            'delivery_status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Mark as delivered
     */
    public function markAsDelivered(): void
    {
        $this->update([
            'delivery_status' => 'delivered',
            'delivered_at' => now(),
        ]);
    }

    /**
     * Mark as read
     */
    public function markAsRead(): void
    {
        $this->update([
            'delivery_status' => 'read',
            'read_at' => now(),
        ]);
    }

    /**
     * Mark as failed
     */
    public function markAsFailed(string $errorMessage = null): void
    {
        $this->update([
            'delivery_status' => 'failed',
            'error_message' => $errorMessage,
            'retry_count' => $this->retry_count + 1,
        ]);
    }

    /**
     * Can retry delivery
     */
    public function canRetry(): bool
    {
        return $this->isFailed() && $this->retry_count < 3;
    }
}
