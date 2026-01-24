<?php

namespace App\Policies;

use App\Models\Test;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TestPolicy
{
    /**
     * Determine whether the user can view any tests.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'admin', 'teacher']);
    }

    /**
     * Determine whether the user can view the test.
     */
    public function view(User $user, Test $test): bool
    {
        // Owner can view all tests
        if ($user->hasRole('owner')) {
            return true;
        }

        // Admin can view tests in their branch
        if ($user->hasRole('admin')) {
            return $user->branch_id === $test->batch->branch_id;
        }

        // Teacher can view tests they created or for batches they teach
        if ($user->hasRole('teacher')) {
            return $test->teacher_id === $user->id || 
                   $user->batches()->where('batches.id', $test->batch_id)->exists();
        }

        // Students can view tests for batches they're enrolled in
        if ($user->hasRole('student') && $user->student) {
            return $user->student->batches()
                ->wherePivot('status', 'active')
                ->where('batches.id', $test->batch_id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create tests.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'admin', 'teacher']);
    }

    /**
     * Determine whether the user can update the test.
     */
    public function update(User $user, Test $test): bool
    {
        // Owner can update all tests
        if ($user->hasRole('owner')) {
            return true;
        }

        // Admin can update tests in their branch
        if ($user->hasRole('admin')) {
            return $user->branch_id === $test->batch->branch_id;
        }

        // Teacher can only update tests they created
        if ($user->hasRole('teacher')) {
            return $test->teacher_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the test.
     */
    public function delete(User $user, Test $test): bool
    {
        // Only allow deletion if no attempts exist
        if ($test->attempts()->exists()) {
            return false;
        }

        // Owner can delete all tests
        if ($user->hasRole('owner')) {
            return true;
        }

        // Admin can delete tests in their branch
        if ($user->hasRole('admin')) {
            return $user->branch_id === $test->batch->branch_id;
        }

        // Teacher can only delete tests they created
        if ($user->hasRole('teacher')) {
            return $test->teacher_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can view test results.
     */
    public function viewResults(User $user, Test $test): bool
    {
        // Owner can view all test results
        if ($user->hasRole('owner')) {
            return true;
        }

        // Admin can view results for tests in their branch
        if ($user->hasRole('admin')) {
            return $user->branch_id === $test->batch->branch_id;
        }

        // Teacher can view results for tests they created or batches they teach
        if ($user->hasRole('teacher')) {
            return $test->teacher_id === $user->id || 
                   $user->batches()->where('batches.id', $test->batch_id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can view their own test results.
     */
    public function viewOwnResults(User $user, Test $test): bool
    {
        // Students can view their own results for tests they're enrolled in
        if ($user->hasRole('student') && $user->student) {
            return $user->student->batches()
                ->wherePivot('status', 'active')
                ->where('batches.id', $test->batch_id)
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can grade test attempts.
     */
    public function grade(User $user, Test $test): bool
    {
        // Owner can grade all tests
        if ($user->hasRole('owner')) {
            return true;
        }

        // Admin can grade tests in their branch
        if ($user->hasRole('admin')) {
            return $user->branch_id === $test->batch->branch_id;
        }

        // Teacher can grade tests they created or for batches they teach
        if ($user->hasRole('teacher')) {
            return $test->teacher_id === $user->id || 
                   $user->batches()->where('batches.id', $test->batch_id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can publish/unpublish tests.
     */
    public function publish(User $user, Test $test): bool
    {
        // Owner can publish all tests
        if ($user->hasRole('owner')) {
            return true;
        }

        // Admin can publish tests in their branch
        if ($user->hasRole('admin')) {
            return $user->branch_id === $test->batch->branch_id;
        }

        // Teacher can publish tests they created
        if ($user->hasRole('teacher')) {
            return $test->teacher_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Test $test): bool
    {
        return $this->update($user, $test);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Test $test): bool
    {
        return $this->delete($user, $test);
    }
}