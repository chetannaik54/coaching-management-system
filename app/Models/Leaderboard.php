<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Leaderboard extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'batch_id',
        'points',
        'rank',
        'assignments_completed',
        'tests_completed',
        'average_score',
        'attendance_percentage',
    ];

    protected $casts = [
        'points' => 'integer',
        'rank' => 'integer',
        'assignments_completed' => 'integer',
        'tests_completed' => 'integer',
        'average_score' => 'decimal:2',
        'attendance_percentage' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId)->orderBy('points', 'desc');
    }

    public function updateRank()
    {
        $rank = Leaderboard::where('batch_id', $this->batch_id)
            ->where('points', '>', $this->points)
            ->count() + 1;
        
        $this->update(['rank' => $rank]);
    }
}
