<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class AttendanceApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'date',
        'status',
        'approved_by',
        'approval_date',
        'rejection_reason',
        'marked_at',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'approval_date' => 'datetime',
        'marked_at' => 'datetime',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_ABSENT = 'absent';

    // Global scope for branch isolation
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = auth()->user();
            if ($user && !$user->hasRole('owner')) {
                $builder->whereHas('teacher', function ($query) use ($user) {
                    $query->where('branch_id', $user->branch_id);
                });
            }
        });
    }

    // Relationships
    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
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

    public function scopeAbsent($query)
    {
        return $query->where('status', self::STATUS_ABSENT);
    }

    public function scopeByTeacher($query, $teacherId)
    {
        return $query->where('teacher_id', $teacherId);
    }

    public function scopeByDate($query, $date)
    {
        return $query->where('date', $date);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function scopeToday($query)
    {
        return $query->where('date', Carbon::today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('date', [
            Carbon::now()->startOfWeek(),
            Carbon::now()->endOfWeek()
        ]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereBetween('date', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        ]);
    }

    public function scopeRequiringAction($query)
    {
        return $query->where('status', self::STATUS_PENDING);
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

    public function isAbsent()
    {
        return $this->status === self::STATUS_ABSENT;
    }

    public function canBeApproved()
    {
        return $this->isPending();
    }

    public function canBeRejected()
    {
        return $this->isPending();
    }

    public function getStatusColor()
    {
        return match($this->status) {
            self::STATUS_PENDING => 'yellow',
            self::STATUS_APPROVED => 'green',
            self::STATUS_REJECTED => 'red',
            self::STATUS_ABSENT => 'gray',
            default => 'gray'
        };
    }

    public function getStatusLabel()
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pending Approval',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_ABSENT => 'Absent',
            default => 'Unknown'
        };
    }

    public function getFormattedMarkedTime()
    {
        return $this->marked_at ? $this->marked_at->format('g:i A') : null;
    }

    public function getFormattedApprovalTime()
    {
        return $this->approval_date ? $this->approval_date->format('M j, Y g:i A') : null;
    }

    /**
     * Mark teacher as present for a specific date
     */
    public static function markPresent(User $teacher, Carbon $date = null)
    {
        $date = $date ?: Carbon::today();
        
        return static::updateOrCreate(
            [
                'teacher_id' => $teacher->id,
                'date' => $date
            ],
            [
                'status' => self::STATUS_PENDING,
                'marked_at' => Carbon::now(),
                'notes' => 'Self-marked as present'
            ]
        );
    }

    /**
     * Approve attendance record
     */
    public function approve(User $approver, string $notes = null)
    {
        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $approver->id,
            'approval_date' => Carbon::now(),
            'notes' => $notes ?: $this->notes,
            'rejection_reason' => null
        ]);

        return $this;
    }

    /**
     * Reject attendance record
     */
    public function reject(User $approver, string $reason, string $notes = null)
    {
        $this->update([
            'status' => self::STATUS_REJECTED,
            'approved_by' => $approver->id,
            'approval_date' => Carbon::now(),
            'rejection_reason' => $reason,
            'notes' => $notes ?: $this->notes
        ]);

        return $this;
    }

    /**
     * Mark as absent (automatic or manual)
     */
    public function markAbsent(User $approver = null, string $reason = 'No attendance marked')
    {
        $this->update([
            'status' => self::STATUS_ABSENT,
            'approved_by' => $approver?->id,
            'approval_date' => Carbon::now(),
            'rejection_reason' => $reason,
            'notes' => 'Automatically marked as absent'
        ]);

        return $this;
    }

    /**
     * Get attendance statistics for a teacher
     */
    public static function getTeacherStats(User $teacher, Carbon $startDate = null, Carbon $endDate = null)
    {
        $query = static::where('teacher_id', $teacher->id);

        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }

        $records = $query->get();

        return [
            'total' => $records->count(),
            'approved' => $records->where('status', self::STATUS_APPROVED)->count(),
            'pending' => $records->where('status', self::STATUS_PENDING)->count(),
            'rejected' => $records->where('status', self::STATUS_REJECTED)->count(),
            'absent' => $records->where('status', self::STATUS_ABSENT)->count(),
            'attendance_rate' => $records->count() > 0 
                ? round(($records->where('status', self::STATUS_APPROVED)->count() / $records->count()) * 100, 2)
                : 0
        ];
    }

    /**
     * Process end-of-day automatic absence marking
     */
    public static function processEndOfDayAbsences(Carbon $date = null)
    {
        $date = $date ?: Carbon::yesterday();
        
        // Get all teachers who should have marked attendance but didn't
        $teachers = User::role('teacher')->get();
        $processedCount = 0;

        foreach ($teachers as $teacher) {
            $existingRecord = static::where('teacher_id', $teacher->id)
                ->where('date', $date)
                ->first();

            if (!$existingRecord) {
                static::create([
                    'teacher_id' => $teacher->id,
                    'date' => $date,
                    'status' => self::STATUS_ABSENT,
                    'approval_date' => Carbon::now(),
                    'rejection_reason' => 'No attendance marked by end of day',
                    'notes' => 'Automatically marked as absent'
                ]);
                $processedCount++;
            }
        }

        return $processedCount;
    }
}