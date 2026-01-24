<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'address',
        'phone',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
        'parent_name',
        'parent_phone',
        'parent_email',
        'date_of_birth',
        'gender',
        'blood_group',
        'medical_conditions',
        'additional_info',
        'profile_picture',
        'social_media_links',
        // Analytics fields
        'analytics_preferences',
        'data_sharing_consent',
        'performance_tracking',
        // Payment fields
        'payment_method_preference',
        'billing_address',
        'payment_notifications',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'social_media_links' => 'array',
        'medical_conditions' => 'array',
        'analytics_preferences' => 'array',
        'data_sharing_consent' => 'boolean',
        'payment_notifications' => 'boolean',
    ];

    // Global scope for branch isolation
    protected static function booted()
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            $user = auth()->user();
            if ($user && !$user->hasRole('owner')) {
                $builder->whereHas('user', function ($query) use ($user) {
                    $query->where('branch_id', $user->branch_id);
                });
            }
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeWithEmergencyContact($query)
    {
        return $query->whereNotNull('emergency_contact_name')
                    ->whereNotNull('emergency_contact_phone');
    }

    public function scopeWithParentInfo($query)
    {
        return $query->whereNotNull('parent_name')
                    ->whereNotNull('parent_phone');
    }

    public function scopeByGender($query, $gender)
    {
        return $query->where('gender', $gender);
    }

    public function scopeByBloodGroup($query, $bloodGroup)
    {
        return $query->where('blood_group', $bloodGroup);
    }

    // Helper methods
    public function hasEmergencyContact()
    {
        return !empty($this->emergency_contact_name) && !empty($this->emergency_contact_phone);
    }

    public function hasParentInfo()
    {
        return !empty($this->parent_name) && !empty($this->parent_phone);
    }

    public function hasMedicalConditions()
    {
        return !empty($this->medical_conditions) && is_array($this->medical_conditions) && count($this->medical_conditions) > 0;
    }

    public function getAge()
    {
        return $this->date_of_birth ? $this->date_of_birth->age : null;
    }

    public function getFormattedAddress()
    {
        return $this->address ? nl2br(e($this->address)) : null;
    }

    public function getProfilePictureUrl()
    {
        if ($this->profile_picture) {
            return asset('storage/' . $this->profile_picture);
        }
        
        // Return default avatar based on gender
        $defaultAvatar = match($this->gender) {
            'female' => 'images/default-female-avatar.png',
            'male' => 'images/default-male-avatar.png',
            default => 'images/default-avatar.png'
        };
        
        return asset($defaultAvatar);
    }

    public function getSocialMediaLinks()
    {
        return is_array($this->social_media_links) ? $this->social_media_links : [];
    }

    public function getMedicalConditionsList()
    {
        return is_array($this->medical_conditions) ? $this->medical_conditions : [];
    }

    /**
     * Get profile fields based on user role
     */
    public function getFieldsForRole($role)
    {
        $baseFields = [
            'address',
            'phone',
            'date_of_birth',
            'gender',
            'blood_group',
            'profile_picture',
            'additional_info'
        ];

        $studentFields = [
            'emergency_contact_name',
            'emergency_contact_phone',
            'emergency_contact_relationship',
            'parent_name',
            'parent_phone',
            'parent_email',
            'medical_conditions'
        ];

        $teacherFields = [
            'emergency_contact_name',
            'emergency_contact_phone',
            'emergency_contact_relationship',
            'social_media_links'
        ];

        $analyticsFields = [
            'analytics_preferences',
            'data_sharing_consent',
            'performance_tracking'
        ];

        $paymentFields = [
            'payment_method_preference',
            'billing_address',
            'payment_notifications'
        ];

        switch ($role) {
            case 'student':
                return array_merge($baseFields, $studentFields, $analyticsFields, $paymentFields);
            case 'teacher':
                return array_merge($baseFields, $teacherFields, $analyticsFields);
            case 'admin':
            case 'owner':
                return array_merge($baseFields, $teacherFields, $analyticsFields, $paymentFields);
            default:
                return $baseFields;
        }
    }

    /**
     * Get required fields based on user role
     */
    public function getRequiredFieldsForRole($role)
    {
        $baseRequired = ['phone'];

        switch ($role) {
            case 'student':
                return array_merge($baseRequired, [
                    'emergency_contact_name',
                    'emergency_contact_phone',
                    'parent_name',
                    'parent_phone'
                ]);
            case 'teacher':
                return array_merge($baseRequired, [
                    'emergency_contact_name',
                    'emergency_contact_phone'
                ]);
            default:
                return $baseRequired;
        }
    }

    /**
     * Create or update profile for a user
     */
    public static function updateOrCreateForUser(User $user, array $data)
    {
        return static::updateOrCreate(
            ['user_id' => $user->id],
            $data
        );
    }
}