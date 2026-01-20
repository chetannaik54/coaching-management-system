<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Test;
use App\Models\TestAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentTestController extends Controller
{
    public function index()
    {
        $student = Auth::user()->student;
        
        if (!$student) {
            return redirect()->route('dashboard')->with('error', 'Student profile not found.');
        }

        // Get tests for student's batch
        $upcomingTests = Test::with(['batch', 'attempts' => function($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->where('batch_id', $student->batch_id)
            ->where('status', 'published')
            ->where('start_time', '>', now())
            ->orderBy('start_time')
            ->get();

        $activeTests = Test::with(['batch', 'attempts' => function($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->where('batch_id', $student->batch_id)
            ->where('status', 'published')
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->orderBy('end_time')
            ->get();

        $completedTests = Test::with(['batch', 'attempts' => function($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->where('batch_id', $student->batch_id)
            ->where('status', 'published')
            ->where('end_time', '<', now())
            ->orderBy('end_time', 'desc')
            ->get();

        return view('student.tests.index', compact('upcomingTests', 'activeTests', 'completedTests'));
    }

    public function show(Test $test)
    {
        $student = Auth::user()->student;
        
        if (!$student || $test->batch_id !== $student->batch_id) {
            abort(403, 'Unauthorized access to this test.');
        }

        $attempt = $test->getAttemptForStudent($student->id);
        $canAttempt = $test->canStudentAttempt($student->id);
        $attemptCount = $test->attempts()->where('student_id', $student->id)->count();

        return view('student.tests.show', compact('test', 'attempt', 'canAttempt', 'attemptCount'));
    }

    public function start(Test $test)
    {
        $student = Auth::user()->student;
        
        if (!$student || $test->batch_id !== $student->batch_id) {
            abort(403, 'Unauthorized access to this test.');
        }

        if (!$test->isActive()) {
            return back()->withErrors(['error' => 'Test is not currently active.']);
        }

        if (!$test->canStudentAttempt($student->id)) {
            return back()->withErrors(['error' => 'You have reached the maximum number of attempts for this test.']);
        }

        // Check if student already has an active attempt
        $existingAttempt = TestAttempt::where('test_id', $test->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->first();

        if ($existingAttempt) {
            return redirect()->route('student.tests.take', [$test, $existingAttempt]);
        }

        // Create new attempt
        $attemptNumber = $test->attempts()->where('student_id', $student->id)->count() + 1;
        
        $attempt = TestAttempt::create([
            'test_id' => $test->id,
            'student_id' => $student->id,
            'started_at' => now(),
            'status' => 'in_progress',
            'attempt_number' => $attemptNumber,
        ]);

        return redirect()->route('student.tests.take', [$test, $attempt]);
    }

    public function take(Test $test, TestAttempt $attempt)
    {
        $student = Auth::user()->student;
        
        if (!$student || $attempt->student_id !== $student->id || $attempt->test_id !== $test->id) {
            abort(403, 'Unauthorized access to this test attempt.');
        }

        if ($attempt->isCompleted()) {
            return redirect()->route('student.tests.result', [$test, $attempt]);
        }

        // Check if time has expired
        if ($attempt->getRemainingTime() <= 0) {
            $this->autoSubmitAttempt($attempt);
            return redirect()->route('student.tests.result', [$test, $attempt])
                ->with('warning', 'Test was automatically submitted due to time expiry.');
        }

        $test->load('testQuestions');
        $questions = $test->randomize_questions 
            ? $test->testQuestions->shuffle() 
            : $test->testQuestions;

        return view('student.tests.take', compact('test', 'attempt', 'questions'));
    }

    public function saveAnswer(Request $request, Test $test, TestAttempt $attempt)
    {
        $student = Auth::user()->student;
        
        if (!$student || $attempt->student_id !== $student->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($attempt->isCompleted()) {
            return response()->json(['error' => 'Test already completed'], 400);
        }

        $request->validate([
            'question_id' => 'required|exists:test_questions,id',
            'answer' => 'required',
        ]);

        $answers = $attempt->answers ?? [];
        $answers[$request->question_id] = $request->answer;
        
        $attempt->update(['answers' => $answers]);

        return response()->json(['success' => true, 'remaining_time' => $attempt->getRemainingTime()]);
    }

    public function submit(Request $request, Test $test, TestAttempt $attempt)
    {
        $student = Auth::user()->student;
        
        if (!$student || $attempt->student_id !== $student->id) {
            abort(403, 'Unauthorized access to this test attempt.');
        }

        if ($attempt->isCompleted()) {
            return redirect()->route('student.tests.result', [$test, $attempt]);
        }

        DB::beginTransaction();
        try {
            // Calculate time taken
            $timeTaken = now()->diffInMinutes($attempt->started_at);
            
            // Update attempt
            $attempt->update([
                'submitted_at' => now(),
                'time_taken_minutes' => $timeTaken,
                'status' => 'submitted',
            ]);

            // Auto-grade objective questions
            $attempt->autoGrade();

            DB::commit();

            return redirect()->route('student.tests.result', [$test, $attempt])
                ->with('success', 'Test submitted successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Failed to submit test. Please try again.']);
        }
    }

    public function result(Test $test, TestAttempt $attempt)
    {
        $student = Auth::user()->student;
        
        if (!$student || $attempt->student_id !== $student->id) {
            abort(403, 'Unauthorized access to this test result.');
        }

        if (!$attempt->isCompleted()) {
            return redirect()->route('student.tests.take', [$test, $attempt]);
        }

        // Check if results should be shown immediately
        if (!$test->show_results_immediately && $attempt->needsManualGrading()) {
            return view('student.tests.pending-result', compact('test', 'attempt'));
        }

        $test->load('testQuestions');
        $answers = $attempt->answers ?? [];

        return view('student.tests.result', compact('test', 'attempt', 'answers'));
    }

    public function review(Test $test, TestAttempt $attempt)
    {
        $student = Auth::user()->student;
        
        if (!$student || $attempt->student_id !== $student->id) {
            abort(403, 'Unauthorized access to this test review.');
        }

        if (!$attempt->isCompleted()) {
            return redirect()->route('student.tests.take', [$test, $attempt]);
        }

        $test->load('testQuestions');
        $answers = $attempt->answers ?? [];

        return view('student.tests.review', compact('test', 'attempt', 'answers'));
    }

    private function autoSubmitAttempt(TestAttempt $attempt)
    {
        $timeTaken = now()->diffInMinutes($attempt->started_at);
        
        $attempt->update([
            'submitted_at' => now(),
            'time_taken_minutes' => $timeTaken,
            'status' => 'auto_submitted',
        ]);

        // Auto-grade objective questions
        $attempt->autoGrade();
    }
}