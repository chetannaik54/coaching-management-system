<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface ProfileManagerInterface
{
    /**
     * Get profile fields based on user role
     *
     * @param User $user
     * @return array
     */
    public function getProfileFields(User $user): array;

    /**
     * Update user profile with validation
     *
     * @param User $user
     * @param array $data
     * @return bool
     */
    public function updateProfile(User $user, array $data): bool;

    /**
     * Get emergency contacts for a user (primarily students)
     *
     * @param User $user
     * @return Collection
     */
    public function getEmergencyContacts(User $user): Collection;

    /**
     * Update emergency contact information
     *
     * @param User $user
     * @param array $contactData
     * @return bool
     */
    public function updateEmergencyContacts(User $user, array $contactData): bool;

    /**
     * Get validation rules for profile fields based on user role
     *
     * @param User $user
     * @return array
     */
    public function getValidationRules(User $user): array;
}