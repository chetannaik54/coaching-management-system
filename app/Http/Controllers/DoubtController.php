<?php

namespace App\Http\Controllers;

use App\Models\Doubt;
use App\Models\Batch;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DoubtController extends Controller
{
    /**
     * Store a new doubt from student
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'subject' => 'required|string|max:255',
            'question' => 'required|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'image|max:5120',
        ]);

        $student = Student::where('email', Auth::user()->email)->first();
        
        if (!$student) {
            return back()->with('error', 'Student profile not found');
        }

        // Check if student is enrolled in this batch
        $enrollment = $student->enrollments()
            ->where('batch_id', $validated['batch_id'])
            ->where('status', 'active')
            ->first();

        if (!$enrollment) {
            return back()->with('error', 'You are not enrolled in this batch');
        }

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('doubts', 'public');
                $attachments[] = $path;
            }
        }

        Doubt::create([
            'student_id' => $student->id,
            'batch_id' => $validated['batch_id'],
            'subject' => $validated['subject'],
            'question' => $validated['question'],
            'attachments' => $attachments,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Doubt submitted successfully. Your teacher will answer soon.');
    }

    /**
     * Show doubt details
     */
    public function show(Doubt $doubt)
    {
        $user = Auth::user();
        $student = Student::where('email', $user->email)->first();

        // Check authorization
        if ($user->hasRole('student')) {
            if (!$student || $doubt->student_id !== $student->id) {
                abort(403);
            }
        } elseif ($user->hasRole('teacher')) {
            if ($doubt->batch->teacher_id !== $user->id) {
                abort(403);
            }
        } elseif (!$user->hasRole('admin') && !$user->hasRole('owner')) {
            abort(403);
        }

        return view('doubts.show', compact('doubt'));
    }

    /**
     * Answer a doubt (teacher only)
     */
    public function answer(Request $request, Doubt $doubt)
    {
        $user = Auth::user();

        // Check if teacher is assigned to this batch
        if ($doubt->batch->teacher_id !== $user->id && !$user->hasRole('admin') && !$user->hasRole('owner')) {
            abort(403);
        }

        $validated = $request->validate([
            'answer' => 'required|string',
        ]);

        $doubt->update([
            'answer' => $validated['answer'],
            'answered_by' => $user->id,
            'answered_at' => now(),
            'status' => 'answered',
        ]);

        return back()->with('success', 'Doubt answered successfully');
    }

    /**
     * Delete a doubt (student or admin only)
     */
    public function destroy(Doubt $doubt)
    {
        $user = Auth::user();
        $student = Student::where('email', $user->email)->first();

        // Check authorization
        if ($user->hasRole('student')) {
            if (!$student || $doubt->student_id !== $student->id) {
                abort(403);
            }
        } elseif (!$user->hasRole('admin') && !$user->hasRole('owner')) {
            abort(403);
        }

        // Delete attachments
        if ($doubt->attachments) {
            foreach ($doubt->attachments as $attachment) {
                Storage::disk('public')->delete($attachment);
            }
        }

        $doubt->delete();

        return back()->with('success', 'Doubt deleted successfully');
    }
}
