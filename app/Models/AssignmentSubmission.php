<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssignmentSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'student_id',
        'content',
        'attachments',
        'submitted_at',
        'marks_obtained',
        'feedback',
        'graded_by',
        'graded_at',
        'status',
    ];

    protected $casts = [
        'attachments' => 'array',
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'marks_obtained' => 'integer',
    ];

    // Relationships
    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function gradedBy()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    // Helper methods
    public function isGraded()
    {
        return $this->status === 'graded';
    }

    public function isLate()
    {
        return $this->status === 'late' || 
               $this->submitted_at->isAfter($this->assignment->due_date);
    }

    public function getPercentage()
    {
        if (!$this->marks_obtained || !$this->assignment->max_marks) {
            return 0;
        }
        
        return round(($this->marks_obtained / $this->assignment->max_marks) * 100, 2);
    }
}