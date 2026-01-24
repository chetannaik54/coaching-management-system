<?php

namespace App\Models;

use App\Events\AttendanceMarked;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => 'present',
    ];

    protected $fillable = [
        'student_id',
        'batch_id',
        'date',
        'status',
        'marked_at',
        'marked_by',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'marked_at' => 'datetime:H:i',
        'status' => 'string',
    ];

    protected $dispatchesEvents = [
        'created' => AttendanceMarked::class,
        'updated' => AttendanceMarked::class,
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

    public function markedBy()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    // Scopes
    public function scopePresent($query)
    {
        return $query->where('status', 'present');
    }

    public function scopeAbsent($query)
    {
        return $query->where('status', 'absent');
    }

    public function scopeLate($query)
    {
        return $query->where('status', 'late');
    }

    public function scopeExcused($query)
    {
        return $query->where('status', 'excused');
    }

    public function scopeByDate($query, $date)
    {
        return $query->where('date', $date);
    }

    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    // Helper methods
    public function isPresent()
    {
        return $this->status === 'present';
    }

    public function isAbsent()
    {
        return $this->status === 'absent';
    }

    public function isLate()
    {
        return $this->status === 'late';
    }

    public function isExcused()
    {
        return $this->status === 'excused';
    }

    // Static methods for attendance calculations
    public static function getAttendancePercentage($studentId, $batchId = null, $startDate = null, $endDate = null)
    {
        $query = static::where('student_id', $studentId);
        
        if ($batchId) {
            $query->where('batch_id', $batchId);
        }
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        $totalSessions = $query->count();
        $presentSessions = $query->where('status', 'present')->count();
        
        return $totalSessions > 0 ? round(($presentSessions / $totalSessions) * 100, 2) : 0;
    }

    public static function getBatchAttendanceForDate($batchId, $date)
    {
        return static::where('batch_id', $batchId)
                    ->where('date', $date)
                    ->with(['student'])
                    ->get();
    }
}