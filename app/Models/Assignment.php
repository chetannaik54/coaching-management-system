<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'teacher_id',
        'title',
        'description',
        'attachments',
        'due_date',
        'max_marks',
        'status',
    ];

    protected $casts = [
        'attachments' => 'array',
        'due_date' => 'datetime',
        'max_marks' => 'integer',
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

    public function submissions()
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    // New relationships for dashboard enhancements
    public function students()
    {
        return $this->hasManyThrough(Student::class, Enrollment::class, 'batch_id', 'id', 'batch_id', 'student_id')
            ->wherePivot('status', 'active');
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

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now());
    }

    public function scopeUpcoming($query, $days = 7)
    {
        return $query->where('due_date', '>=', now())
                    ->where('due_date', '<=', now()->addDays($days));
    }

    public function scopeByTeacher($query, $teacherId)
    {
        return $query->where('teacher_id', $teacherId);
    }

    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    // Helper methods
    public function isOverdue()
    {
        return $this->due_date->isPast();
    }

    public function getSubmissionForStudent($studentId)
    {
        return $this->submissions()->where('student_id', $studentId)->first();
    }

    // Computed properties and accessor methods
    public function getSubmissionCount()
    {
        return $this->submissions()->count();
    }

    public function getGradedSubmissionCount()
    {
        return $this->submissions()->whereNotNull('marks')->count();
    }

    public function getPendingGradingCount()
    {
        return $this->submissions()->whereNull('marks')->count();
    }

    public function getExpectedSubmissionCount()
    {
        return $this->batch->getCurrentEnrollmentCount();
    }

    public function getSubmissionRate()
    {
        $expected = $this->getExpectedSubmissionCount();
        return $expected > 0 ? round(($this->getSubmissionCount() / $expected) * 100, 2) : 0;
    }

    public function getGradingProgress()
    {
        $total = $this->getSubmissionCount();
        return $total > 0 ? round(($this->getGradedSubmissionCount() / $total) * 100, 2) : 0;
    }

    public function getAverageMarks()
    {
        return $this->submissions()
            ->whereNotNull('marks')
            ->avg('marks');
    }

    public function getHighestMarks()
    {
        return $this->submissions()
            ->whereNotNull('marks')
            ->max('marks');
    }

    public function getLowestMarks()
    {
        return $this->submissions()
            ->whereNotNull('marks')
            ->min('marks');
    }

    public function getDaysUntilDue()
    {
        return now()->diffInDays($this->due_date, false);
    }

    public function getFormattedDueDate()
    {
        return $this->due_date->format('M j, Y g:i A');
    }

    public function getStatusColor()
    {
        return match($this->status) {
            'active' => 'green',
            'completed' => 'blue',
            'draft' => 'yellow',
            'cancelled' => 'red',
            default => 'gray'
        };
    }

    public function getStatusLabel()
    {
        return match($this->status) {
            'active' => 'Active',
            'completed' => 'Completed',
            'draft' => 'Draft',
            'cancelled' => 'Cancelled',
            default => 'Unknown'
        };
    }

    public function canBeGraded()
    {
        return $this->status === 'active' && $this->getSubmissionCount() > 0;
    }

    public function canBeCompleted()
    {
        return $this->status === 'active' && $this->getPendingGradingCount() === 0;
    }

    public function getSubmissionsForGrading()
    {
        return $this->submissions()
            ->with(['student'])
            ->orderBy('submitted_at')
            ->get();
    }

    public function getUnsubmittedStudents()
    {
        $submittedStudentIds = $this->submissions()->pluck('student_id');
        
        return $this->batch->activeStudents()
            ->whereNotIn('students.id', $submittedStudentIds)
            ->get();
    }

    public function getTopPerformers($limit = 5)
    {
        return $this->submissions()
            ->with('student')
            ->whereNotNull('marks')
            ->orderByDesc('marks')
            ->limit($limit)
            ->get();
    }

    public function getSubmissionStats()
    {
        return [
            'total_submissions' => $this->getSubmissionCount(),
            'expected_submissions' => $this->getExpectedSubmissionCount(),
            'submission_rate' => $this->getSubmissionRate(),
            'graded_submissions' => $this->getGradedSubmissionCount(),
            'pending_grading' => $this->getPendingGradingCount(),
            'grading_progress' => $this->getGradingProgress(),
            'average_marks' => $this->getAverageMarks(),
            'highest_marks' => $this->getHighestMarks(),
            'lowest_marks' => $this->getLowestMarks()
        ];
    }

    public function markAsCompleted()
    {
        $this->update(['status' => 'completed']);
        return $this;
    }

    public function reopen()
    {
        $this->update(['status' => 'active']);
        return $this;
    }
}