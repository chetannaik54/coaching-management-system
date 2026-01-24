<?php

namespace App\Http\Requests;

use App\Services\DuplicatePreventionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreStudentWithDuplicateCheckRequest extends FormRequest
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
        return Auth::user()->can('create students');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'guardian_name' => ['required', 'string', 'max:255'],
            'guardian_phone' => ['required', 'string', 'max:20'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female,other'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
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
     * Check for duplicate students
     */
    protected function checkForDuplicates($validator)
    {
        $data = $this->validated();
        
        // Set branch_id if not provided (for non-owners)
        if (!isset($data['branch_id'])) {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        $duplicateCheck = $this->duplicateService->checkDuplicateStudent($data);

        if ($duplicateCheck['has_duplicates']) {
            foreach ($duplicateCheck['duplicates'] as $duplicate) {
                $validator->errors()->add($duplicate['field'], $duplicate['message']);
            }

            // Log the duplicate attempt
            $this->duplicateService->logDuplicateCheck('student', $data, $duplicateCheck);
        }
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Student name is required.',
            'phone.required' => 'Phone number is required.',
            'guardian_name.required' => 'Guardian name is required.',
            'guardian_phone.required' => 'Guardian phone number is required.',
            'email.unique' => 'This email address is already registered.',
            'date_of_birth.before' => 'Date of birth must be in the past.',
            'status.in' => 'Status must be either active or inactive.',
        ];
    }

    /**
     * Get similar students for reference
     */
    public function getSimilarStudents(): array
    {
        $data = $this->validated();
        
        if (!isset($data['branch_id'])) {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        return $this->duplicateService->findSimilarRecords('student', $data, 5)->toArray();
    }
}