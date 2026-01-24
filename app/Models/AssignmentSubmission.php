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

    // Scopes
    public function scopeGraded($query)
    {
        return $query->where('status', 'graded');
    }

    public function scopeUngraded($query)
    {
        return $query->where('status', '!=', 'graded');
    }

    public function scopeLate($query)
    {
        return $query->where('status', 'late')
                    ->orWhereHas('assignment', function ($q) {
                        $q->whereColumn('assignment_submissions.submitted_at', '>', 'assignments.due_date');
                    });
    }

    public function scopeOnTime($query)
    {
        return $query->where('status', '!=', 'late')
                    ->whereHas('assignment', function ($q) {
                        $q->whereColumn('assignment_submissions.submitted_at', '<=', 'assignments.due_date');
                    });
    }

    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeByAssignment($query, $assignmentId)
    {
        return $query->where('assignment_id', $assignmentId);
    }

    // Computed properties and accessor methods
    public function canBeGraded()
    {
        return $this->status !== 'graded';
    }

    public function getGrade()
    {
        $percentage = $this->getPercentage();
        
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B+';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C+';
        if ($percentage >= 40) return 'C';
        if ($percentage >= 30) return 'D';
        return 'F';
    }

    public function getGradeColor()
    {
        $grade = $this->getGrade();
        
        return match($grade) {
            'A+', 'A' => 'green',
            'B+', 'B' => 'blue',
            'C+', 'C' => 'yellow',
            'D' => 'orange',
            'F' => 'red',
            default => 'gray'
        };
    }

    public function getStatusColor()
    {
        return match($this->status) {
            'submitted' => 'blue',
            'graded' => 'green',
            'late' => 'red',
            'draft' => 'yellow',
            default => 'gray'
        };
    }

    public function getStatusLabel()
    {
        return match($this->status) {
            'submitted' => 'Submitted',
            'graded' => 'Graded',
            'late' => 'Late Submission',
            'draft' => 'Draft',
            default => 'Unknown'
        };
    }

    public function getDaysLate()
    {
        if (!$this->isLate()) {
            return 0;
        }

        return $this->assignment->due_date->diffInDays($this->submitted_at);
    }

    public function getFormattedContent()
    {
        return nl2br(e($this->content));
    }

    public function getFormattedFeedback()
    {
        return $this->feedback ? nl2br(e($this->feedback)) : null;
    }

    public function getAttachmentUrls()
    {
        if (!$this->attachments || !is_array($this->attachments)) {
            return [];
        }

        return array_map(function ($attachment) {
            return asset('storage/' . $attachment);
        }, $this->attachments);
    }

    public function hasAttachments()
    {
        return !empty($this->attachments) && is_array($this->attachments) && count($this->attachments) > 0;
    }

    public function getFormattedSubmissionDate()
    {
        return $this->submitted_at->format('M j, Y g:i A');
    }

    public function getFormattedGradingDate()
    {
        return $this->graded_at ? $this->graded_at->format('M j, Y g:i A') : null;
    }

    public function getGradingTurnaroundTime()
    {
        if (!$this->graded_at) {
            return null;
        }

        return $this->submitted_at->diffForHumans($this->graded_at, true);
    }

    public function gradeSubmission(User $grader, int $marks, string $feedback = null)
    {
        $this->update([
            'marks_obtained' => $marks,
            'feedback' => $feedback,
            'graded_by' => $grader->id,
            'graded_at' => now(),
            'status' => 'graded'
        ]);

        return $this;
    }

    public function updateGrade(int $marks, string $feedback = null)
    {
        $this->update([
            'marks_obtained' => $marks,
            'feedback' => $feedback,
            'graded_at' => now()
        ]);

        return $this;
    }

    public function markAsLate()
    {
        $this->update(['status' => 'late']);
        return $this;
    }

    public function getPerformanceLevel()
    {
        $percentage = $this->getPercentage();
        
        if ($percentage >= 80) return 'excellent';
        if ($percentage >= 60) return 'good';
        if ($percentage >= 40) return 'average';
        return 'needs_improvement';
    }

    public function getPerformanceColor()
    {
        return match($this->getPerformanceLevel()) {
            'excellent' => 'green',
            'good' => 'blue',
            'average' => 'yellow',
            'needs_improvement' => 'red',
            default => 'gray'
        };
    }
}