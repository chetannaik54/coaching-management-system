<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Batch;
use App\Models\Student;

class BulkEnrollmentRequest extends FormRequest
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
            'batch_id' => [
                'required',
                'exists:batches,id',
                function ($attribute, $value, $fail) {
                    $batch = Batch::find($value);
                    
                    // Check if batch is active
                    if ($batch && $batch->status !== 'active') {
                        $fail('Cannot enroll in inactive batch.');
                    }
                },
            ],
            'student_ids' => 'required|array|min:1|max:100', // Limit to 100 students per bulk operation
            'student_ids.*' => [
                'exists:students,id',
                function ($attribute, $value, $fail) {
                    $student = Student::find($value);
                    
                    // Check if student is active
                    if ($student && $student->status !== 'active') {
                        $fail("Student {$student->name} is not active.");
                    }
                },
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'batch_id.required' => 'Please select a batch.',
            'batch_id.exists' => 'Selected batch does not exist.',
            'student_ids.required' => 'Please select at least one student.',
            'student_ids.min' => 'Please select at least one student.',
            'student_ids.max' => 'Cannot enroll more than 100 students at once.',
            'student_ids.*.exists' => 'One or more selected students do not exist.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->batch_id && $this->student_ids) {
                $batch = Batch::find($this->batch_id);
                $studentCount = count($this->student_ids);
                
                // Check if batch has enough capacity for all selected students
                if ($batch && $batch->max_students) {
                    $currentEnrollments = $batch->getCurrentEnrollmentCount();
                    $availableSpots = $batch->max_students - $currentEnrollments;
                    
                    if ($studentCount > $availableSpots) {
                        $validator->errors()->add('student_ids', 
                            "Batch only has {$availableSpots} available spots, but {$studentCount} students were selected.");
                    }
                }
            }
        });
    }
}