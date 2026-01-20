<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestAttemptController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:student');
    }

    /**
     * Display available tests for the student
     */
    public function index()
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        if (!$student) {
            abort(404, 'Student profile not found');
        }

        // Get tests from student's batches
        $batchIds = $student->batches()->pluck('batches.id');
        
        $tests = Test::whereIn('batch_id', $batchIds)
            ->where('status', 'published')
            ->with(['batch', 'attempts' => function($query) use ($student) {
                $query->where('student_id', $student->id);
            }])
            ->orderBy('start_time', 'desc')
            ->paginate(15);

        return view('student.tests.index', compact('tests', 'student'));
    }

    /**
     * Show test details and start button
     */
    public function show(Test $test)
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        if (!$student) {
            abort(404, 'Student profile not found');
        }

        // Check if student is enrolled in this test's batch
        if (!$student->batches()->where('batches.id', $test->batch_id)->exists()) {
            abort(403, 'You are not enrolled in this test\'s batch');
        }

        // Get existing attempt
        $attempt = $test->getAttemptForStudent($student->id);

        return view('student.tests.show', compact('test', 'student', 'attempt'));
    }

    /**
     * Start a test attempt
     */
    public function start(Test $test)
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        if (!$student) {
            abort(404, 'Student profile not found');
        }

        // Check if student is enrolled in this test's batch
        if (!$student->batches()->where('batches.id', $test->batch_id)->exists()) {
            abort(403, 'You are not enrolled in this test\'s batch');
        }

        // Check if test is active
        if (!$test->isActive()) {
            return redirect()->route('student.tests.show', $test)
                ->with('error', 'This test is not currently active');
        }

        // Check if student already has an attempt
        $existingAttempt = $test->getAttemptForStudent($student->id);
        if ($existingAttempt) {
            if ($existingAttempt->isCompleted()) {
                return redirect()->route('student.tests.result', $existingAttempt)
                    ->with('info', 'You have already completed this test');
            } else {
                // Resume existing attempt
                return redirect()->route('student.tests.attempt', $existingAttempt);
            }
        }

        // Create new attempt
        $attempt = TestAttempt::create([
            'test_id' => $test->id,
            'student_id' => $student->id,
            'started_at' => now(),
            'status' => 'in_progress',
            'answers' => [],
        ]);

        return redirect()->route('student.tests.attempt', $attempt);
    }

    /**
     * Show the test attempt interface
     */
    public function attempt(TestAttempt $attempt)
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        // Verify this is the student's attempt
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }

        // Check if attempt is already completed
        if ($attempt->isCompleted()) {
            return redirect()->route('student.tests.result', $attempt);
        }

        // Check if time has expired
        if ($attempt->getRemainingTime() <= 0) {
            return $this->autoSubmit($attempt);
        }

        $attempt->load(['test']);
        
        return view('student.tests.attempt', compact('attempt', 'student'));
    }

    /**
     * Save answer for a question
     */
    public function saveAnswer(Request $request, TestAttempt $attempt)
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        // Verify this is the student's attempt
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }

        // Check if attempt is still in progress
        if ($attempt->isCompleted()) {
            return response()->json(['error' => 'Test already completed'], 400);
        }

        // Check if time has expired
        if ($attempt->getRemainingTime() <= 0) {
            $this->autoSubmit($attempt);
            return response()->json(['error' => 'Time expired', 'redirect' => route('student.tests.result', $attempt)], 400);
        }

        $validated = $request->validate([
            'question_index' => 'required|integer|min:0',
            'answer' => 'required',
        ]);

        // Get current answers
        $answers = $attempt->answers ?? [];
        
        // Update the specific answer
        $answers[$validated['question_index']] = $validated['answer'];
        
        // Save answers
        $attempt->update(['answers' => $answers]);

        return response()->json(['success' => true, 'message' => 'Answer saved']);
    }

    /**
     * Submit the test attempt
     */
    public function submit(TestAttempt $attempt)
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        // Verify this is the student's attempt
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }

        // Check if attempt is still in progress
        if ($attempt->isCompleted()) {
            return redirect()->route('student.tests.result', $attempt);
        }

        return $this->completeAttempt($attempt, 'submitted');
    }

    /**
     * Auto-submit when time expires
     */
    private function autoSubmit(TestAttempt $attempt)
    {
        return $this->completeAttempt($attempt, 'auto_submitted');
    }

    /**
     * Complete the test attempt and calculate score
     */
    private function completeAttempt(TestAttempt $attempt, $status)
    {
        DB::transaction(function () use ($attempt, $status) {
            // Calculate time taken
            $timeTaken = now()->diffInMinutes($attempt->started_at);
            
            // Calculate score
            $score = $this->calculateScore($attempt);
            
            // Update attempt
            $attempt->update([
                'submitted_at' => now(),
                'time_taken_minutes' => $timeTaken,
                'marks_obtained' => $score,
                'status' => $status,
            ]);
        });

        return redirect()->route('student.tests.result', $attempt)
            ->with('success', 'Test submitted successfully');
    }

    /**
     * Calculate score based on answers
     */
    private function calculateScore(TestAttempt $attempt)
    {
        $test = $attempt->test;
        $questions = $test->questions ?? [];
        $answers = $attempt->answers ?? [];
        
        $score = 0;
        
        foreach ($questions as $index => $question) {
            if (!isset($answers[$index])) {
                continue; // No answer provided
            }
            
            $studentAnswer = $answers[$index];
            $correctAnswer = $question['correct_answer'] ?? null;
            
            if ($correctAnswer && $this->isAnswerCorrect($studentAnswer, $correctAnswer, $question['type'] ?? 'multiple_choice')) {
                $score += $question['marks'] ?? 1;
            }
        }
        
        return $score;
    }

    /**
     * Check if student answer is correct
     */
    private function isAnswerCorrect($studentAnswer, $correctAnswer, $questionType)
    {
        switch ($questionType) {
            case 'multiple_choice':
            case 'true_false':
                return $studentAnswer === $correctAnswer;
                
            case 'short_answer':
                return strtolower(trim($studentAnswer)) === strtolower(trim($correctAnswer));
                
            case 'essay':
                // Essay questions need manual grading
                return false;
                
            default:
                return $studentAnswer === $correctAnswer;
        }
    }

    /**
     * Show test result
     */
    public function result(TestAttempt $attempt)
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        // Verify this is the student's attempt
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }

        // Check if attempt is completed
        if (!$attempt->isCompleted()) {
            return redirect()->route('student.tests.attempt', $attempt);
        }

        $attempt->load(['test']);
        
        return view('student.tests.result', compact('attempt', 'student'));
    }

    /**
     * Get remaining time for AJAX calls
     */
    public function getRemainingTime(TestAttempt $attempt)
    {
        $student = Student::where('user_id', Auth::id())->first();
        
        // Verify this is the student's attempt
        if ($attempt->student_id !== $student->id) {
            abort(403);
        }

        $remainingMinutes = $attempt->getRemainingTime();
        
        return response()->json([
            'remaining_minutes' => $remainingMinutes,
            'expired' => $remainingMinutes <= 0,
        ]);
    }
}