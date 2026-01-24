<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'created_by',
        'title',
        'content',
        'type',
        'target_batches',
        'expires_at',
        'status',
    ];

    protected $casts = [
        'target_batches' => 'array',
        'expires_at' => 'datetime',
    ];

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // New relationships for dashboard enhancements
    public function approvalRecord()
    {
        return $this->hasOne(AnnouncementApproval::class);
    }

    public function approvalHistory()
    {
        return $this->hasMany(AnnouncementApproval::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopePendingApproval($query)
    {
        return $query->whereHas('approvalRecord', function ($q) {
            $q->where('status', AnnouncementApproval::STATUS_PENDING);
        });
    }

    public function scopeApproved($query)
    {
        return $query->whereHas('approvalRecord', function ($q) {
            $q->where('status', AnnouncementApproval::STATUS_APPROVED);
        });
    }

    public function scopeRejected($query)
    {
        return $query->whereHas('approvalRecord', function ($q) {
            $q->where('status', AnnouncementApproval::STATUS_REJECTED);
        });
    }

    public function scopeForBatch($query, $batchId)
    {
        return $query->where(function ($q) use ($batchId) {
            $q->whereNull('target_batches')
              ->orWhereJsonContains('target_batches', $batchId);
        });
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active' && 
               (!$this->expires_at || $this->expires_at->isFuture());
    }

    public function isForBatch($batchId)
    {
        return !$this->target_batches || in_array($batchId, $this->target_batches);
    }

    // Computed properties and accessor methods
    public function isPendingApproval()
    {
        return $this->approvalRecord && $this->approvalRecord->isPending();
    }

    public function isApproved()
    {
        return $this->approvalRecord && $this->approvalRecord->isApproved();
    }

    public function isRejected()
    {
        return $this->approvalRecord && $this->approvalRecord->isRejected();
    }

    public function canBeEdited()
    {
        return in_array($this->status, ['draft', 'rejected']);
    }

    public function canBeSubmittedForApproval()
    {
        return $this->status === 'draft' || ($this->status === 'rejected' && $this->approvalRecord);
    }

    public function getApprovalStatus()
    {
        if (!$this->approvalRecord) {
            return 'not_submitted';
        }

        return $this->approvalRecord->status;
    }

    public function getApprovalStatusLabel()
    {
        return match($this->getApprovalStatus()) {
            'not_submitted' => 'Not Submitted',
            AnnouncementApproval::STATUS_PENDING => 'Pending Approval',
            AnnouncementApproval::STATUS_APPROVED => 'Approved',
            AnnouncementApproval::STATUS_REJECTED => 'Rejected',
            default => 'Unknown'
        };
    }

    public function getTargetBatchNames()
    {
        if (!$this->target_batches) {
            return 'All Batches';
        }

        $batches = Batch::whereIn('id', $this->target_batches)->pluck('name');
        return $batches->implode(', ');
    }

    public function getFormattedContent()
    {
        return nl2br(e($this->content));
    }

    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getDaysUntilExpiry()
    {
        if (!$this->expires_at) {
            return null;
        }

        return now()->diffInDays($this->expires_at, false);
    }

    public function submitForApproval(User $submitter, string $notes = null)
    {
        if (!$this->canBeSubmittedForApproval()) {
            throw new \Exception('This announcement cannot be submitted for approval.');
        }

        // Create or update approval record
        if ($this->approvalRecord && $this->approvalRecord->canBeResubmitted()) {
            $this->approvalRecord->resubmit($submitter, $notes);
        } else {
            AnnouncementApproval::submitForApproval($this, $submitter, $notes);
        }

        $this->update(['status' => 'pending']);

        return $this;
    }

    public function publish()
    {
        $this->update([
            'status' => 'published',
            'published_at' => now()
        ]);

        return $this;
    }

    public function reject(string $reason = null)
    {
        $this->update(['status' => 'rejected']);

        return $this;
    }
}