<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class Batch extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'name',
        'teacher_id',
        'subject',
        'room',
        'start_time',
        'end_time',
        'days_of_week',
        'start_date',
        'end_date',
        'max_students',
        'fee_amount',
        'status',
        'description',
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'start_date' => 'date',
        'end_date' => 'date',
        'days_of_week' => 'array',
        'fee_amount' => 'decimal:2',
        'max_students' => 'integer',
        'status' => 'string',
    ];

    // Global scope for branch isolation
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = auth()->user();
            if ($user && !$user->hasRole('owner')) {
                $builder->where('branch_id', $user->branch_id);
            }
        });
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'enrollments')
                    ->withPivot(['enrolled_at', 'completed_at', 'status', 'notes'])
                    ->withTimestamps();
    }

    public function activeStudents()
    {
        return $this->belongsToMany(Student::class, 'enrollments')
                    ->select('students.id', 'students.name', 'students.email', 'students.phone')
                    ->wherePivot('status', 'active')
                    ->withPivot(['enrolled_at', 'completed_at', 'status', 'notes'])
                    ->withTimestamps();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function fees()
    {
        return $this->hasMany(Fee::class);
    }

    // Helper method to safely get days of week as array
    public function getDaysOfWeekArray()
    {
        if (is_array($this->days_of_week)) {
            return $this->days_of_week;
        }
        if (is_string($this->days_of_week)) {
            // Try to decode JSON first
            $decoded = json_decode($this->days_of_week, true);
            if ($decoded && is_array($decoded)) {
                return $decoded;
            }
            // Fallback to comma-separated string
            return array_map('trim', explode(',', $this->days_of_week));
        }
        return [];
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByTeacher($query, $teacherId)
    {
        return $query->where('teacher_id', $teacherId);
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function getCurrentEnrollmentCount()
    {
        return $this->enrollments()->where('enrollments.status', 'active')->count();
    }

    public function hasCapacity()
    {
        return $this->getCurrentEnrollmentCount() < $this->max_students;
    }

    public function getAvailableSpots()
    {
        return $this->max_students - $this->getCurrentEnrollmentCount();
    }

    public function getSeatAvailabilityDisplay()
    {
        $enrolled = $this->getCurrentEnrollmentCount();
        $total = $this->max_students;
        return "{$enrolled}/{$total}";
    }

    public function getSeatAvailabilityPercentage()
    {
        if ($this->max_students == 0) {
            return 0;
        }
        return round(($this->getCurrentEnrollmentCount() / $this->max_students) * 100, 2);
    }

    public function isNearCapacity($threshold = 80)
    {
        return $this->getSeatAvailabilityPercentage() >= $threshold;
    }

    public function isOverCapacity()
    {
        return $this->getCurrentEnrollmentCount() > $this->max_students;
    }

    public function getCapacityStatus()
    {
        $percentage = $this->getSeatAvailabilityPercentage();
        
        if ($percentage >= 100) {
            return 'full';
        } elseif ($percentage >= 80) {
            return 'near_full';
        } elseif ($percentage >= 50) {
            return 'moderate';
        } else {
            return 'available';
        }
    }

    public function getDropoutRate($startDate = null, $endDate = null)
    {
        $query = $this->enrollments();
        
        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }
        
        $totalEnrollments = $query->count();
        
        if ($totalEnrollments == 0) {
            return 0;
        }
        
        $dropouts = $query->where('status', 'dropped')->count();
        
        return round(($dropouts / $totalEnrollments) * 100, 2);
    }

    public function getDaysOfWeekString()
    {
        return is_array($this->days_of_week) ? implode(', ', $this->days_of_week) : '';
    }

    public function getTimeSlot()
    {
        return $this->start_time->format('H:i') . ' - ' . $this->end_time->format('H:i');
    }

    public function hasTimeConflictWith($startTime, $endTime, $daysOfWeek)
    {
        // Check if there's any overlap in days
        $thisDays = array_map('strtolower', $this->getDaysOfWeekArray());
        $otherDays = array_map('strtolower', $daysOfWeek);
        $commonDays = array_intersect($thisDays, $otherDays);
        
        if (empty($commonDays)) {
            return false; // No common days, no conflict
        }

        // Check time overlap
        $thisStart = $this->start_time->format('H:i');
        $thisEnd = $this->end_time->format('H:i');
        
        return !($endTime <= $thisStart || $startTime >= $thisEnd);
    }

    // New relationships for dashboard enhancements
    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function doubts()
    {
        return $this->hasMany(Doubt::class);
    }

    public function calendarEvents()
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function attendanceThresholds()
    {
        return $this->hasMany(AttendanceThreshold::class);
    }

    public function feeStructures()
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    // Computed properties and accessor methods
    public function getActiveAssignmentsCount()
    {
        return $this->assignments()->where('status', 'active')->count();
    }

    public function getCompletedAssignmentsCount()
    {
        return $this->assignments()->where('status', 'completed')->count();
    }

    public function getOpenDoubtsCount()
    {
        return $this->doubts()->where('status', 'pending')->count();
    }

    public function getResolvedDoubtsCount()
    {
        return $this->doubts()->where('status', 'answered')->count();
    }

    public function getAverageAttendancePercentage($startDate = null, $endDate = null)
    {
        // Use cache for frequently accessed batch attendance percentages
        $cacheKey = "batch_{$this->id}_avg_attendance_" . md5(serialize([$startDate, $endDate]));
        
        return Cache::remember($cacheKey, 600, function () use ($startDate, $endDate) {
            $students = $this->activeStudents;
            
            if ($students->isEmpty()) {
                return 0;
            }

            $totalPercentage = $students->sum(function ($student) use ($startDate, $endDate) {
                return $student->getAttendancePercentage($this->id, $startDate, $endDate);
            });

            return round($totalPercentage / $students->count(), 2);
        });
    }

    public function getStudentsWithLowAttendance($threshold = 75)
    {
        return $this->activeStudents->filter(function ($student) use ($threshold) {
            return $student->getAttendancePercentage($this->id) < $threshold;
        });
    }

    public function getStudentsExceedingThreshold()
    {
        return $this->activeStudents->filter(function ($student) {
            $user = $student->user;
            return $user && $user->hasExceededAttendanceThreshold($this->id);
        });
    }

    public function getUpcomingSchedule($days = 7)
    {
        return $this->calendarEvents()
            ->upcoming($days)
            ->get();
    }

    public function getTodaySchedule()
    {
        return $this->calendarEvents()
            ->today()
            ->get();
    }

    public function getScheduleForWeek($startDate = null)
    {
        $startDate = $startDate ?: now()->startOfWeek();
        $endDate = $startDate->copy()->endOfWeek();

        return $this->calendarEvents()
            ->inDateRange($startDate, $endDate)
            ->orderBy('start_date')
            ->get();
    }

    public function getRecentActivity($limit = 10)
    {
        $activities = collect();

        // Recent assignments
        $recentAssignments = $this->assignments()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($assignment) {
                return [
                    'type' => 'assignment',
                    'description' => "Assignment created: {$assignment->title}",
                    'date' => $assignment->created_at,
                    'created_at' => $assignment->created_at
                ];
            });

        // Recent doubts
        $recentDoubts = $this->doubts()
            ->with('student')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($doubt) {
                return [
                    'type' => 'doubt',
                    'description' => "New doubt from {$doubt->student->name}: {$doubt->subject}",
                    'date' => $doubt->created_at,
                    'created_at' => $doubt->created_at
                ];
            });

        // Recent attendance records
        $recentAttendance = $this->attendances()
            ->with('student')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($attendance) {
                return [
                    'type' => 'attendance',
                    'description' => "{$attendance->student->name} marked {$attendance->status}",
                    'date' => $attendance->date,
                    'created_at' => $attendance->created_at
                ];
            });

        return $activities
            ->merge($recentAssignments)
            ->merge($recentDoubts)
            ->merge($recentAttendance)
            ->sortByDesc('created_at')
            ->take($limit);
    }

    public function getPerformanceMetrics()
    {
        $studentCount = $this->getCurrentEnrollmentCount();
        $averageAttendance = $this->getAverageAttendancePercentage();
        $activeAssignments = $this->getActiveAssignmentsCount();
        $openDoubts = $this->getOpenDoubtsCount();

        return [
            'student_count' => $studentCount,
            'average_attendance' => $averageAttendance,
            'active_assignments' => $activeAssignments,
            'open_doubts' => $openDoubts,
            'capacity_utilization' => $studentCount > 0 ? round(($studentCount / $this->max_students) * 100, 2) : 0
        ];
    }

    public function hasScheduleConflictWith(Batch $otherBatch)
    {
        return $this->hasTimeConflictWith(
            $otherBatch->start_time->format('H:i'),
            $otherBatch->end_time->format('H:i'),
            $otherBatch->getDaysOfWeekArray()
        );
    }

    public function getNextClassTime()
    {
        $today = now();
        $daysOfWeek = $this->getDaysOfWeekArray();
        
        // Map day names to numbers (0 = Sunday, 1 = Monday, etc.)
        $dayMap = [
            'sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
            'thursday' => 4, 'friday' => 5, 'saturday' => 6
        ];

        $nextClass = null;
        $minDaysAhead = 8; // More than a week

        foreach ($daysOfWeek as $day) {
            $dayNumber = $dayMap[strtolower($day)] ?? null;
            if ($dayNumber === null) continue;

            $daysAhead = ($dayNumber - $today->dayOfWeek + 7) % 7;
            if ($daysAhead === 0) {
                // Today - check if class time has passed
                $classTime = $today->copy()->setTimeFromTimeString($this->start_time->format('H:i:s'));
                if ($classTime->isPast()) {
                    $daysAhead = 7; // Next week
                }
            }

            if ($daysAhead < $minDaysAhead) {
                $minDaysAhead = $daysAhead;
                $nextClass = $today->copy()->addDays($daysAhead)->setTimeFromTimeString($this->start_time->format('H:i:s'));
            }
        }

        return $nextClass;
    }
}