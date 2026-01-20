<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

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
                    ->select('batches.*')
                    ->withPivot(['enrolled_at', 'completed_at', 'status', 'notes'])
                    ->withTimestamps();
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
    }
}