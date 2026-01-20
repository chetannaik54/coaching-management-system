<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Test extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'teacher_id',
        'title',
        'description',
        'start_time',
        'end_time',
        'duration_minutes',
        'total_marks',
        'questions', // Legacy field - keeping for backward compatibility
        'type',
        'status',
        'instructions',
        'passing_marks',
        'max_attempts',
        'show_results_immediately',
        'randomize_questions',
        'settings',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'questions' => 'array', // Legacy field
        'settings' => 'array',
        'duration_minutes' => 'integer',
        'total_marks' => 'integer',
        'passing_marks' => 'integer',
        'max_attempts' => 'integer',
        'show_results_immediately' => 'boolean',
        'randomize_questions' => 'boolean',
    ];

    // Relationships
    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function attempts()
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function testQuestions()
    {
        return $this->hasMany(TestQuestion::class)->orderBy('order_index');
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'published' && 
               now()->between($this->start_time, $this->end_time);
    }

    public function isUpcoming()
    {
        return $this->status === 'published' && $this->start_time->isFuture();
    }

    public function isExpired()
    {
        return $this->end_time->isPast();
    }

    public function canStudentAttempt($studentId)
    {
        if (!$this->isActive()) {
            return false;
        }

        $attemptCount = $this->attempts()->where('student_id', $studentId)->count();
        return $attemptCount < $this->max_attempts;
    }

    public function getAttemptForStudent($studentId)
    {
        return $this->attempts()->where('student_id', $studentId)->first();
    }

    public function getStudentAttempts($studentId)
    {
        return $this->attempts()->where('student_id', $studentId)->get();
    }

    public function calculateTotalMarks()
    {
        return $this->testQuestions()->sum('marks');
    }

    public function getPassingPercentage()
    {
        if (!$this->passing_marks || !$this->total_marks) {
            return 0;
        }
        return round(($this->passing_marks / $this->total_marks) * 100, 2);
    }

    public function getStatistics()
    {
        $attempts = $this->attempts()->where('status', 'submitted')->get();
        
        if ($attempts->isEmpty()) {
            return [
                'total_attempts' => 0,
                'average_score' => 0,
                'highest_score' => 0,
                'lowest_score' => 0,
                'pass_rate' => 0,
            ];
        }

        $scores = $attempts->pluck('marks_obtained');
        
        return [
            'total_attempts' => $attempts->count(),
            'average_score' => round($scores->average(), 2),
            'highest_score' => $scores->max(),
            'lowest_score' => $scores->min(),
            'pass_rate' => round(($attempts->where('marks_obtained', '>=', $this->passing_marks)->count() / $attempts->count()) * 100, 2),
        ];
    }
}