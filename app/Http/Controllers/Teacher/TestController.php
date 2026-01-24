<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Test;
use App\Models\TestQuestion;
use App\Models\TestAttempt;
use App\Models\Batch;
use App\Models\QuestionBank;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function index()
    {
        $tests = Test::with(['batch', 'attempts'])
            ->where('teacher_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('teacher.tests.index', compact('tests'));
    }

    public function create()
    {
        $batches = Batch::where('teacher_id', Auth::id())->get();
        $questionBanks = QuestionBank::where('teacher_id', Auth::id())
            ->orWhere('is_public', true)
            ->get();

        return view('teacher.tests.create', compact('batches', 'questionBanks'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'batch_id' => 'required|exists:batches,id',
            'start_time' => 'required|date|after:now',
            'end_time' => 'required|date|after:start_time',
            'duration_minutes' => 'required|integer|min:1|max:480',
            'passing_marks' => 'required|integer|min:0',
            'max_attempts' => 'required|integer|min:1|max:5',
            'instructions' => 'nullable|string',
            'show_results_immediately' => 'boolean',
            'randomize_questions' => 'boolean',
            'questions' => 'required|array|min:1',
            'questions.*.question' => 'required|string',
            'questions.*.type' => 'required|in:mcq,short_answer,essay,true_false,fill_blank',
            'questions.*.marks' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            // Calculate total marks
            $totalMarks = collect($request->questions)->sum('marks');

            // Create test
            $test = Test::create([
                'teacher_id' => Auth::id(),
                'batch_id' => $request->batch_id,
                'title' => $request->title,
                'description' => $request->description,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'duration_minutes' => $request->duration_minutes,
                'total_marks' => $totalMarks,
                'passing_marks' => $request->passing_marks,
                'max_attempts' => $request->max_attempts,
                'instructions' => $request->instructions,
                'show_results_immediately' => $request->boolean('show_results_immediately'),
                'randomize_questions' => $request->boolean('randomize_questions'),
                'type' => 'online',
                'status' => 'draft',
            ]);

            // Create test questions
            foreach ($request->questions as $index => $questionData) {
                TestQuestion::create([
                    'test_id' => $test->id,
                    'question_bank_id' => $questionData['question_bank_id'] ?? null,
                    'question' => $questionData['question'],
                    'type' => $questionData['type'],
                    'options' => $questionData['options'] ?? null,
                    'correct_answers' => $questionData['correct_answers'] ?? [],
                    'explanation' => $questionData['explanation'] ?? null,
                    'marks' => $questionData['marks'],
                    'order_index' => $index + 1,
                    'is_required' => true,
                ]);
            }

            DB::commit();

            return redirect()->route('teacher.tests.show', $test)
                ->with('success', 'Test created successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Failed to create test: ' . $e->getMessage()]);
        }
    }

    public function show(Test $test)
    {
        $this->authorize('view', $test);
        
        $test->load(['batch', 'testQuestions', 'attempts.student']);
        $statistics = $test->getStatistics();

        return view('teacher.tests.show', compact('test', 'statistics'));
    }

    public function edit(Test $test)
    {
        $this->authorize('update', $test);
        
        $test->load('testQuestions');
        $batches = Batch::where('teacher_id', Auth::id())->get();
        $questionBanks = QuestionBank::where('teacher_id', Auth::id())
            ->orWhere('is_public', true)
            ->get();

        return view('teacher.tests.edit', compact('test', 'batches', 'questionBanks'));
    }

    public function update(Request $request, Test $test)
    {
        $this->authorize('update', $test);

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'batch_id' => 'required|exists:batches,id',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'duration_minutes' => 'required|integer|min:1|max:480',
            'passing_marks' => 'required|integer|min:0',
            'max_attempts' => 'required|integer|min:1|max:5',
            'instructions' => 'nullable|string',
            'show_results_immediately' => 'boolean',
            'randomize_questions' => 'boolean',
        ]);

        $test->update($request->only([
            'title', 'description', 'batch_id', 'start_time', 'end_time',
            'duration_minutes', 'passing_marks', 'max_attempts', 'instructions',
            'show_results_immediately', 'randomize_questions'
        ]));

        return redirect()->route('teacher.tests.show', $test)
            ->with('success', 'Test updated successfully!');
    }

    public function destroy(Test $test)
    {
        $this->authorize('delete', $test);

        if ($test->attempts()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete test with existing attempts.']);
        }

        $test->delete();

        return redirect()->route('teacher.tests.index')
            ->with('success', 'Test deleted successfully!');
    }

    public function publish(Test $test)
    {
        $this->authorize('publish', $test);

        if ($test->testQuestions()->count() === 0) {
            return back()->withErrors(['error' => 'Cannot publish test without questions.']);
        }

        $test->update(['status' => 'published']);

        return back()->with('success', 'Test published successfully!');
    }

    public function unpublish(Test $test)
    {
        $this->authorize('publish', $test);

        $test->update(['status' => 'draft']);

        return back()->with('success', 'Test unpublished successfully!');
    }

    public function results(Test $test)
    {
        $this->authorize('viewResults', $test);

        $attempts = TestAttempt::with(['student'])
            ->where('test_id', $test->id)
            ->where('status', 'submitted')
            ->orderBy('marks_obtained', 'desc')
            ->paginate(20);

        $statistics = $test->getStatistics();

        // Enhanced analytics
        $testAnalyticsService = new \App\Services\TestAnalyticsService();
        $detailedAnalytics = $testAnalyticsService->getTestPerformanceAnalytics(['test_id' => $test->id]);

        return view('teacher.tests.results', compact('test', 'attempts', 'statistics', 'detailedAnalytics'));
    }

    public function gradeAttempt(TestAttempt $attempt)
    {
        $this->authorize('grade', $attempt->test);

        $attempt->load(['test.testQuestions', 'student']);

        return view('teacher.tests.grade', compact('attempt'));
    }

    public function updateGrade(Request $request, TestAttempt $attempt)
    {
        $this->authorize('grade', $attempt->test);

        $request->validate([
            'manual_grades' => 'required|array',
            'feedback' => 'nullable|string',
        ]);

        $manualMarks = array_sum($request->manual_grades);
        $autoMarks = $attempt->auto_graded_marks ?? 0;
        $totalMarks = $autoMarks + $manualMarks;

        $attempt->update([
            'manual_graded_marks' => $manualMarks,
            'marks_obtained' => $totalMarks,
            'feedback' => $request->feedback,
        ]);

        return redirect()->route('teacher.tests.results', $attempt->test)
            ->with('success', 'Grade updated successfully!');
    }

    public function duplicate(Test $test)
    {
        $this->authorize('view', $test);

        DB::beginTransaction();
        try {
            $newTest = $test->replicate();
            $newTest->title = $test->title . ' (Copy)';
            $newTest->status = 'draft';
            $newTest->start_time = now()->addDay();
            $newTest->end_time = now()->addDay()->addHours(2);
            $newTest->save();

            // Duplicate questions
            foreach ($test->testQuestions as $question) {
                $newQuestion = $question->replicate();
                $newQuestion->test_id = $newTest->id;
                $newQuestion->save();
            }

            DB::commit();

            return redirect()->route('teacher.tests.edit', $newTest)
                ->with('success', 'Test duplicated successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Failed to duplicate test.']);
        }
    }
}