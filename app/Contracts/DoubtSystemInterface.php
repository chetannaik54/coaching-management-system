<?php

namespace App\Contracts;

use App\Models\User;
use App\Models\Doubt;
use Illuminate\Database\Eloquent\Collection;

interface DoubtSystemInterface
{
    /**
     * Get filtered doubts based on criteria
     *
     * @param array $filters
     * @return Collection
     */
    public function getFilteredDoubts(array $filters): Collection;

    /**
     * Archive a doubt (mark as resolved)
     *
     * @param Doubt $doubt
     * @return bool
     */
    public function archiveDoubt(Doubt $doubt): bool;

    /**
     * Get count of open doubts for a user
     *
     * @param User $user
     * @return int
     */
    public function getOpenDoubtsCount(User $user): int;

    /**
     * Get doubts by status (open, closed, archived)
     *
     * @param string $status
     * @param User|null $user
     * @return Collection
     */
    public function getDoubtsByStatus(string $status, ?User $user = null): Collection;

    /**
     * Search archived doubts
     *
     * @param string $query
     * @param User|null $user
     * @return Collection
     */
    public function searchArchivedDoubts(string $query, ?User $user = null): Collection;
}