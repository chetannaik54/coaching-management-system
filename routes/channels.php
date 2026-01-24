<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Branch-specific channels for admins and owners
Broadcast::channel('branch.{branchId}', function ($user, $branchId) {
    return $user->hasRole(['admin', 'owner']) && 
           ($user->hasRole('owner') || $user->branch_id == $branchId);
});

// Teacher-specific channels
Broadcast::channel('teacher.{teacherId}', function ($user, $teacherId) {
    return $user->hasRole('teacher') && $user->id == $teacherId;
});

// Student-specific channels
Broadcast::channel('student.{studentId}', function ($user, $studentId) {
    return $user->hasRole('student') && $user->student && $user->student->id == $studentId;
});

// Batch-specific channels
Broadcast::channel('batch.{batchId}', function ($user, $batchId) {
    if ($user->hasRole('owner')) {
        return true;
    }
    
    if ($user->hasRole('admin')) {
        $batch = \App\Models\Batch::find($batchId);
        return $batch && $batch->branch_id == $user->branch_id;
    }
    
    if ($user->hasRole('teacher')) {
        return \App\Models\Batch::where('id', $batchId)
                                ->where('teacher_id', $user->id)
                                ->exists();
    }
    
    if ($user->hasRole('student') && $user->student) {
        return $user->student->batches()->where('batch_id', $batchId)->exists();
    }
    
    return false;
});

// Global dashboard updates for owners
Broadcast::channel('dashboard.owner', function ($user) {
    return $user->hasRole('owner');
});