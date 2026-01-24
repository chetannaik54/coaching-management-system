<?php

namespace App\Http\Requests;

use App\Services\DuplicatePreventionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreBatchWithDuplicateCheckRequest extends FormRequest
{
    protected DuplicatePreventionService $duplicateService;

    public function __construct(DuplicatePreventionService $duplicateService)
    {
        parent::__construct();
        $this->duplicateService = $duplicateService;
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::user()->can('create batches');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'teacher_id' => ['nullable', 'exists:users,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['required', 'string', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'max_students' => ['required', 'integer', 'min:1', 'max:100'],
            'fee_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive,completed'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        // Only owners can specify branch_id
        if (Auth::user()->hasRole('owner')) {
            $rules['branch_id'] = ['required', 'exists:branches,id'];
        }

        return $rules;
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $this->checkForDuplicates($validator);
        });
    }

    /**
     * Check for duplicate batches and conflicts
     */
    protected function checkForDuplicates($validator)
    {
        $data = $this->validated();
        
        // Set branch_id if not provided (for non-owners)
        if (!isset($data['branch_id'])) {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        $duplicateCheck = $this->duplicateService->checkDuplicateBatch($data);

        if ($duplicateCheck['has_duplicates']) {
            foreach ($duplicateCheck['duplicates'] as $duplicate) {
                switch ($duplicate['type']) {
                    case 'name':
                        $validator->errors()->add('name', $duplicate['message']);
                        break;
                    case 'teacher_schedule_conflict':
                        $validator->errors()->add('teacher_id', $duplicate['message']);
                        break;
                    case 'room_schedule_conflict':
                        $validator->errors()->add('room', $duplicate['message']);
                        break;
                    default:
                        $validator->errors()->add('general', $duplicate['message']);
                        break;
                }
            }

            // Log the duplicate attempt
            $this->duplicateService->logDuplicateCheck('batch', $data, $duplicateCheck);
        }
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Batch name is required.',
            'start_time.required' => 'Start time is required.',
            'end_time.required' => 'End time is required.',
            'end_time.after' => 'End time must be after start time.',
            'days_of_week.required' => 'At least one day of the week must be selected.',
            'days_of_week.min' => 'At least one day of the week must be selected.',
            'start_date.required' => 'Start date is required.',
            'start_date.after_or_equal' => 'Start date must be today or in the future.',
            'end_date.after' => 'End date must be after start date.',
            'max_students.required' => 'Maximum students is required.',
            'max_students.min' => 'Maximum students must be at least 1.',
            'max_students.max' => 'Maximum students cannot exceed 100.',
            'teacher_id.exists' => 'Selected teacher does not exist.',
        ];
    }

    /**
     * Get conflicting batches for reference
     */
    public function getConflictingBatches(): array
    {
        $data = $this->validated();
        
        if (!isset($data['branch_id'])) {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        $duplicateCheck = $this->duplicateService->checkDuplicateBatch($data);
        
        return $duplicateCheck['duplicates'] ?? [];
    }
}