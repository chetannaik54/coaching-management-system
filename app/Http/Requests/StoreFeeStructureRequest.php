<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\FeeStructure;

class StoreFeeStructureRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', FeeStructure::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'branch_id' => [
                'required',
                'integer',
                'exists:branches,id'
            ],
            'batch_id' => [
                'required',
                'integer',
                'exists:batches,id',
                function ($attribute, $value, $fail) {
                    $branchId = $this->input('branch_id');
                    if ($branchId) {
                        $batch = \App\Models\Batch::find($value);
                        if ($batch && $batch->branch_id != $branchId) {
                            $fail('The selected batch does not belong to the specified branch.');
                        }
                    }
                }
            ],
            'structure_name' => [
                'required',
                'string',
                'max:255',
                'min:3'
            ],
            'base_fee' => [
                'required',
                'numeric',
                'min:0',
                'max:999999.99'
            ],
            'additional_fees' => [
                'nullable',
                'array'
            ],
            'additional_fees.*' => [
                'numeric',
                'min:0',
                'max:999999.99'
            ],
            'discount_rules' => [
                'nullable',
                'array'
            ],
            'discount_rules.*' => [
                'numeric',
                'min:0',
                'max:100'
            ],
            'payment_frequency' => [
                'required',
                Rule::in(['monthly', 'quarterly', 'semester', 'annual'])
            ],
            'effective_from' => [
                'required',
                'date',
                'after_or_equal:today'
            ],
            'effective_until' => [
                'nullable',
                'date',
                'after:effective_from'
            ],
            'status' => [
                'nullable',
                Rule::in(['active', 'inactive', 'draft'])
            ],
            'notes' => [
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
            'branch_id.required' => 'Please select a branch.',
            'branch_id.exists' => 'The selected branch is invalid.',
            'batch_id.required' => 'Please select a batch.',
            'batch_id.exists' => 'The selected batch is invalid.',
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
            'effective_from.after_or_equal' => 'Effective start date cannot be in the past.',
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
            'branch_id' => 'branch',
            'batch_id' => 'batch',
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
            // Check for existing fee structure conflicts
            $this->validateUniqueConstraint($validator);
            
            // Validate total fee doesn't exceed reasonable limits
            $this->validateTotalFee($validator);
        });
    }

    /**
     * Validate unique constraint for branch-batch-effective_from combination
     */
    protected function validateUniqueConstraint($validator): void
    {
        if (!$validator->errors()->has('branch_id') && 
            !$validator->errors()->has('batch_id') && 
            !$validator->errors()->has('effective_from')) {
            
            $existingStructure = FeeStructure::where('branch_id', $this->branch_id)
                ->where('batch_id', $this->batch_id)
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
        if (!$validator->errors()->has('base_fee') && 
            !$validator->errors()->has('additional_fees')) {
            
            $baseFee = $this->base_fee ?? 0;
            $additionalFees = $this->additional_fees ?? [];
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
}
