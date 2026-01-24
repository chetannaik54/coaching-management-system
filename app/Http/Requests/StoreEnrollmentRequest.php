<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Enrollment;
use App\Models\Batch;

class StoreEnrollmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('enrollments.create');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'exists:students,id',
                function ($attribute, $value, $fail) {
                    // Check if student is already enrolled in this batch
                    $existing = Enrollment::where('student_id', $value)
                        ->where('batch_id', $this->batch_id)
                        ->where('status', 'active')
                        ->first();
                    
                    if ($existing) {
                        $fail('Student is already enrolled in this batch.');
                    }
                },
            ],
            'batch_id' => [
                'required',
                'exists:batches,id',
                function ($attribute, $value, $fail) {
                    $batch = Batch::find($value);
                    
                    // Check if batch is active
                    if ($batch && $batch->status !== 'active') {
                        $fail('Cannot enroll in inactive batch.');
                    }
                    
                    // Check batch capacity
                    if ($batch && $batch->max_students) {
                        $currentEnrollments = $batch->getCurrentEnrollmentCount();
                        if ($currentEnrollments >= $batch->max_students) {
                            $fail('Batch is at full capacity.');
                        }
                    }
                },
            ],
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Please select a student.',
            'student_id.exists' => 'Selected student does not exist.',
            'batch_id.required' => 'Please select a batch.',
            'batch_id.exists' => 'Selected batch does not exist.',
            'notes.max' => 'Notes cannot exceed 1000 characters.',
        ];
    }
}