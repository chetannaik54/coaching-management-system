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
}
