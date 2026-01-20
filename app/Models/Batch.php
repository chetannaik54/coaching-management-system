<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Batch extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'name',
        'teacher_id',
        'subject',
        'room',
        'start_time',
        'end_time',
        'days_of_week',
        'start_date',
        'end_date',
        'max_students',
        'fee_amount',
        'status',
        'description',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'start_date' => 'date',
        'end_date' => 'date',
        'days_of_week' => 'array',
        'fee_amount' => 'decimal:2',
        'max_students' => 'integer',
        'status' => 'string',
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

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'enrollments')
                    ->withPivot(['enrolled_at', 'completed_at', 'status', 'notes'])
                    ->withTimestamps();
    }

    public function activeStudents()
    {
        return $this->belongsToMany(Student::class, 'enrollments')
                    ->wherePivot('status', 'active')
                    ->withPivot(['enrolled_at', 'completed_at', 'status', 'notes'])
                    ->withTimestamps();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function fees()
    {
        return $this->hasMany(Fee::class);
    }

    // Helper method to safely get days of week as array
    public function getDaysOfWeekArray()
    {
        if (is_array($this->days_of_week)) {
            return $this->days_of_week;
        }
        if (is_string($this->days_of_week)) {
            return json_decode($this->days_of_week, true) ?? [];
        }
        return [];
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

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByTeacher($query, $teacherId)
    {
        return $query->where('teacher_id', $teacherId);
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function getCurrentEnrollmentCount()
    {
        return $this->enrollments()->where('enrollments.status', 'active')->count();
    }

    public function hasCapacity()
    {
        return $this->getCurrentEnrollmentCount() < $this->max_students;
    }

    public function getAvailableSpots()
    {
        return $this->max_students - $this->getCurrentEnrollmentCount();
    }

    public function getDaysOfWeekString()
    {
        return is_array($this->days_of_week) ? implode(', ', $this->days_of_week) : '';
    }

    public function getTimeSlot()
    {
        return $this->start_time->format('H:i') . ' - ' . $this->end_time->format('H:i');
    }

    public function hasTimeConflictWith($startTime, $endTime, $daysOfWeek)
    {
        // Check if there's any overlap in days
        $commonDays = array_intersect($this->days_of_week, $daysOfWeek);
        
        if (empty($commonDays)) {
            return false; // No common days, no conflict
        }

        // Check time overlap
        $thisStart = $this->start_time->format('H:i');
        $thisEnd = $this->end_time->format('H:i');
        
        return !($endTime <= $thisStart || $startTime >= $thisEnd);
    }
}