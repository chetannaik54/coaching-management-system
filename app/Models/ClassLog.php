<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class ClassLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'teacher_id',
        'class_date',
        'topic_covered',
        'subtopics_completed',
        'homework_given',
        'student_participation',
        'attendance_count',
        'notes',
        'curriculum_progress',
    ];

    protected $casts = [
        'class_date' => 'date',
        'subtopics_completed' => 'array',
        'curriculum_progress' => 'decimal:2',
    ];

    /**
     * Get the batch that owns the class log
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * Get the teacher that owns the class log
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * Scope to get logs for a specific date range
     */
    public function scopeForDateRange($query, Carbon $startDate, Carbon $endDate)
    {
        return $query->whereBetween('class_date', [$startDate, $endDate]);
    }

    /**
     * Scope to get logs for a specific teacher
     */
    public function scopeForTeacher($query, int $teacherId)
    {
        return $query->where('teacher_id', $teacherId);
    }

    /**
     * Scope to get logs for a specific batch
     */
    public function scopeForBatch($query, int $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    /**
     * Get the completion percentage for this class
     */
    public function getCompletionPercentageAttribute(): float
    {
        if (!$this->curriculum_progress) {
            return 0;
        }
        
        return min(100, max(0, $this->curriculum_progress));
    }

    /**
     * Check if homework was assigned
     */
    public function getHasHomeworkAttribute(): bool
    {
        return !empty($this->homework_given);
    }

    /**
     * Get formatted subtopics list
     */
    public function getFormattedSubtopicsAttribute(): string
    {
        if (!is_array($this->subtopics_completed) || empty($this->subtopics_completed)) {
            return 'No subtopics recorded';
        }
        
        return implode(', ', $this->subtopics_completed);
    }

    /**
     * Get class duration estimate based on batch schedule
     */
    public function getEstimatedDurationAttribute(): int
    {
        // Default to 60 minutes if no batch schedule available
        return $this->batch->duration ?? 60;
    }
}