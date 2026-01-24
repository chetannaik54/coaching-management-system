<?php

namespace App\Models;

use App\Events\StudentEnrolled;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'batch_id',
        'enrolled_at',
        'completed_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'enrolled_at' => 'date',
        'completed_at' => 'date',
        'status' => 'string',
    ];

    protected static function booted()
    {
        static::created(function ($enrollment) {
            if ($enrollment->status === 'active') {
                event(new StudentEnrolled($enrollment->student, $enrollment->batch, $enrollment));
            }
        });
    }

    // Relationships
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeDropped($query)
    {
        return $query->where('status', 'dropped');
    }

    public function scopeTransferred($query)
    {
        return $query->where('status', 'transferred');
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function getDurationInDays()
    {
        $endDate = $this->completed_at ?: now();
        return $this->enrolled_at->diffInDays($endDate);
    }
}