<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\FeeStructure;

class UpdateFeeStructureRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $feeStructure = $this->route('fee_structure');
        return $this->user()->can('update', $feeStructure);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'structure_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'min:3'
            ],
            'base_fee' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:999999.99'
            ],
            'additional_fees' => [
                'sometimes',
                'nullable',
                'array'
            ],
            'additional_fees.*' => [
                'numeric',
                'min:0',
                'max:999999.99'
            ],
            'discount_rules' => [
                'sometimes',
                'nullable',
                'array'
            ],
            'discount_rules.*' => [
                'numeric',
                'min:0',
                'max:100'
            ],
            'payment_frequency' => [
                'sometimes',
                'required',
                Rule::in(['monthly', 'quarterly', 'semester', 'annual'])
            ],
            'effective_from' => [
                'sometimes',
                'required',
                'date'
            ],
            'effective_until' => [
                'sometimes',
                'nullable',
                'date',
                'after:effective_from'
            ],
            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive', 'draft'])
            ],
            'notes' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000'
            ]
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'structure_name.required' => 'Fee structure name is required.',
            'structure_name.min' => 'Fee structure name must be at least 3 characters.',
            'base_fee.required' => 'Base fee amount is required.',
            'base_fee.numeric' => 'Base fee must be a valid number.',
            'base_fee.min' => 'Base fee cannot be negative.',
            'base_fee.max' => 'Base fee amount is too large.',
            'additional_fees.array' => 'Additional fees must be provided as a list.',
            'additional_fees.*.numeric' => 'Each additional fee must be a valid number.',
            'additional_fees.*.min' => 'Additional fees cannot be negative.',
            'discount_rules.array' => 'Discount rules must be provided as a list.',
            'discount_rules.*.numeric' => 'Each discount percentage must be a valid number.',
            'discount_rules.*.min' => 'Discount percentage cannot be negative.',
            'discount_rules.*.max' => 'Discount percentage cannot exceed 100%.',
            'payment_frequency.required' => 'Payment frequency is required.',
            'payment_frequency.in' => 'Invalid payment frequency selected.',
            'effective_from.required' => 'Effective start date is required.',
            'effective_from.date' => 'Effective start date must be a valid date.',
            'effective_until.date' => 'Effective end date must be a valid date.',
            'effective_until.after' => 'Effective end date must be after the start date.',
            'status.in' => 'Invalid status selected.',
            'notes.max' => 'Notes cannot exceed 1000 characters.'
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'structure_name' => 'fee structure name',
            'base_fee' => 'base fee',
            'additional_fees' => 'additional fees',
            'discount_rules' => 'discount rules',
            'payment_frequency' => 'payment frequency',
            'effective_from' => 'effective start date',
            'effective_until' => 'effective end date'
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert string numbers to proper numeric values
        if ($this->has('base_fee')) {
            $this->merge([
                'base_fee' => (float) str_replace(',', '', $this->base_fee)
            ]);
        }

        // Process additional fees
        if ($this->has('additional_fees') && is_array($this->additional_fees)) {
            $processedFees = [];
            foreach ($this->additional_fees as $key => $value) {
                if (!empty($value)) {
                    $processedFees[$key] = (float) str_replace(',', '', $value);
                }
            }
            $this->merge(['additional_fees' => $processedFees]);
        }

        // Process discount rules
        if ($this->has('discount_rules') && is_array($this->discount_rules)) {
            $processedDiscounts = [];
            foreach ($this->discount_rules as $key => $value) {
                if (!empty($value)) {
                    $processedDiscounts[$key] = (float) str_replace(',', '', $value);
                }
            }
            $this->merge(['discount_rules' => $processedDiscounts]);
        }
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Check for existing fee structure conflicts if effective dates are changing
            $this->validateUniqueConstraintForUpdate($validator);
            
            // Validate total fee doesn't exceed reasonable limits
            $this->validateTotalFee($validator);
            
            // Validate that active fee structures can't have past effective dates
            $this->validateActiveStructureDates($validator);
        });
    }

    /**
     * Validate unique constraint for updates
     */
    protected function validateUniqueConstraintForUpdate($validator): void
    {
        if ($this->has('effective_from') && 
            !$validator->errors()->has('effective_from')) {
            
            $feeStructure = $this->route('fee_structure');
            
            $existingStructure = FeeStructure::where('branch_id', $feeStructure->branch_id)
                ->where('batch_id', $feeStructure->batch_id)
                ->where('id', '!=', $feeStructure->id)
                ->where('status', 'active')
                ->where(function ($query) {
                    $effectiveFrom = $this->effective_from;
                    $query->where('effective_from', '<=', $effectiveFrom)
                          ->where(function ($q) use ($effectiveFrom) {
                              $q->whereNull('effective_until')
                                ->orWhere('effective_until', '>=', $effectiveFrom);
                          });
                })
                ->first();

            if ($existingStructure) {
                $validator->errors()->add(
                    'effective_from',
                    'A fee structure already exists for this branch-batch combination during the specified period.'
                );
            }
        }
    }

    /**
     * Validate that total fee is reasonable
     */
    protected function validateTotalFee($validator): void
    {
        if ($this->has('base_fee') || $this->has('additional_fees')) {
            $feeStructure = $this->route('fee_structure');
            
            $baseFee = $this->base_fee ?? $feeStructure->base_fee;
            $additionalFees = $this->additional_fees ?? $feeStructure->additional_fees ?? [];
            $totalFee = $baseFee + array_sum($additionalFees);

            if ($totalFee > 1000000) {
                $validator->errors()->add(
                    'base_fee',
                    'The total fee amount (base fee + additional fees) exceeds the maximum allowed limit.'
                );
            }

            if ($totalFee <= 0) {
                $validator->errors()->add(
                    'base_fee',
                    'The total fee amount must be greater than zero.'
                );
            }
        }
    }

    /**
     * Validate active structure date constraints
     */
    protected function validateActiveStructureDates($validator): void
    {
        if ($this->has('status') && $this->status === 'active' && 
            $this->has('effective_from') && 
            !$validator->errors()->has('effective_from')) {
            
            $effectiveFrom = \Carbon\Carbon::parse($this->effective_from);
            
            if ($effectiveFrom->isPast()) {
                $validator->errors()->add(
                    'effective_from',
                    'Active fee structures cannot have effective dates in the past.'
                );
            }
        }
    }
}
