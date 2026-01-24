<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class CalendarEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'start_date',
        'end_date',
        'event_type',
        'batch_id',
        'is_all_day',
        'color',
        'location',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_all_day' => 'boolean',
    ];

    // Global scope for branch isolation
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = auth()->user();
            if ($user && !$user->hasRole('owner')) {
                $builder->whereHas('user', function ($query) use ($user) {
                    $query->where('branch_id', $user->branch_id);
                });
            }
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    // Scopes
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    public function scopeByEventType($query, $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    public function scopeInMonth($query, $year, $month)
    {
        $startOfMonth = Carbon::create($year, $month, 1)->startOfMonth();
        $endOfMonth = Carbon::create($year, $month, 1)->endOfMonth();
        
        return $query->where(function ($q) use ($startOfMonth, $endOfMonth) {
            $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
              ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth])
              ->orWhere(function ($q2) use ($startOfMonth, $endOfMonth) {
                  $q2->where('start_date', '<=', $startOfMonth)
                     ->where('end_date', '>=', $endOfMonth);
              });
        });
    }

    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
              ->orWhereBetween('end_date', [$startDate, $endDate])
              ->orWhere(function ($q2) use ($startDate, $endDate) {
                  $q2->where('start_date', '<=', $startDate)
                     ->where('end_date', '>=', $endDate);
              });
        });
    }

    public function scopeUpcoming($query, $days = 7)
    {
        $now = Carbon::now();
        $futureDate = $now->copy()->addDays($days);
        
        return $query->where('start_date', '>=', $now)
                    ->where('start_date', '<=', $futureDate)
                    ->orderBy('start_date');
    }

    public function scopeToday($query)
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();
        
        return $query->where(function ($q) use ($today, $tomorrow) {
            $q->whereBetween('start_date', [$today, $tomorrow])
              ->orWhere(function ($q2) use ($today, $tomorrow) {
                  $q2->where('start_date', '<=', $today)
                     ->where('end_date', '>=', $today);
              });
        });
    }

    public function scopeForRole($query, $role, $userId)
    {
        switch ($role) {
            case 'student':
                return $query->where(function ($q) use ($userId) {
                    $q->where('user_id', $userId)
                      ->orWhereHas('batch.students', function ($batchQuery) use ($userId) {
                          $batchQuery->whereHas('user', function ($userQuery) use ($userId) {
                              $userQuery->where('id', $userId);
                          });
                      });
                });
                
            case 'teacher':
                return $query->where(function ($q) use ($userId) {
                    $q->where('user_id', $userId)
                      ->orWhereHas('batch', function ($batchQuery) use ($userId) {
                          $batchQuery->where('teacher_id', $userId);
                      });
                });
                
            case 'admin':
            case 'owner':
                return $query; // Admins and owners can see all events
                
            default:
                return $query->where('user_id', $userId);
        }
    }

    // Helper methods
    public function isAllDay()
    {
        return $this->is_all_day;
    }

    public function isToday()
    {
        $today = Carbon::today();
        return $this->start_date->isSameDay($today) || 
               ($this->start_date->lte($today) && $this->end_date->gte($today));
    }

    public function isUpcoming()
    {
        return $this->start_date->isFuture();
    }

    public function isPast()
    {
        return $this->end_date->isPast();
    }

    public function getDurationInMinutes()
    {
        return $this->start_date->diffInMinutes($this->end_date);
    }

    public function getDurationInHours()
    {
        return $this->start_date->diffInHours($this->end_date);
    }

    public function getFormattedDateRange()
    {
        if ($this->isAllDay()) {
            if ($this->start_date->isSameDay($this->end_date)) {
                return $this->start_date->format('M j, Y');
            }
            return $this->start_date->format('M j') . ' - ' . $this->end_date->format('M j, Y');
        }

        if ($this->start_date->isSameDay($this->end_date)) {
            return $this->start_date->format('M j, Y g:i A') . ' - ' . $this->end_date->format('g:i A');
        }

        return $this->start_date->format('M j, Y g:i A') . ' - ' . $this->end_date->format('M j, Y g:i A');
    }

    /**
     * Get events for a specific user based on their role
     */
    public static function getEventsForUser(User $user, $startDate = null, $endDate = null)
    {
        $query = static::forRole($user->getRoleNames()->first(), $user->id);

        if ($startDate && $endDate) {
            $query->inDateRange($startDate, $endDate);
        }

        return $query->orderBy('start_date')->get();
    }
}