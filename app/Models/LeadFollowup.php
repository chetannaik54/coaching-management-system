<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LeadFollowup extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'lead_id',
        'assigned_to',
        'scheduled_date',
        'followup_type',
        'notes',
        'outcome',
        'outcome_notes',
        'next_action',
        'next_followup_date',
        'status',
        'completed_at'
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'next_followup_date' => 'datetime',
        'completed_at' => 'datetime'
    ];

    /**
     * Get the lead that this followup belongs to.
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the user assigned to this followup.
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Scope to filter followups by lead.
     */
    public function scopeByLead($query, $leadId)
    {
        return $query->where('lead_id', $leadId);
    }

    /**
     * Scope to filter followups by assigned user.
     */
    public function scopeByAssignedUser($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    /**
     * Scope to filter scheduled followups.
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope to filter completed followups.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope to filter overdue followups.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'scheduled')
                    ->where('scheduled_date', '<', now());
    }

    /**
     * Scope to filter followups due today.
     */
    public function scopeDueToday($query)
    {
        return $query->where('status', 'scheduled')
                    ->whereDate('scheduled_date', today());
    }

    /**
     * Scope to filter followups by date range.
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('scheduled_date', [$startDate, $endDate]);
    }

    /**
     * Mark the followup as completed.
     */
    public function markAsCompleted($outcome, $outcomeNotes = null, $nextAction = null, $nextFollowupDate = null)
    {
        $this->update([
            'status' => 'completed',
            'outcome' => $outcome,
            'outcome_notes' => $outcomeNotes,
            'next_action' => $nextAction,
            'next_followup_date' => $nextFollowupDate,
            'completed_at' => now()
        ]);
    }

    /**
     * Check if the followup is overdue.
     */
    public function isOverdue()
    {
        return $this->status === 'scheduled' && $this->scheduled_date < now();
    }

    /**
     * Check if the followup is due today.
     */
    public function isDueToday()
    {
        return $this->status === 'scheduled' && $this->scheduled_date->isToday();
    }

    /**
     * Get the followup type in a human-readable format.
     */
    public function getFollowupTypeDisplayAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->followup_type));
    }
}
