<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Fee extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'description',
        'amount',
        'type',
        'applicable_to',
        'batch_id',
        'is_mandatory',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_mandatory' => 'boolean',
        'type' => 'string',
        'applicable_to' => 'string',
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

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function feeRecords()
    {
        return $this->hasMany(FeeRecord::class);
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

    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    public function scopeOptional($query)
    {
        return $query->where('is_mandatory', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeForBatch($query, $batchId)
    {
        return $query->where(function ($q) use ($batchId) {
            $q->where('applicable_to', 'batch')
              ->where('batch_id', $batchId);
        })->orWhere('applicable_to', 'student');
    }

    // Helper methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isMandatory()
    {
        return $this->is_mandatory;
    }

    public function isApplicableToBatch()
    {
        return $this->applicable_to === 'batch';
    }

    public function isApplicableToStudent()
    {
        return $this->applicable_to === 'student';
    }

    public function getFormattedAmount()
    {
        return number_format($this->amount, 2);
    }

    public function getTotalCollected()
    {
        return $this->feeRecords()->sum('paid_amount');
    }

    public function getTotalPending()
    {
        return $this->feeRecords()
                    ->where('status', '!=', 'paid')
                    ->sum('amount') - $this->feeRecords()
                    ->where('status', '!=', 'paid')
                    ->sum('paid_amount');
    }
}