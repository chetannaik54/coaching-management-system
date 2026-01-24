<?php

namespace App\Services;

use App\Contracts\ProfileManagerInterface;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileService extends BaseService implements ProfileManagerInterface
{
    /**
     * Cache prefix for profile service
     */
    protected string $cachePrefix = 'profile';

    /**
     * Cache TTL for profile data (30 minutes)
     */
    protected int $cacheTtl = 1800;

    /**
     * Get profile fields based on user role
     *
     * @param User $user
     * @return array
     */
    public function getProfileFields(User $user): array
    {
        return $this->executeWithLogging(function () use ($user) {
            $cacheKey = "fields:{$user->id}:{$user->dashboard_role}";
            
            return $this->getCachedData($cacheKey, function () use ($user) {
                $role = $user->dashboard_role;
                $profile = $user->profile;
                
                // Base fields available to all users
                $baseFields = [
                    'personal_info' => [
                        'name' => [
                            'label' => 'Full Name',
                            'type' => 'text',
                            'value' => $user->name,
                            'required' => true,
                            'readonly' => false,
                            'validation' => 'required|string|max:255'
                        ],
                        'email' => [
                            'label' => 'Email Address',
                            'type' => 'email',
                            'value' => $user->email,
                            'required' => true,
                            'readonly' => true, // Email changes require admin approval
                            'validation' => 'required|email|unique:users,email,' . $user->id
                        ],
                        'phone' => [
                            'label' => 'Phone Number',
                            'type' => 'tel',
                            'value' => $profile?->phone ?? $user->phone,
                            'required' => true,
                            'readonly' => false,
                            'validation' => 'required|string|max:20'
                        ],
                        'date_of_birth' => [
                            'label' => 'Date of Birth',
                            'type' => 'date',
                            'value' => $profile?->date_of_birth?->format('Y-m-d'),
                            'required' => false,
                            'readonly' => false,
                            'validation' => 'nullable|date|before:today'
                        ],
                        'gender' => [
                            'label' => 'Gender',
                            'type' => 'select',
                            'value' => $profile?->gender,
                            'required' => false,
                            'readonly' => false,
                            'options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'],
                            'validation' => 'nullable|in:male,female,other'
                        ],
                        'blood_group' => [
                            'label' => 'Blood Group',
                            'type' => 'select',
                            'value' => $profile?->blood_group,
                            'required' => false,
                            'readonly' => false,
                            'options' => [
                                'A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-',
                                'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-'
                            ],
                            'validation' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-'
                        ]
                    ],
                    'contact_info' => [
                        'address' => [
                            'label' => 'Address',
                            'type' => 'textarea',
                            'value' => $profile?->address,
                            'required' => false,
                            'readonly' => false,
                            'validation' => 'nullable|string|max:500'
                        ]
                    ],
                    'additional_info' => [
                        'profile_picture' => [
                            'label' => 'Profile Picture',
                            'type' => 'file',
                            'value' => $profile?->profile_picture,
                            'required' => false,
                            'readonly' => false,
                            'validation' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
                        ],
                        'additional_info' => [
                            'label' => 'Additional Information',
                            'type' => 'textarea',
                            'value' => $profile?->additional_info,
                            'required' => false,
                            'readonly' => false,
                            'validation' => 'nullable|string|max:1000'
                        ]
                    ]
                ];

                // Add role-specific fields
                $roleSpecificFields = $this->getRoleSpecificFields($user, $profile);
                
                return array_merge_recursive($baseFields, $roleSpecificFields);
            });
        }, 'getProfileFields');
    }

    /**
     * Get role-specific profile fields
     *
     * @param User $user
     * @param UserProfile|null $profile
     * @return array
     */
    protected function getRoleSpecificFields(User $user, ?UserProfile $profile): array
    {
        $role = $user->dashboard_role;
        
        switch ($role) {
            case 'student':
                return $this->getStudentSpecificFields($profile);
            case 'teacher':
                return $this->getTeacherSpecificFields($profile);
            case 'admin':
            case 'owner':
                return $this->getAdminSpecificFields($profile);
            default:
                return [];
        }
    }

    /**
     * Get student-specific profile fields
     *
     * @param UserProfile|null $profile
     * @return array
     */
    protected function getStudentSpecificFields(?UserProfile $profile): array
    {
        return [
            'emergency_contacts' => [
                'emergency_contact_name' => [
                    'label' => 'Emergency Contact Name',
                    'type' => 'text',
                    'value' => $profile?->emergency_contact_name,
                    'required' => true,
                    'readonly' => false,
                    'validation' => 'required|string|max:255'
                ],
                'emergency_contact_phone' => [
                    'label' => 'Emergency Contact Phone',
                    'type' => 'tel',
                    'value' => $profile?->emergency_contact_phone,
                    'required' => true,
                    'readonly' => false,
                    'validation' => 'required|string|max:20'
                ],
                'emergency_contact_relationship' => [
                    'label' => 'Relationship',
                    'type' => 'select',
                    'value' => $profile?->emergency_contact_relationship,
                    'required' => false,
                    'readonly' => false,
                    'options' => [
                        'parent' => 'Parent',
                        'guardian' => 'Guardian',
                        'sibling' => 'Sibling',
                        'relative' => 'Relative',
                        'friend' => 'Friend',
                        'other' => 'Other'
                    ],
                    'validation' => 'nullable|in:parent,guardian,sibling,relative,friend,other'
                ]
            ],
            'parent_info' => [
                'parent_name' => [
                    'label' => 'Parent/Guardian Name',
                    'type' => 'text',
                    'value' => $profile?->parent_name,
                    'required' => true,
                    'readonly' => false,
                    'validation' => 'required|string|max:255'
                ],
                'parent_phone' => [
                    'label' => 'Parent/Guardian Phone',
                    'type' => 'tel',
                    'value' => $profile?->parent_phone,
                    'required' => true,
                    'readonly' => false,
                    'validation' => 'required|string|max:20'
                ],
                'parent_email' => [
                    'label' => 'Parent/Guardian Email',
                    'type' => 'email',
                    'value' => $profile?->parent_email,
                    'required' => false,
                    'readonly' => false,
                    'validation' => 'nullable|email|max:255'
                ]
            ],
            'medical_info' => [
                'medical_conditions' => [
                    'label' => 'Medical Conditions',
                    'type' => 'textarea',
                    'value' => is_array($profile?->medical_conditions) ? 
                        implode(', ', $profile->medical_conditions) : $profile?->medical_conditions,
                    'required' => false,
                    'readonly' => false,
                    'validation' => 'nullable|string|max:1000',
                    'help' => 'List any medical conditions, allergies, or special requirements'
                ]
            ]
        ];
    }

    /**
     * Get teacher-specific profile fields
     *
     * @param UserProfile|null $profile
     * @return array
     */
    protected function getTeacherSpecificFields(?UserProfile $profile): array
    {
        return [
            'emergency_contacts' => [
                'emergency_contact_name' => [
                    'label' => 'Emergency Contact Name',
                    'type' => 'text',
                    'value' => $profile?->emergency_contact_name,
                    'required' => true,
                    'readonly' => false,
                    'validation' => 'required|string|max:255'
                ],
                'emergency_contact_phone' => [
                    'label' => 'Emergency Contact Phone',
                    'type' => 'tel',
                    'value' => $profile?->emergency_contact_phone,
                    'required' => true,
                    'readonly' => false,
                    'validation' => 'required|string|max:20'
                ],
                'emergency_contact_relationship' => [
                    'label' => 'Relationship',
                    'type' => 'select',
                    'value' => $profile?->emergency_contact_relationship,
                    'required' => false,
                    'readonly' => false,
                    'options' => [
                        'spouse' => 'Spouse',
                        'parent' => 'Parent',
                        'sibling' => 'Sibling',
                        'relative' => 'Relative',
                        'friend' => 'Friend',
                        'other' => 'Other'
                    ],
                    'validation' => 'nullable|in:spouse,parent,sibling,relative,friend,other'
                ]
            ],
            'professional_info' => [
                'social_media_links' => [
                    'label' => 'Professional Social Media',
                    'type' => 'json',
                    'value' => $profile?->social_media_links,
                    'required' => false,
                    'readonly' => false,
                    'validation' => 'nullable|array',
                    'help' => 'LinkedIn, professional website, etc.'
                ]
            ]
        ];
    }

    /**
     * Get admin-specific profile fields
     *
     * @param UserProfile|null $profile
     * @return array
     */
    protected function getAdminSpecificFields(?UserProfile $profile): array
    {
        return [
            'emergency_contacts' => [
                'emergency_contact_name' => [
                    'label' => 'Emergency Contact Name',
                    'type' => 'text',
                    'value' => $profile?->emergency_contact_name,
                    'required' => false,
                    'readonly' => false,
                    'validation' => 'nullable|string|max:255'
                ],
                'emergency_contact_phone' => [
                    'label' => 'Emergency Contact Phone',
                    'type' => 'tel',
                    'value' => $profile?->emergency_contact_phone,
                    'required' => false,
                    'readonly' => false,
                    'validation' => 'nullable|string|max:20'
                ],
                'emergency_contact_relationship' => [
                    'label' => 'Relationship',
                    'type' => 'select',
                    'value' => $profile?->emergency_contact_relationship,
                    'required' => false,
                    'readonly' => false,
                    'options' => [
                        'spouse' => 'Spouse',
                        'parent' => 'Parent',
                        'sibling' => 'Sibling',
                        'relative' => 'Relative',
                        'friend' => 'Friend',
                        'other' => 'Other'
                    ],
                    'validation' => 'nullable|in:spouse,parent,sibling,relative,friend,other'
                ]
            ]
        ];
    }

    /**
     * Update user profile with validation
     *
     * @param User $user
     * @param array $data
     * @return bool
     */
    public function updateProfile(User $user, array $data): bool
    {
        return $this->executeWithLogging(function () use ($user, $data) {
            DB::beginTransaction();
            
            try {
                // Separate user data from profile data
                $userData = $this->extractUserData($data);
                $profileData = $this->extractProfileData($user, $data);
                
                // Validate the data after transformation
                $this->validateProfileData($user, array_merge($userData, $profileData));
                
                // Update user data if present
                if (!empty($userData)) {
                    $user->update($userData);
                }
                
                // Update or create profile data
                if (!empty($profileData)) {
                    UserProfile::updateOrCreateForUser($user, $profileData);
                    // Refresh user to get updated profile
                    $user->load('profile');
                }
                
                // Clear cache for this user
                $this->clearUserCache($user);
                
                DB::commit();
                
                $this->logInfo("Profile updated successfully", [
                    'user_id' => $user->id,
                    'role' => $user->dashboard_role
                ]);
                
                return true;
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->logError("Failed to update profile", [
                    'user_id' => $user->id,
                    'error' => $e->getMessage()
                ]);
                throw $e;
            }
        }, 'updateProfile');
    }

    /**
     * Get emergency contacts for a user (primarily students)
     *
     * @param User $user
     * @return Collection
     */
    public function getEmergencyContacts(User $user): Collection
    {
        return $this->executeWithLogging(function () use ($user) {
            $cacheKey = "emergency_contacts:{$user->id}";
            
            $contacts = $this->getCachedData($cacheKey, function () use ($user) {
                $contacts = collect();
                $profile = $user->profile;
                
                if (!$profile) {
                    return $contacts;
                }
                
                // Primary emergency contact
                if ($profile->hasEmergencyContact()) {
                    $contacts->push([
                        'type' => 'emergency',
                        'name' => $profile->emergency_contact_name,
                        'phone' => $profile->emergency_contact_phone,
                        'relationship' => $profile->emergency_contact_relationship ?? 'Emergency Contact',
                        'priority' => 1
                    ]);
                }
                
                // Parent/Guardian contact (for students)
                if ($user->isStudent() && $profile->hasParentInfo()) {
                    $contacts->push([
                        'type' => 'parent',
                        'name' => $profile->parent_name,
                        'phone' => $profile->parent_phone,
                        'email' => $profile->parent_email,
                        'relationship' => 'Parent/Guardian',
                        'priority' => 2
                    ]);
                }
                
                return $contacts->sortBy('priority');
            });
            
            // Convert to Eloquent Collection to match interface
            return new Collection($contacts->toArray());
        }, 'getEmergencyContacts');
    }

    /**
     * Update emergency contact information
     *
     * @param User $user
     * @param array $contactData
     * @return bool
     */
    public function updateEmergencyContacts(User $user, array $contactData): bool
    {
        return $this->executeWithLogging(function () use ($user, $contactData) {
            // Validate emergency contact data
            $validator = Validator::make($contactData, [
                'emergency_contact_name' => 'required|string|max:255',
                'emergency_contact_phone' => 'required|string|max:20',
                'emergency_contact_relationship' => 'nullable|string|in:parent,guardian,sibling,relative,friend,spouse,other',
                'parent_name' => 'nullable|string|max:255',
                'parent_phone' => 'nullable|string|max:20',
                'parent_email' => 'nullable|email|max:255'
            ]);
            
            if ($validator->fails()) {
                throw new ValidationException($validator);
            }
            
            // Update profile with emergency contact data
            UserProfile::updateOrCreateForUser($user, $contactData);
            
            // Clear cache
            $this->clearUserCache($user);
            
            $this->logInfo("Emergency contacts updated", [
                'user_id' => $user->id
            ]);
            
            return true;
        }, 'updateEmergencyContacts');
    }

    /**
     * Get validation rules for profile fields based on user role
     *
     * @param User $user
     * @return array
     */
    public function getValidationRules(User $user): array
    {
        return $this->executeWithLogging(function () use ($user) {
            $fields = $this->getProfileFields($user);
            $rules = [];
            
            foreach ($fields as $section => $sectionFields) {
                foreach ($sectionFields as $fieldName => $fieldConfig) {
                    if (isset($fieldConfig['validation'])) {
                        $rules[$fieldName] = $fieldConfig['validation'];
                    }
                }
            }
            
            return $rules;
        }, 'getValidationRules');
    }

    /**
     * Validate profile data based on user role
     *
     * @param User $user
     * @param array $data
     * @throws ValidationException
     */
    protected function validateProfileData(User $user, array $data): void
    {
        $rules = $this->getValidationRules($user);
        
        // Filter rules to only include fields present in data
        $applicableRules = array_intersect_key($rules, $data);
        
        // Adjust validation rules for transformed data
        if (isset($applicableRules['medical_conditions']) && isset($data['medical_conditions']) && is_array($data['medical_conditions'])) {
            $applicableRules['medical_conditions'] = 'nullable|array';
        }
        
        if (isset($applicableRules['social_media_links']) && isset($data['social_media_links']) && is_array($data['social_media_links'])) {
            $applicableRules['social_media_links'] = 'nullable|array';
        }
        
        $validator = Validator::make($data, $applicableRules);
        
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    /**
     * Extract user-specific data from profile update data
     *
     * @param array $data
     * @return array
     */
    protected function extractUserData(array $data): array
    {
        $userFields = ['name', 'email', 'phone'];
        
        return array_intersect_key($data, array_flip($userFields));
    }

    /**
     * Extract profile-specific data from update data
     *
     * @param User $user
     * @param array $data
     * @return array
     */
    protected function extractProfileData(User $user, array $data): array
    {
        $profile = $user->profile ?? new UserProfile();
        $allowedFields = $profile->getFieldsForRole($user->dashboard_role);
        
        // Filter data to only include allowed fields for the user's role
        $profileData = array_intersect_key($data, array_flip($allowedFields));
        
        // Handle special field transformations
        if (isset($profileData['medical_conditions']) && is_string($profileData['medical_conditions'])) {
            // Convert comma-separated string to array
            $profileData['medical_conditions'] = array_filter(
                array_map('trim', explode(',', $profileData['medical_conditions']))
            );
        }
        
        if (isset($profileData['social_media_links'])) {
            if (is_string($profileData['social_media_links'])) {
                // Handle JSON string input
                $decoded = json_decode($profileData['social_media_links'], true);
                $profileData['social_media_links'] = is_array($decoded) ? $decoded : [];
            } elseif (!is_array($profileData['social_media_links'])) {
                // If it's not a string or array, set to empty array
                $profileData['social_media_links'] = [];
            }
        }
        
        return $profileData;
    }

    /**
     * Clear cache for a specific user
     *
     * @param User $user
     */
    protected function clearUserCache(User $user): void
    {
        $this->clearCache("fields:{$user->id}:{$user->dashboard_role}");
        $this->clearCache("emergency_contacts:{$user->id}");
    }
}