<?php

namespace App\Models;

use App\Events\LeadStatusChanged;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'name',
        'phone',
        'email',
        'source',
        'interested_program',
        'status',
        'follow_up_notes',
        'last_contacted_at',
        'next_follow_up_at',
        'assigned_to',
        'converted_to_student_id',
        'converted_at',
    ];

    protected $casts = [
        'last_contacted_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
        'converted_at' => 'datetime',
        'source' => 'string',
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

        static::updated(function ($lead) {
            if ($lead->wasChanged('status')) {
                event(new LeadStatusChanged($lead, $lead->getOriginal('status'), $lead->status));
            }
        });
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedStudent()
    {
        return $this->belongsTo(Student::class, 'converted_to_student_id');
    }

    public function followUps()
    {
        return $this->hasMany(LeadFollowup::class);
    }

    // Scopes
    public function scopeNew($query)
    {
        return $query->where('status', 'new');
    }

    public function scopeContacted($query)
    {
        return $query->where('status', 'contacted');
    }

    public function scopeInterested($query)
    {
        return $query->where('status', 'interested');
    }

    public function scopeConverted($query)
    {
        return $query->where('status', 'converted');
    }

    public function scopeLost($query)
    {
        return $query->where('status', 'lost');
    }

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeBySource($query, $source)
    {
        return $query->where('source', $source);
    }

    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    public function scopePendingFollowUp($query)
    {
        return $query->whereNotNull('next_follow_up_at')
                    ->where('next_follow_up_at', '<=', now())
                    ->whereIn('status', ['new', 'contacted', 'interested']);
    }

    // Helper methods
    public function isConverted()
    {
        return $this->status === 'converted';
    }

    public function isLost()
    {
        return $this->status === 'lost';
    }

    public function needsFollowUp()
    {
        return $this->next_follow_up_at && 
               $this->next_follow_up_at <= now() && 
               in_array($this->status, ['new', 'contacted', 'interested']);
    }

    public function getDaysSinceLastContact()
    {
        return $this->last_contacted_at ? 
               $this->last_contacted_at->diffInDays(now()) : 
               $this->created_at->diffInDays(now());
    }

    public function convertToStudent($studentData = [])
    {
        if ($this->isConverted()) {
            return $this->convertedStudent;
        }

        $studentData = array_merge([
            'branch_id' => $this->branch_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => 'active',
        ], $studentData);

        $student = Student::create($studentData);

        $this->update([
            'status' => 'converted',
            'converted_to_student_id' => $student->id,
            'converted_at' => now(),
        ]);

        return $student;
    }
}