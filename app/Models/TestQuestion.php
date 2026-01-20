<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TestQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'test_id',
        'question_bank_id',
        'question',
        'type',
        'options',
        'correct_answers',
        'explanation',
        'marks',
        'order_index',
        'is_required',
        'settings',
    ];

    protected $casts = [
        'options' => 'array',
        'correct_answers' => 'array',
        'settings' => 'array',
        'marks' => 'integer',
        'order_index' => 'integer',
        'is_required' => 'boolean',
    ];

    // Relationships
    public function test()
    {
        return $this->belongsTo(Test::class);
    }

    public function questionBank()
    {
        return $this->belongsTo(QuestionBank::class);
    }

    // Helper methods
    public function isObjective()
    {
        return in_array($this->type, ['mcq', 'true_false', 'fill_blank']);
    }

    public function isSubjective()
    {
        return in_array($this->type, ['short_answer', 'essay']);
    }

    public function checkAnswer($answer)
    {
        if (!$this->isObjective()) {
            return null; // Subjective questions need manual grading
        }

        $correctAnswers = $this->correct_answers;
        
        if ($this->type === 'mcq') {
            return in_array($answer, $correctAnswers);
        }
        
        if ($this->type === 'true_false') {
            return $answer === $correctAnswers[0];
        }
        
        if ($this->type === 'fill_blank') {
            return in_array(strtolower(trim($answer)), array_map('strtolower', $correctAnswers));
        }
        
        return false;
    }

    public function getFormattedOptions()
    {
        if ($this->type !== 'mcq' || !$this->options) {
            return [];
        }

        $formatted = [];
        foreach ($this->options as $key => $option) {
            $formatted[] = [
                'key' => is_numeric($key) ? chr(65 + $key) : $key, // A, B, C, D...
                'value' => $option
            ];
        }
        
        return $formatted;
    }
}
