<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FeeStructure extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'batch_id',
        'structure_name',
        'base_fee',
        'additional_fees',
        'discount_rules',
        'total_fee',
        'payment_frequency',
        'effective_from',
        'effective_until',
        'status',
        'notes'
    ];

    protected $casts = [
        'base_fee' => 'decimal:2',
        'total_fee' => 'decimal:2',
        'additional_fees' => 'array',
        
        'discount_rules' => 'array',
        'effective_from' => 'date',
        'effective_until' => 'date'
    ];

    /**
     * Get the branch that the fee structure belongs to.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the batch that the fee structure belongs to.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * Scope to filter fee structures by branch.
     */
    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    /**
     * Scope to filter fee structures by batch.
     */
    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    /**
     * Scope to filter active fee structures.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to filter current fee structures (effective now).
     */
    public function scopeCurrent($query)
    {
        $now = now()->toDateString();
        return $query->where('effective_from', '<=', $now)
                    ->where(function($q) use ($now) {
                        $q->whereNull('effective_until')
                          ->orWhere('effective_until', '>=', $now);
                    });
    }

    /**
     * Calculate total fee including additional fees and discounts.
     */
    public function calculateTotalFee($discountPercentage = 0)
    {
        $total = $this->base_fee;
        
        // Add additional fees
        if ($this->additional_fees) {
            foreach ($this->additional_fees as $fee) {
                $total += $fee;
            }
        }
        
        // Apply discount
        if ($discountPercentage > 0) {
            $total = $total * (1 - $discountPercentage / 100);
        }
        
        return round($total, 2);
    }

    /**
     * Get formatted base fee with currency.
     */
    public function getFormattedBaseFeeAttribute()
    {
        return '₹' . number_format($this->base_fee, 2);
    }

    /**
     * Get formatted total fee with currency.
     */
    public function getFormattedTotalFeeAttribute()
    {
        return '₹' . number_format($this->total_fee, 2);
    }

    /**
     * Check if the fee structure is currently effective.
     */
    public function isCurrentlyEffective()
    {
        $now = now()->toDateString();
        return $this->effective_from <= $now && 
               ($this->effective_until === null || $this->effective_until >= $now);
    }
}
