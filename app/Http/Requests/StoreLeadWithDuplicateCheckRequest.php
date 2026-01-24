<?php

namespace App\Http\Requests;

use App\Services\DuplicatePreventionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreLeadWithDuplicateCheckRequest extends FormRequest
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
        return Auth::user()->can('create leads');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'source' => ['required', 'in:call,walk-in,advertisement,referral,website,social-media'],
            'interested_program' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:new,contacted,interested,converted,lost'],
            'follow_up_notes' => ['nullable', 'string', 'max:1000'],
            'next_follow_up_at' => ['nullable', 'date', 'after:now'],
            'assigned_to' => ['nullable', 'exists:users,id'],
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
     * Check for duplicate leads
     */
    protected function checkForDuplicates($validator)
    {
        $data = $this->validated();
        
        // Set branch_id if not provided (for non-owners)
        if (!isset($data['branch_id'])) {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        $duplicateCheck = $this->duplicateService->checkDuplicateLead($data);

        if ($duplicateCheck['has_duplicates']) {
            foreach ($duplicateCheck['duplicates'] as $duplicate) {
                switch ($duplicate['type']) {
                    case 'phone':
                        $validator->errors()->add('phone', $duplicate['message']);
                        break;
                    case 'email':
                        $validator->errors()->add('email', $duplicate['message']);
                        break;
                    case 'already_student':
                        $validator->errors()->add('phone', $duplicate['message']);
                        break;
                    default:
                        $validator->errors()->add('general', $duplicate['message']);
                        break;
                }
            }

            // Log the duplicate attempt
            $this->duplicateService->logDuplicateCheck('lead', $data, $duplicateCheck);
        }
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Lead name is required.',
            'phone.required' => 'Phone number is required.',
            'source.required' => 'Lead source is required.',
            'source.in' => 'Invalid lead source selected.',
            'status.required' => 'Lead status is required.',
            'status.in' => 'Invalid lead status selected.',
            'next_follow_up_at.after' => 'Follow-up date must be in the future.',
            'assigned_to.exists' => 'Selected user does not exist.',
        ];
    }

    /**
     * Get similar leads for reference
     */
    public function getSimilarLeads(): array
    {
        $data = $this->validated();
        
        if (!isset($data['branch_id'])) {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        return $this->duplicateService->findSimilarRecords('lead', $data, 5)->toArray();
    }

    /**
     * Get existing student if lead is already converted
     */
    public function getExistingStudent(): ?array
    {
        $data = $this->validated();
        
        if (!isset($data['branch_id'])) {
            $data['branch_id'] = Auth::user()->branch_id;
        }

        $duplicateCheck = $this->duplicateService->checkDuplicateLead($data);
        
        foreach ($duplicateCheck['duplicates'] as $duplicate) {
            if ($duplicate['type'] === 'already_student') {
                return [
                    'student' => $duplicate['existing_record'],
                    'message' => $duplicate['message']
                ];
            }
        }

        return null;
    }
}