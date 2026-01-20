<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doubt extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'batch_id',
        'subject',
        'question',
        'attachments',
        'answer',
        'answered_by',
        'answered_at',
        'status',
    ];

    protected $casts = [
        'attachments' => 'array',
        'answered_at' => 'datetime',
    ];

    // Relationships
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function answeredBy()
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    // Helper methods
    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isAnswered()
    {
        return $this->status === 'answered';
    }
}