<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AssignmentSubmissionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:student']);
    }

    private function getStudent()
    {
        return Student::where('email', Auth::user()->email)->first();
    }

    /**
     * Show assignment submission form
     */
    public function create(Assignment $assignment)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // Check if student is enrolled in this batch
        if (!$student->batches()->where('batch_id', $assignment->batch_id)->exists()) {
            abort(403, 'You are not enrolled in this batch.');
        }

        // Check if already submitted
        $existingSubmission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        return view('student.assignment-submit', compact('assignment', 'student', 'existingSubmission'));
    }

    /**
     * Store assignment submission
     */
    public function store(Request $request, Assignment $assignment)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // Check if student is enrolled in this batch
        if (!$student->batches()->where('batch_id', $assignment->batch_id)->exists()) {
            abort(403, 'You are not enrolled in this batch.');
        }

        // Check if assignment is still open
        if ($assignment->due_date->isPast() && $assignment->status === 'completed') {
            return back()->with('error', 'This assignment is no longer accepting submissions.');
        }

        $validated = $request->validate([
            'content' => 'required|string|min:10',
            'attachments.*' => 'nullable|file|max:5120', // 5MB per file
        ]);

        // Check for existing submission
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('submissions/' . $assignment->id, 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                ];
            }
        }

        if ($submission) {
            // Update existing submission
            $submission->update([
                'content' => $validated['content'],
                'attachments' => array_merge($submission->attachments ?? [], $attachments),
                'submitted_at' => now(),
                'status' => now()->isAfter($assignment->due_date) ? 'late' : 'submitted',
            ]);

            return redirect()->route('student.assignments')
                ->with('success', 'Assignment submission updated successfully.');
        } else {
            // Create new submission
            AssignmentSubmission::create([
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'content' => $validated['content'],
                'attachments' => $attachments,
                'submitted_at' => now(),
                'status' => now()->isAfter($assignment->due_date) ? 'late' : 'submitted',
            ]);

            return redirect()->route('student.assignments')
                ->with('success', 'Assignment submitted successfully.');
        }
    }

    /**
     * View submission details
     */
    public function show(AssignmentSubmission $submission)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        if ($submission->student_id !== $student->id) {
            abort(403, 'Unauthorized access.');
        }

        $submission->load(['assignment', 'gradedBy']);

        return view('student.assignment-submission-view', compact('submission'));
    }

    /**
     * Download attachment
     */
    public function downloadAttachment(AssignmentSubmission $submission, $attachmentIndex)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        if ($submission->student_id !== $student->id) {
            abort(403, 'Unauthorized access.');
        }

        $attachments = $submission->attachments ?? [];
        if (!isset($attachments[$attachmentIndex])) {
            abort(404, 'Attachment not found.');
        }

        $attachment = $attachments[$attachmentIndex];
        return Storage::disk('public')->download($attachment['path'], $attachment['name']);
    }
}
