<?php

namespace App\Contracts;

use App\Models\User;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Collection;

interface AnnouncementSystemInterface
{
    /**
     * Submit announcement for admin approval
     *
     * @param Announcement $announcement
     * @return bool
     */
    public function submitForApproval(Announcement $announcement): bool;

    /**
     * Approve an announcement
     *
     * @param Announcement $announcement
     * @param User $admin
     * @return bool
     */
    public function approveAnnouncement(Announcement $announcement, User $admin): bool;

    /**
     * Reject an announcement with reason
     *
     * @param Announcement $announcement
     * @param string $reason
     * @return bool
     */
    public function rejectAnnouncement(Announcement $announcement, string $reason): bool;

    /**
     * Get pending announcements for admin review
     *
     * @return Collection
     */
    public function getPendingAnnouncements(): Collection;

    /**
     * Get announcement approval history
     *
     * @param Announcement $announcement
     * @return Collection
     */
    public function getApprovalHistory(Announcement $announcement): Collection;
}