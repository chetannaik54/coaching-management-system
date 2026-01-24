<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;

class ProfileRepository extends BaseRepository
{
    /**
     * Create a new repository instance
     */
    public function __construct(UserProfile $model)
    {
        parent::__construct($model);
    }

    /**
     * Find profile by user ID
     *
     * @param int $userId
     * @return UserProfile|null
     */
    public function findByUserId(int $userId): ?UserProfile
    {
        return $this->model->where('user_id', $userId)->first();
    }

    /**
     * Find profile by user ID or fail
     *
     * @param int $userId
     * @return UserProfile
     */
    public function findByUserIdOrFail(int $userId): UserProfile
    {
        return $this->model->where('user_id', $userId)->firstOrFail();
    }

    /**
     * Create or update profile for a user
     *
     * @param User $user
     * @param array $data
     * @return UserProfile
     */
    public function updateOrCreateForUser(User $user, array $data): UserProfile
    {
        return $this->model->updateOrCreate(
            ['user_id' => $user->id],
            $data
        );
    }

    /**
     * Get profiles with emergency contacts
     *
     * @return Collection
     */
    public function getProfilesWithEmergencyContacts(): Collection
    {
        return $this->model->withEmergencyContact()
            ->with('user')
            ->get();
    }

    /**
     * Get profiles with parent information (students)
     *
     * @return Collection
     */
    public function getProfilesWithParentInfo(): Collection
    {
        return $this->model->withParentInfo()
            ->with('user')
            ->get();
    }

    /**
     * Get profiles by role
     *
     * @param string $role
     * @return Collection
     */
    public function getProfilesByRole(string $role): Collection
    {
        return $this->model->whereHas('user', function (Builder $query) use ($role) {
            $query->role($role);
        })->with('user')->get();
    }

    /**
     * Get profiles by gender
     *
     * @param string $gender
     * @return Collection
     */
    public function getProfilesByGender(string $gender): Collection
    {
        return $this->model->byGender($gender)
            ->with('user')
            ->get();
    }

    /**
     * Get profiles by blood group
     *
     * @param string $bloodGroup
     * @return Collection
     */
    public function getProfilesByBloodGroup(string $bloodGroup): Collection
    {
        return $this->model->byBloodGroup($bloodGroup)
            ->with('user')
            ->get();
    }

    /**
     * Get profiles with medical conditions
     *
     * @return Collection
     */
    public function getProfilesWithMedicalConditions(): Collection
    {
        return $this->model->whereNotNull('medical_conditions')
            ->where(function (Builder $query) {
                $query->where('medical_conditions', '!=', '[]')
                      ->where('medical_conditions', '!=', '');
            })
            ->with('user')
            ->get();
    }

    /**
     * Get incomplete profiles by role
     *
     * @param string $role
     * @return Collection
     */
    public function getIncompleteProfilesByRole(string $role): Collection
    {
        return $this->model->whereHas('user', function (Builder $query) use ($role) {
            $query->role($role);
        })
        ->where(function (Builder $query) use ($role) {
            switch ($role) {
                case 'student':
                    $query->whereNull('emergency_contact_name')
                          ->orWhereNull('emergency_contact_phone')
                          ->orWhereNull('parent_name')
                          ->orWhereNull('parent_phone');
                    break;
                case 'teacher':
                    $query->whereNull('emergency_contact_name')
                          ->orWhereNull('emergency_contact_phone');
                    break;
                default:
                    $query->whereNull('phone');
                    break;
            }
        })
        ->with('user')
        ->get();
    }

    /**
     * Get profile completion statistics by role
     *
     * @param string $role
     * @return array
     */
    public function getProfileCompletionStats(string $role): array
    {
        $totalProfiles = $this->model->whereHas('user', function (Builder $query) use ($role) {
            $query->role($role);
        })->count();

        $incompleteProfiles = $this->getIncompleteProfilesByRole($role)->count();
        $completeProfiles = $totalProfiles - $incompleteProfiles;

        return [
            'total' => $totalProfiles,
            'complete' => $completeProfiles,
            'incomplete' => $incompleteProfiles,
            'completion_percentage' => $totalProfiles > 0 ? 
                round(($completeProfiles / $totalProfiles) * 100, 2) : 0
        ];
    }

    /**
     * Search profiles by name, email, or phone
     *
     * @param string $search
     * @return Collection
     */
    public function searchProfiles(string $search): Collection
    {
        return $this->model->whereHas('user', function (Builder $query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
        })
        ->orWhere('phone', 'like', "%{$search}%")
        ->orWhere('emergency_contact_name', 'like', "%{$search}%")
        ->orWhere('emergency_contact_phone', 'like', "%{$search}%")
        ->orWhere('parent_name', 'like', "%{$search}%")
        ->orWhere('parent_phone', 'like', "%{$search}%")
        ->with('user')
        ->get();
    }

    /**
     * Get profiles by branch
     *
     * @param int $branchId
     * @return Collection
     */
    public function getProfilesByBranch(int $branchId): Collection
    {
        return $this->model->whereHas('user', function (Builder $query) use ($branchId) {
            $query->where('branch_id', $branchId);
        })->with('user')->get();
    }

    /**
     * Get emergency contacts for multiple users
     *
     * @param array $userIds
     * @return Collection
     */
    public function getEmergencyContactsForUsers(array $userIds): Collection
    {
        return $this->model->whereIn('user_id', $userIds)
            ->whereNotNull('emergency_contact_name')
            ->whereNotNull('emergency_contact_phone')
            ->with('user')
            ->get()
            ->map(function ($profile) {
                return [
                    'user_id' => $profile->user_id,
                    'user_name' => $profile->user->name,
                    'emergency_contact_name' => $profile->emergency_contact_name,
                    'emergency_contact_phone' => $profile->emergency_contact_phone,
                    'emergency_contact_relationship' => $profile->emergency_contact_relationship,
                    'parent_name' => $profile->parent_name,
                    'parent_phone' => $profile->parent_phone,
                    'parent_email' => $profile->parent_email,
                ];
            });
    }

    /**
     * Get profiles that need attention (missing critical information)
     *
     * @return Collection
     */
    public function getProfilesNeedingAttention(): Collection
    {
        return $this->model->whereHas('user', function (Builder $query) {
            $query->where('status', 'active');
        })
        ->where(function (Builder $query) {
            // Students without emergency contacts or parent info
            $query->whereHas('user', function (Builder $userQuery) {
                $userQuery->role('student');
            })
            ->where(function (Builder $studentQuery) {
                $studentQuery->whereNull('emergency_contact_name')
                            ->orWhereNull('emergency_contact_phone')
                            ->orWhereNull('parent_name')
                            ->orWhereNull('parent_phone');
            });
        })
        ->orWhere(function (Builder $query) {
            // Teachers without emergency contacts
            $query->whereHas('user', function (Builder $userQuery) {
                $userQuery->role('teacher');
            })
            ->where(function (Builder $teacherQuery) {
                $teacherQuery->whereNull('emergency_contact_name')
                            ->orWhereNull('emergency_contact_phone');
            });
        })
        ->with('user')
        ->get();
    }

    /**
     * Bulk update profiles
     *
     * @param array $updates Array of ['user_id' => data] pairs
     * @return int Number of updated profiles
     */
    public function bulkUpdateProfiles(array $updates): int
    {
        $updatedCount = 0;

        foreach ($updates as $userId => $data) {
            try {
                $this->model->updateOrCreate(
                    ['user_id' => $userId],
                    $data
                );
                $updatedCount++;
            } catch (\Exception $e) {
                $this->logError("Failed to update profile for user {$userId}", [
                    'user_id' => $userId,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $updatedCount;
    }

    /**
     * Apply search filter to query
     *
     * @param Builder $query
     * @param string $search
     */
    protected function applySearchFilter(Builder $query, string $search): void
    {
        $query->whereHas('user', function (Builder $userQuery) use ($search) {
            $userQuery->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
        })
        ->orWhere('phone', 'like', "%{$search}%")
        ->orWhere('emergency_contact_name', 'like', "%{$search}%")
        ->orWhere('emergency_contact_phone', 'like', "%{$search}%")
        ->orWhere('parent_name', 'like', "%{$search}%")
        ->orWhere('parent_phone', 'like', "%{$search}%");
    }

    /**
     * Apply individual filter to query
     *
     * @param Builder $query
     * @param string $field
     * @param mixed $value
     */
    protected function applyFilter(Builder $query, string $field, $value): void
    {
        switch ($field) {
            case 'role':
                $query->whereHas('user', function (Builder $userQuery) use ($value) {
                    $userQuery->role($value);
                });
                break;
            case 'branch_id':
                $query->whereHas('user', function (Builder $userQuery) use ($value) {
                    $userQuery->where('branch_id', $value);
                });
                break;
            case 'gender':
                $query->where('gender', $value);
                break;
            case 'blood_group':
                $query->where('blood_group', $value);
                break;
            case 'has_emergency_contact':
                if ($value) {
                    $query->withEmergencyContact();
                } else {
                    $query->whereNull('emergency_contact_name')
                          ->orWhereNull('emergency_contact_phone');
                }
                break;
            case 'has_parent_info':
                if ($value) {
                    $query->withParentInfo();
                } else {
                    $query->whereNull('parent_name')
                          ->orWhereNull('parent_phone');
                }
                break;
            case 'has_medical_conditions':
                if ($value) {
                    $query->whereNotNull('medical_conditions')
                          ->where('medical_conditions', '!=', '[]')
                          ->where('medical_conditions', '!=', '');
                } else {
                    $query->whereNull('medical_conditions')
                          ->orWhere('medical_conditions', '[]')
                          ->orWhere('medical_conditions', '');
                }
                break;
            default:
                parent::applyFilter($query, $field, $value);
                break;
        }
    }
}