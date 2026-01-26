<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'branch_id',
        'name',
        'email',
        'phone',
        'password',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'string',
        ];
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function teachingBatches()
    {
        return $this->hasMany(Batch::class, 'teacher_id');
    }

    public function batches()
    {
        return $this->teachingBatches();
    }

    public function assignedLeads()
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    public function markedAttendances()
    {
        return $this->hasMany(Attendance::class, 'marked_by');
    }

    public function recordedFeeRecords()
    {
        return $this->hasMany(FeeRecord::class, 'recorded_by');
    }

    public function student()
    {
        return $this->hasOne(Student::class, 'email', 'email');
    }

    // New relationships for dashboard enhancements
    public function attendanceThresholds()
    {
        return $this->hasMany(AttendanceThreshold::class);
    }

    public function createdThresholds()
    {
        return $this->hasMany(AttendanceThreshold::class, 'created_by');
    }

    public function calendarEvents()
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function profile()
    {
        return $this->hasOne(UserProfile::class);
    }

    public function teacherAttendanceRecords()
    {
        return $this->hasMany(AttendanceApproval::class, 'teacher_id');
    }

    public function approvedAttendanceRecords()
    {
        return $this->hasMany(AttendanceApproval::class, 'approved_by');
    }

    public function submittedAnnouncements()
    {
        return $this->hasMany(AnnouncementApproval::class, 'submitted_by');
    }

    public function reviewedAnnouncements()
    {
        return $this->hasMany(AnnouncementApproval::class, 'reviewed_by');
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

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeTeachers($query)
    {
        return $query->role('teacher');
    }

    public function scopeAdmins($query)
    {
        return $query->role('admin');
    }

    public function scopeOwners($query)
    {
        return $query->role('owner');
    }

    public function scopeStudents($query)
    {
        return $query->role('student');
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isTeacher()
    {
        return $this->hasRole('teacher');
    }

    public function isAdmin()
    {
        return $this->hasRole('admin');
    }

    public function isOwner()
    {
        return $this->hasRole('owner');
    }

    public function isStudent()
    {
        return $this->hasRole('student');
    }

    public function canAccessBranch($branchId)
    {
        return $this->hasRole('owner') || $this->branch_id == $branchId;
    }

    public function getAccessibleBranches()
    {
        if ($this->hasRole('owner')) {
            return Branch::all();
        }

        return Branch::where('id', $this->branch_id)->get();
    }

    // Computed properties and accessor methods
    public function getFullNameAttribute()
    {
        return $this->name;
    }

    public function getDashboardRoleAttribute()
    {
        return $this->getRoleNames()->first() ?? 'user';
    }

    public function getAttendanceThresholdForBatch($batchId = null)
    {
        return AttendanceThreshold::getEffectiveThreshold($this->id, $batchId);
    }

    public function getUpcomingCalendarEvents($days = 7)
    {
        return $this->calendarEvents()
            ->upcoming($days)
            ->get();
    }

    public function getTodayCalendarEvents()
    {
        return $this->calendarEvents()
            ->today()
            ->get();
    }

    public function getPendingAttendanceApprovals()
    {
        if (!$this->isAdmin() && !$this->isOwner()) {
            return collect();
        }

        return AttendanceApproval::pending()
            ->with(['teacher'])
            ->get();
    }

    public function getPendingAnnouncementApprovals()
    {
        if (!$this->isAdmin() && !$this->isOwner()) {
            return collect();
        }

        return AnnouncementApproval::pending()
            ->with(['announcement', 'submitter'])
            ->get();
    }

    public function getTeacherAttendanceStats($startDate = null, $endDate = null)
    {
        if (!$this->isTeacher()) {
            return null;
        }

        return AttendanceApproval::getTeacherStats($this, $startDate, $endDate);
    }

    public function getAssignedBatchesWithStudentCount()
    {
        if (!$this->isTeacher()) {
            return collect();
        }

        return $this->teachingBatches()
            ->with(['students' => function ($query) {
                $query->wherePivot('status', 'active');
            }])
            ->get()
            ->map(function ($batch) {
                $batch->student_count = $batch->students->count();
                return $batch;
            });
    }

    public function getStudentBatchesWithSchedule()
    {
        if (!$this->isStudent()) {
            return collect();
        }

        $student = $this->student;
        if (!$student) {
            return collect();
        }

        return $student->batches()
            ->wherePivot('status', 'active')
            ->with(['teacher'])
            ->get();
    }

    public function hasExceededAttendanceThreshold($batchId = null)
    {
        if (!$this->isStudent()) {
            return false;
        }

        $threshold = $this->getAttendanceThresholdForBatch($batchId);
        if (!$threshold || !$threshold->isEnabled()) {
            return false;
        }

        $student = $this->student;
        if (!$student) {
            return false;
        }

        $absenceCount = $student->attendances()
            ->where('status', 'absent')
            ->when($batchId, function ($query, $batchId) {
                return $query->where('batch_id', $batchId);
            })
            ->count();

        return $threshold->isExceededBy($absenceCount);
    }

    public function getAttendanceAlerts()
    {
        if (!$this->isStudent()) {
            return collect();
        }

        $alerts = collect();
        $student = $this->student;
        
        if (!$student) {
            return $alerts;
        }

        // Check global threshold
        if ($this->hasExceededAttendanceThreshold()) {
            $alerts->push([
                'type' => 'global',
                'batch_id' => null,
                'message' => 'Overall attendance below threshold'
            ]);
        }

        // Check batch-specific thresholds
        foreach ($student->batches as $batch) {
            if ($this->hasExceededAttendanceThreshold($batch->id)) {
                $alerts->push([
                    'type' => 'batch',
                    'batch_id' => $batch->id,
                    'batch_name' => $batch->name,
                    'message' => "Attendance below threshold for {$batch->name}"
                ]);
            }
        }

        return $alerts;
    }
}
