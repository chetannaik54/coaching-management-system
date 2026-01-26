<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'phone',
        'address',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'date_of_birth',
        'gender',
        'status',
        'notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'status' => 'string',
        'gender' => 'string',
    ];

    // Global scope for branch isolation
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = auth()->user();
            if ($user && !$user->hasRole('owner')) {
                $builder->where('branch_id', $user->branch_id);
            }
        });
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function batches()
    {
        return $this->belongsToMany(Batch::class, 'enrollments')
                    ->select('batches.id', 'batches.name', 'batches.teacher_id', 'batches.start_time', 'batches.end_time', 'batches.room')
                    ->withPivot(['enrolled_at', 'completed_at', 'status', 'notes'])
                    ->withTimestamps()
                    ->with('teacher:id,name');
    }

    public function batch()
    {
        return $this->batches()->first();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function feeRecords()
    {
        return $this->hasMany(FeeRecord::class);
    }

    public function leadRecord()
    {
        return $this->hasOne(Lead::class, 'converted_to_student_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function leaderboards()
    {
        return $this->hasMany(Leaderboard::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function referrals()
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    public function referredBy()
    {
        return $this->hasMany(Referral::class, 'referred_student_id');
    }

    public function riskScore()
    {
        return $this->hasOne(StudentRiskScore::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    // Helper methods
    public function getFullNameAttribute()
    {
        return $this->name;
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    public function getAttendancePercentage($batchId = null, $startDate = null, $endDate = null)
    {
        // Use cache for frequently accessed attendance percentages
        $cacheKey = "student_{$this->id}_attendance_" . md5(serialize([$batchId, $startDate, $endDate]));
        
        return Cache::remember($cacheKey, 600, function () use ($batchId, $startDate, $endDate) {
            $query = $this->attendances();
            
            if ($batchId) {
                $query->where('batch_id', $batchId);
            }
            
            if ($startDate) {
                $query->where('date', '>=', $startDate);
            }
            
            if ($endDate) {
                $query->where('date', '<=', $endDate);
            }
            
            $totalSessions = $query->count();
            $presentSessions = $query->where('status', 'present')->count();
            
            return $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : 0;
        });
    }

    // New relationships for dashboard enhancements
    public function doubts()
    {
        return $this->hasMany(Doubt::class);
    }

    public function assignmentSubmissions()
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function calendarEvents()
    {
        return $this->hasMany(CalendarEvent::class, 'user_id', 'email')
            ->whereHas('user', function ($query) {
                $query->where('email', $this->email);
            });
    }

    // Computed properties and accessor methods
    public function getAbsenceCount($batchId = null, $startDate = null, $endDate = null)
    {
        $query = $this->attendances()->where('status', 'absent');
        
        if ($batchId) {
            $query->where('batch_id', $batchId);
        }
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        return $query->count();
    }

    public function getOpenDoubtsCount()
    {
        return $this->doubts()->where('status', 'pending')->count();
    }

    public function getResolvedDoubtsCount()
    {
        return $this->doubts()->where('status', 'answered')->count();
    }

    public function getPendingAssignmentsCount()
    {
        $batchIds = $this->batches()->pluck('batches.id');
        
        return Assignment::whereIn('batch_id', $batchIds)
            ->where('status', 'active')
            ->whereDoesntHave('submissions', function ($query) {
                $query->where('student_id', $this->id);
            })
            ->count();
    }

    public function getSubmittedAssignmentsCount()
    {
        return $this->assignmentSubmissions()->count();
    }

    public function getUpcomingSchedule($days = 7)
    {
        $batchIds = $this->batches()->pluck('batches.id');
        
        return CalendarEvent::whereIn('batch_id', $batchIds)
            ->upcoming($days)
            ->with(['batch.teacher'])
            ->get();
    }

    public function getTodaySchedule()
    {
        $batchIds = $this->batches()->pluck('batches.id');
        
        return CalendarEvent::whereIn('batch_id', $batchIds)
            ->today()
            ->with(['batch.teacher'])
            ->get();
    }

    public function hasAttendanceAlert($batchId = null)
    {
        $user = $this->user;
        if (!$user) {
            return false;
        }

        return $user->hasExceededAttendanceThreshold($batchId);
    }

    public function getAttendanceAlerts()
    {
        $user = $this->user;
        if (!$user) {
            return collect();
        }

        return $user->getAttendanceAlerts();
    }

    public function getProfileCompletionPercentage()
    {
        $user = $this->user;
        if (!$user) {
            return 0;
        }

        $profile = $user->profile;
        if (!$profile) {
            return 0;
        }

        $requiredFields = $profile->getRequiredFieldsForRole('student');
        $completedFields = 0;

        foreach ($requiredFields as $field) {
            if (!empty($profile->$field)) {
                $completedFields++;
            }
        }

        return $requiredFields ? round(($completedFields / count($requiredFields)) * 100, 2) : 0;
    }

    public function getRecentActivity($limit = 10)
    {
        $activities = collect();

        // Recent attendance
        $recentAttendance = $this->attendances()
            ->with('batch')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($attendance) {
                return [
                    'type' => 'attendance',
                    'description' => "Marked {$attendance->status} for {$attendance->batch->name}",
                    'date' => $attendance->date,
                    'created_at' => $attendance->created_at
                ];
            });

        // Recent assignment submissions
        $recentSubmissions = $this->assignmentSubmissions()
            ->with('assignment.batch')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($submission) {
                return [
                    'type' => 'assignment',
                    'description' => "Submitted assignment: {$submission->assignment->title}",
                    'date' => $submission->submitted_at,
                    'created_at' => $submission->created_at
                ];
            });

        // Recent doubts
        $recentDoubts = $this->doubts()
            ->with('batch')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($doubt) {
                return [
                    'type' => 'doubt',
                    'description' => "Asked doubt: {$doubt->subject}",
                    'date' => $doubt->created_at,
                    'created_at' => $doubt->created_at
                ];
            });

        return $activities
            ->merge($recentAttendance)
            ->merge($recentSubmissions)
            ->merge($recentDoubts)
            ->sortByDesc('created_at')
            ->take($limit);
    }
}