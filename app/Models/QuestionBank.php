<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionBank extends Model
{
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'subject',
        'topic',
        'question',
        'type',
        'options',
        'correct_answer',
        'marks',
        'difficulty_level',
        'explanation',
        'is_active',
    ];

    protected $casts = [
        'options' => 'array',
        'marks' => 'integer',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeBySubject($query, $subject)
    {
        return $query->where('subject', $subject);
    }

    public function scopeByDifficulty($query, $difficulty)
    {
        return $query->where('difficulty_level', $difficulty);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Helper methods
    public function isMultipleChoice()
    {
        return $this->type === 'multiple_choice';
    }

    public function isTrueFalse()
    {
        return $this->type === 'true_false';
    }

    public function isEssay()
    {
        return $this->type === 'essay';
    }

    public function hasCorrectAnswer()
    {
        return !empty($this->correct_answer);
    }

    public function getFormattedOptionsAttribute()
    {
        if (!$this->isMultipleChoice() || !$this->options) {
            return [];
        }

        return collect($this->options)->map(function ($option, $index) {
            return [
                'index' => $index,
                'text' => $option,
                'is_correct' => $this->correct_answer == $index
            ];
        });
    }
}
