<?php

namespace App\Services;

use App\Models\FeeStructure;
use App\Models\Branch;
use App\Models\Batch;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FeeStructureService
{
    /**
     * Create a new fee structure with branch-batch validation
     */
    public function createFeeStructure(int $branchId, int $batchId, array $feeData): FeeStructure
    {
        // Validate branch and batch relationship
        $this->validateBranchBatchRelationship($branchId, $batchId);
        
        // Check for existing fee structure conflicts
        $this->checkForConflicts($branchId, $batchId, $feeData['effective_from'] ?? now());
        
        // Validate fee structure data
        $validatedData = $this->validateFeeStructureData($feeData);
        
        DB::beginTransaction();
        
        try {
            // Calculate total fee
            $totalFee = $this->calculateTotalFee($validatedData);
            
            $feeStructure = FeeStructure::create([
                'branch_id' => $branchId,
                'batch_id' => $batchId,
                'structure_name' => $validatedData['structure_name'],
                'base_fee' => $validatedData['base_fee'],
                'additional_fees' => $validatedData['additional_fees'] ?? [],
                'discount_rules' => $validatedData['discount_rules'] ?? [],
                'total_fee' => $totalFee,
                'payment_frequency' => $validatedData['payment_frequency'] ?? 'monthly',
                'effective_from' => $validatedData['effective_from'] ?? now(),
                'effective_until' => $validatedData['effective_until'] ?? null,
                'status' => $validatedData['status'] ?? 'active',
                'notes' => $validatedData['notes'] ?? null
            ]);
            
            DB::commit();
            
            Log::info('Fee structure created successfully', [
                'fee_structure_id' => $feeStructure->id,
                'branch_id' => $branchId,
                'batch_id' => $batchId,
                'total_fee' => $totalFee
            ]);
            
            return $feeStructure;
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to create fee structure', [
                'branch_id' => $branchId,
                'batch_id' => $batchId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Update an existing fee structure
     */
    public function updateFeeStructure(int $feeStructureId, array $feeData): FeeStructure
    {
        $feeStructure = FeeStructure::findOrFail($feeStructureId);
        
        // Validate fee structure data
        $validatedData = $this->validateFeeStructureData($feeData);
        
        // Check for conflicts if effective dates are changing
        if (isset($validatedData['effective_from']) && 
            $validatedData['effective_from'] != $feeStructure->effective_from) {
            $this->checkForConflicts(
                $feeStructure->branch_id, 
                $feeStructure->batch_id, 
                $validatedData['effective_from'],
                $feeStructureId
            );
        }
        
        DB::beginTransaction();
        
        try {
            // Recalculate total fee if base fee or additional fees changed
            if (isset($validatedData['base_fee']) || isset($validatedData['additional_fees'])) {
                $feeDataForCalculation = array_merge($feeStructure->toArray(), $validatedData);
                $validatedData['total_fee'] = $this->calculateTotalFee($feeDataForCalculation);
            }
            
            $feeStructure->update($validatedData);
            
            DB::commit();
            
            Log::info('Fee structure updated successfully', [
                'fee_structure_id' => $feeStructure->id,
                'updated_fields' => array_keys($validatedData)
            ]);
            
            return $feeStructure->fresh();
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to update fee structure', [
                'fee_structure_id' => $feeStructureId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get fee structure by branch and batch
     */
    public function getFeeStructureByBranchAndBatch(int $branchId, int $batchId): ?FeeStructure
    {
        return FeeStructure::where('branch_id', $branchId)
                          ->where('batch_id', $batchId)
                          ->active()
                          ->current()
                          ->first();
    }

    /**
     * Get all fee structures for a branch
     */
    public function getFeeStructuresByBranch(int $branchId): Collection
    {
        return FeeStructure::where('branch_id', $branchId)
                          ->with(['branch', 'batch'])
                          ->orderBy('effective_from', 'desc')
                          ->get();
    }

    /**
     * Get all fee structures for a batch
     */
    public function getFeeStructuresByBatch(int $batchId): Collection
    {
        return FeeStructure::where('batch_id', $batchId)
                          ->with(['branch', 'batch'])
                          ->orderBy('effective_from', 'desc')
                          ->get();
    }

    /**
     * Delete a fee structure
     */
    public function deleteFeeStructure(int $feeStructureId): bool
    {
        $feeStructure = FeeStructure::findOrFail($feeStructureId);
        
        // Check if fee structure is being used by active enrollments
        $activeEnrollments = $this->checkActiveEnrollments($feeStructure);
        
        if ($activeEnrollments > 0) {
            throw new \InvalidArgumentException(
                "Cannot delete fee structure. It is currently being used by {$activeEnrollments} active enrollments."
            );
        }
        
        DB::beginTransaction();
        
        try {
            $deleted = $feeStructure->delete();
            
            DB::commit();
            
            Log::info('Fee structure deleted successfully', [
                'fee_structure_id' => $feeStructureId
            ]);
            
            return $deleted;
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to delete fee structure', [
                'fee_structure_id' => $feeStructureId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Validate fee structure data
     */
    public function validateFeeStructure(array $feeData): array
    {
        return $this->validateFeeStructureData($feeData);
    }

    /**
     * Calculate applicable fee for a student with discounts
     */
    public function calculateApplicableFee(int $feeStructureId, array $studentData = []): array
    {
        $feeStructure = FeeStructure::findOrFail($feeStructureId);
        
        $baseFee = $feeStructure->base_fee;
        $additionalFees = $feeStructure->additional_fees ?? [];
        $discountRules = $feeStructure->discount_rules ?? [];
        
        // Calculate total before discounts
        $totalBeforeDiscount = $baseFee + array_sum($additionalFees);
        
        // Apply discounts
        $totalDiscount = 0;
        $appliedDiscounts = [];
        
        foreach ($discountRules as $discountType => $discountPercentage) {
            if ($this->isDiscountApplicable($discountType, $studentData)) {
                $discountAmount = ($totalBeforeDiscount * $discountPercentage) / 100;
                $totalDiscount += $discountAmount;
                $appliedDiscounts[$discountType] = [
                    'percentage' => $discountPercentage,
                    'amount' => $discountAmount
                ];
            }
        }
        
        $finalAmount = max(0, $totalBeforeDiscount - $totalDiscount);
        
        return [
            'fee_structure_id' => $feeStructureId,
            'base_fee' => $baseFee,
            'additional_fees' => $additionalFees,
            'total_before_discount' => $totalBeforeDiscount,
            'applied_discounts' => $appliedDiscounts,
            'total_discount' => $totalDiscount,
            'final_amount' => $finalAmount,
            'payment_frequency' => $feeStructure->payment_frequency
        ];
    }

    /**
     * Get fee structure comparison between batches
     */
    public function compareFeeStructures(array $feeStructureIds): array
    {
        $feeStructures = FeeStructure::whereIn('id', $feeStructureIds)
                                   ->with(['branch', 'batch'])
                                   ->get();
        
        $comparison = [];
        
        foreach ($feeStructures as $feeStructure) {
            $comparison[] = [
                'id' => $feeStructure->id,
                'branch_name' => $feeStructure->branch->name,
                'batch_name' => $feeStructure->batch->name,
                'structure_name' => $feeStructure->structure_name,
                'base_fee' => $feeStructure->base_fee,
                'additional_fees' => $feeStructure->additional_fees,
                'total_fee' => $feeStructure->total_fee,
                'payment_frequency' => $feeStructure->payment_frequency,
                'discount_rules' => $feeStructure->discount_rules,
                'effective_period' => [
                    'from' => $feeStructure->effective_from->toDateString(),
                    'until' => $feeStructure->effective_until?->toDateString()
                ]
            ];
        }
        
        return $comparison;
    }

    /**
     * Clone fee structure to another batch
     */
    public function cloneFeeStructure(int $sourceFeeStructureId, int $targetBranchId, int $targetBatchId): FeeStructure
    {
        $sourceFeeStructure = FeeStructure::findOrFail($sourceFeeStructureId);
        
        // Validate target branch and batch
        $this->validateBranchBatchRelationship($targetBranchId, $targetBatchId);
        
        $clonedData = [
            'structure_name' => $sourceFeeStructure->structure_name . ' (Copy)',
            'base_fee' => $sourceFeeStructure->base_fee,
            'additional_fees' => $sourceFeeStructure->additional_fees,
            'discount_rules' => $sourceFeeStructure->discount_rules,
            'payment_frequency' => $sourceFeeStructure->payment_frequency,
            'effective_from' => now(),
            'status' => 'draft',
            'notes' => 'Cloned from ' . $sourceFeeStructure->structure_name
        ];
        
        return $this->createFeeStructure($targetBranchId, $targetBatchId, $clonedData);
    }

    /**
     * Validate branch and batch relationship
     */
    private function validateBranchBatchRelationship(int $branchId, int $batchId): void
    {
        $branch = Branch::find($branchId);
        if (!$branch) {
            throw new \InvalidArgumentException("Branch with ID {$branchId} not found.");
        }
        
        $batch = Batch::find($batchId);
        if (!$batch) {
            throw new \InvalidArgumentException("Batch with ID {$batchId} not found.");
        }
        
        if ($batch->branch_id !== $branchId) {
            throw new \InvalidArgumentException(
                "Batch {$batchId} does not belong to branch {$branchId}."
            );
        }
    }

    /**
     * Check for fee structure conflicts
     */
    private function checkForConflicts(int $branchId, int $batchId, $effectiveFrom, ?int $excludeId = null): void
    {
        $query = FeeStructure::where('branch_id', $branchId)
                            ->where('batch_id', $batchId)
                            ->where('status', 'active')
                            ->where(function ($q) use ($effectiveFrom) {
                                $q->where('effective_from', '<=', $effectiveFrom)
                                  ->where(function ($q2) use ($effectiveFrom) {
                                      $q2->whereNull('effective_until')
                                         ->orWhere('effective_until', '>=', $effectiveFrom);
                                  });
                            });
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        $conflictingStructure = $query->first();
        
        if ($conflictingStructure) {
            throw new ValidationException(
                "A fee structure already exists for this branch-batch combination during the specified period."
            );
        }
    }

    /**
     * Validate fee structure data
     */
    private function validateFeeStructureData(array $feeData): array
    {
        $rules = [
            'structure_name' => 'required|string|max:255',
            'base_fee' => 'required|numeric|min:0',
            'additional_fees' => 'nullable|array',
            'discount_rules' => 'nullable|array',
            'payment_frequency' => 'nullable|in:monthly,quarterly,semester,annual',
            'effective_from' => 'nullable|date',
            'effective_until' => 'nullable|date|after:effective_from',
            'status' => 'nullable|in:active,inactive,draft',
            'notes' => 'nullable|string'
        ];
        
        $validator = validator($feeData, $rules);
        
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
        
        return $validator->validated();
    }

    /**
     * Calculate total fee from components
     */
    private function calculateTotalFee(array $feeData): float
    {
        $baseFee = $feeData['base_fee'] ?? 0;
        $additionalFees = $feeData['additional_fees'] ?? [];
        
        $totalAdditional = is_array($additionalFees) ? array_sum($additionalFees) : 0;
        
        return round($baseFee + $totalAdditional, 2);
    }

    /**
     * Check if discount is applicable based on student data
     */
    private function isDiscountApplicable(string $discountType, array $studentData): bool
    {
        switch ($discountType) {
            case 'early_bird':
                return isset($studentData['is_early_enrollment']) && $studentData['is_early_enrollment'];
            case 'sibling':
                return isset($studentData['has_sibling']) && $studentData['has_sibling'];
            case 'merit':
                return isset($studentData['merit_scholarship']) && $studentData['merit_scholarship'];
            case 'referral':
                return isset($studentData['is_referral']) && $studentData['is_referral'];
            default:
                return false;
        }
    }

    /**
     * Check if fee structure is being used by active enrollments
     */
    private function checkActiveEnrollments(FeeStructure $feeStructure): int
    {
        // This would need to be implemented based on how fee structures are linked to enrollments
        // For now, returning 0 as a placeholder
        return 0;
    }

    /**
     * Get fee structure analytics
     */
    public function getFeeStructureAnalytics(int $branchId, ?int $batchId = null): array
    {
        $query = FeeStructure::where('branch_id', $branchId);
        
        if ($batchId) {
            $query->where('batch_id', $batchId);
        }
        
        $feeStructures = $query->with(['branch', 'batch'])->get();
        
        return [
            'total_structures' => $feeStructures->count(),
            'active_structures' => $feeStructures->where('status', 'active')->count(),
            'average_base_fee' => round($feeStructures->avg('base_fee'), 2),
            'highest_fee' => $feeStructures->max('total_fee'),
            'lowest_fee' => $feeStructures->min('total_fee'),
            'fee_range' => [
                'min' => $feeStructures->min('total_fee'),
                'max' => $feeStructures->max('total_fee'),
                'average' => round($feeStructures->avg('total_fee'), 2)
            ],
            'payment_frequency_distribution' => $feeStructures->groupBy('payment_frequency')
                ->map(function ($group) {
                    return $group->count();
                })->toArray()
        ];
    }
}