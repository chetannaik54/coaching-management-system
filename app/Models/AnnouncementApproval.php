<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class AnnouncementApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'announcement_id',
        'status',
        'submitted_by',
        'reviewed_by',
        'review_date',
        'review_notes',
        'submission_notes',
    ];

    protected $casts = [
        'review_date' => 'datetime',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    // Global scope for branch isolation
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = auth()->user();
            if ($user && !$user->hasRole('owner')) {
                $builder->whereHas('announcement', function ($query) use ($user) {
                    $query->whereHas('user', function ($userQuery) use ($user) {
                        $userQuery->where('branch_id', $user->branch_id);
                    });
                });
            }
        });
    }

    // Relationships
    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeBySubmitter($query, $userId)
    {
        return $query->where('submitted_by', $userId);
    }

    public function scopeByReviewer($query, $userId)
    {
        return $query->where('reviewed_by', $userId);
    }

    public function scopeRequiringReview($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeRecentlyReviewed($query, $days = 7)
    {
        return $query->where('review_date', '>=', Carbon::now()->subDays($days))
                    ->whereIn('status', [self::STATUS_APPROVED, self::STATUS_REJECTED]);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    // Helper methods
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved()
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected()
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function canBeApproved()
    {
        return $this->isPending();
    }

    public function canBeRejected()
    {
        return $this->isPending();
    }

    public function canBeResubmitted()
    {
        return $this->isRejected();
    }

    public function getStatusColor()
    {
        return match($this->status) {
            self::STATUS_PENDING => 'yellow',
            self::STATUS_APPROVED => 'green',
            self::STATUS_REJECTED => 'red',
            default => 'gray'
        };
    }

    public function getStatusLabel()
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pending Review',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            default => 'Unknown'
        };
    }

    public function getFormattedReviewDate()
    {
        return $this->review_date ? $this->review_date->format('M j, Y g:i A') : null;
    }

    public function getFormattedSubmissionDate()
    {
        return $this->created_at->format('M j, Y g:i A');
    }

    public function getDaysWaitingForReview()
    {
        if (!$this->isPending()) {
            return 0;
        }

        return $this->created_at->diffInDays(Carbon::now());
    }

    public function getReviewTurnaroundTime()
    {
        if (!$this->review_date) {
            return null;
        }

        return $this->created_at->diffInHours($this->review_date);
    }

    /**
     * Submit announcement for approval
     */
    public static function submitForApproval(Announcement $announcement, User $submitter, string $notes = null)
    {
        return static::create([
            'announcement_id' => $announcement->id,
            'status' => self::STATUS_PENDING,
            'submitted_by' => $submitter->id,
            'submission_notes' => $notes
        ]);
    }

    /**
     * Approve the announcement
     */
    public function approve(User $reviewer, string $notes = null)
    {
        $this->update([
            'status' => self::STATUS_APPROVED,
            'reviewed_by' => $reviewer->id,
            'review_date' => Carbon::now(),
            'review_notes' => $notes
        ]);

        // Update the announcement status to published
        $this->announcement->update([
            'status' => 'published',
            'published_at' => Carbon::now()
        ]);

        return $this;
    }

    /**
     * Reject the announcement
     */
    public function reject(User $reviewer, string $reason, string $notes = null)
    {
        $this->update([
            'status' => self::STATUS_REJECTED,
            'reviewed_by' => $reviewer->id,
            'review_date' => Carbon::now(),
            'review_notes' => $reason . ($notes ? "\n\nAdditional Notes: " . $notes : '')
        ]);

        // Update the announcement status to rejected
        $this->announcement->update([
            'status' => 'rejected'
        ]);

        return $this;
    }

    /**
     * Resubmit a rejected announcement
     */
    public function resubmit(User $submitter, string $notes = null)
    {
        if (!$this->canBeResubmitted()) {
            throw new \Exception('This announcement cannot be resubmitted.');
        }

        $this->update([
            'status' => self::STATUS_PENDING,
            'submitted_by' => $submitter->id,
            'submission_notes' => $notes,
            'reviewed_by' => null,
            'review_date' => null,
            'review_notes' => null
        ]);

        // Update the announcement status back to draft
        $this->announcement->update([
            'status' => 'draft'
        ]);

        return $this;
    }

    /**
     * Get approval statistics
     */
    public static function getApprovalStats($startDate = null, $endDate = null)
    {
        $query = static::query();

        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }

        $records = $query->get();

        return [
            'total' => $records->count(),
            'pending' => $records->where('status', self::STATUS_PENDING)->count(),
            'approved' => $records->where('status', self::STATUS_APPROVED)->count(),
            'rejected' => $records->where('status', self::STATUS_REJECTED)->count(),
            'approval_rate' => $records->count() > 0 
                ? round(($records->where('status', self::STATUS_APPROVED)->count() / $records->count()) * 100, 2)
                : 0,
            'average_review_time' => $records->where('review_date', '!=', null)
                ->avg(function ($record) {
                    return $record->created_at->diffInHours($record->review_date);
                })
        ];
    }

    /**
     * Get pending approvals count for dashboard
     */
    public static function getPendingCount()
    {
        return static::pending()->count();
    }

    /**
     * Get announcements requiring urgent review (pending for more than X days)
     */
    public static function getUrgentReviews($days = 3)
    {
        return static::pending()
            ->where('created_at', '<=', Carbon::now()->subDays($days))
            ->with(['announcement', 'submitter'])
            ->get();
    }

    /**
     * Get approval workflow history for an announcement
     */
    public static function getWorkflowHistory(Announcement $announcement)
    {
        return static::where('announcement_id', $announcement->id)
            ->with(['submitter', 'reviewer'])
            ->orderBy('created_at', 'desc')
            ->get();
    }
}