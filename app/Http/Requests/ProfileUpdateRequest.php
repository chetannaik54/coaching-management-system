<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        
        // Check if using enhanced profile service
        if ($this->has('use_enhanced_service') || $this->ajax()) {
            return $this->getEnhancedRules($user);
        }
        
        // Default Laravel Fortify rules
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
        ];
    }

    /**
     * Get enhanced validation rules based on user role
     */
    protected function getEnhancedRules(User $user): array
    {
        $profileService = app(ProfileService::class);
        $dynamicRules = $profileService->getValidationRules($user);
        
        // Base rules that apply to all users
        $baseRules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'phone' => ['required', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female,other'],
            'blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'address' => ['nullable', 'string', 'max:500'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            'additional_info' => ['nullable', 'string', 'max:1000'],
        ];

        // Role-specific rules
        $roleSpecificRules = $this->getRoleSpecificRules($user);
        
        // Analytics and payment rules
        $integratedRules = [
            'analytics_preferences' => ['nullable', 'array'],
            'data_sharing_consent' => ['nullable', 'boolean'],
            'performance_tracking' => ['nullable', 'in:none,basic,detailed,advanced'],
            'payment_method_preference' => ['nullable', 'in:cash,bank_transfer,upi,card,cheque'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'payment_notifications' => ['nullable', 'boolean'],
        ];

        // Merge all rules, with dynamic rules taking precedence
        return array_merge($baseRules, $roleSpecificRules, $integratedRules, $dynamicRules);
    }

    /**
     * Get role-specific validation rules
     */
    protected function getRoleSpecificRules(User $user): array
    {
        $role = $user->dashboard_role;
        
        switch ($role) {
            case 'student':
                return [
                    'emergency_contact_name' => ['required', 'string', 'max:255'],
                    'emergency_contact_phone' => ['required', 'string', 'max:20'],
                    'emergency_contact_relationship' => ['nullable', 'in:parent,guardian,sibling,relative,friend,other'],
                    'parent_name' => ['required', 'string', 'max:255'],
                    'parent_phone' => ['required', 'string', 'max:20'],
                    'parent_email' => ['nullable', 'email', 'max:255'],
                    'medical_conditions' => ['nullable', 'string', 'max:1000'],
                ];
                
            case 'teacher':
                return [
                    'emergency_contact_name' => ['required', 'string', 'max:255'],
                    'emergency_contact_phone' => ['required', 'string', 'max:20'],
                    'emergency_contact_relationship' => ['nullable', 'in:spouse,parent,sibling,relative,friend,other'],
                    'social_media_links' => ['nullable', 'array'],
                ];
                
            case 'admin':
            case 'owner':
                return [
                    'emergency_contact_name' => ['nullable', 'string', 'max:255'],
                    'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
                    'emergency_contact_relationship' => ['nullable', 'in:spouse,parent,sibling,relative,friend,other'],
                ];
                
            default:
                return [];
        }
    }

    /**
     * Get custom messages for validation errors
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Full name is required.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already in use.',
            'phone.required' => 'Phone number is required.',
            'emergency_contact_name.required' => 'Emergency contact name is required.',
            'emergency_contact_phone.required' => 'Emergency contact phone is required.',
            'parent_name.required' => 'Parent/Guardian name is required.',
            'parent_phone.required' => 'Parent/Guardian phone is required.',
            'profile_picture.image' => 'Profile picture must be an image file.',
            'profile_picture.mimes' => 'Profile picture must be a JPEG, PNG, JPG, or GIF file.',
            'profile_picture.max' => 'Profile picture must not exceed 2MB.',
            'date_of_birth.before' => 'Date of birth must be before today.',
            'gender.in' => 'Please select a valid gender option.',
            'blood_group.in' => 'Please select a valid blood group.',
            'emergency_contact_relationship.in' => 'Please select a valid relationship.',
            'performance_tracking.in' => 'Please select a valid performance tracking option.',
            'payment_method_preference.in' => 'Please select a valid payment method.',
        ];
    }

    /**
     * Get custom attribute names for validation errors
     */
    public function attributes(): array
    {
        return [
            'name' => 'full name',
            'email' => 'email address',
            'phone' => 'phone number',
            'date_of_birth' => 'date of birth',
            'blood_group' => 'blood group',
            'emergency_contact_name' => 'emergency contact name',
            'emergency_contact_phone' => 'emergency contact phone',
            'emergency_contact_relationship' => 'emergency contact relationship',
            'parent_name' => 'parent/guardian name',
            'parent_phone' => 'parent/guardian phone',
            'parent_email' => 'parent/guardian email',
            'medical_conditions' => 'medical conditions',
            'social_media_links' => 'social media links',
            'profile_picture' => 'profile picture',
            'additional_info' => 'additional information',
            'analytics_preferences' => 'analytics preferences',
            'data_sharing_consent' => 'data sharing consent',
            'performance_tracking' => 'performance tracking',
            'payment_method_preference' => 'payment method preference',
            'billing_address' => 'billing address',
            'payment_notifications' => 'payment notifications',
        ];
    }
}
