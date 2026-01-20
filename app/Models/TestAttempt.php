<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'test_id',
        'student_id',
        'started_at',
        'submitted_at',
        'answers',
        'marks_obtained',
        'time_taken_minutes',
        'status',
        'auto_graded_marks',
        'manual_graded_marks',
        'feedback',
        'attempt_number',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'answers' => 'array',
        'marks_obtained' => 'integer',
        'auto_graded_marks' => 'integer',
        'manual_graded_marks' => 'integer',
        'time_taken_minutes' => 'integer',
        'attempt_number' => 'integer',
    ];

    // Relationships
    public function test()
    {
        return $this->belongsTo(Test::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Helper methods
    public function isCompleted()
    {
        return in_array($this->status, ['submitted', 'auto_submitted']);
    }

    public function isInProgress()
    {
        return $this->status === 'in_progress';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function getPercentage()
    {
        if (!$this->marks_obtained || !$this->test->total_marks) {
            return 0;
        }
        
        return round(($this->marks_obtained / $this->test->total_marks) * 100, 2);
    }

    public function getRemainingTime()
    {
        if ($this->isCompleted()) {
            return 0;
        }
        
        $elapsed = now()->diffInMinutes($this->started_at);
        $remaining = $this->test->duration_minutes - $elapsed;
        
        return max(0, $remaining);
    }

    public function hasPassedTest()
    {
        return $this->marks_obtained >= $this->test->passing_marks;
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
        if ($percentage >= 33) return 'D';
        return 'F';
    }

    public function needsManualGrading()
    {
        $subjectiveQuestions = $this->test->testQuestions()
            ->whereIn('type', ['short_answer', 'essay'])
            ->count();
            
        return $subjectiveQuestions > 0 && $this->manual_graded_marks === null;
    }

    public function autoGrade()
    {
        $totalAutoMarks = 0;
        $answers = $this->answers ?? [];
        
        foreach ($this->test->testQuestions as $question) {
            if ($question->isObjective() && isset($answers[$question->id])) {
                $studentAnswer = $answers[$question->id];
                if ($question->checkAnswer($studentAnswer)) {
                    $totalAutoMarks += $question->marks;
                }
            }
        }
        
        $this->update(['auto_graded_marks' => $totalAutoMarks]);
        
        // If no subjective questions, set total marks
        if (!$this->needsManualGrading()) {
            $this->update(['marks_obtained' => $totalAutoMarks]);
        }
        
        return $totalAutoMarks;
    }
}