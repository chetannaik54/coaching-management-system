<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Student;
use App\Services\TestAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TestResultController extends Controller
{
    protected $testAnalyticsService;

    public function __construct(TestAnalyticsService $testAnalyticsService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->testAnalyticsService = $testAnalyticsService;
    }

    /**
     * Display test results based on user role
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        if ($user->hasRole('student')) {
            return $this->studentResults($request);
        } elseif ($user->hasRole('teacher')) {
            return $this->teacherResults($request);
        } elseif ($user->hasAnyRole(['admin', 'owner'])) {
            return $this->adminResults($request);
        }

        abort(403, 'Unauthorized access.');
    }

    /**
     * Student-specific test results view
     */
    private function studentResults(Request $request)
    {
        $student = Auth::user()->student;
        
        if (!$student) {
            return redirect()->route('dashboard')->with('error', 'Student profile not found.');
        }

        $filters = [
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        $performanceReport = $this->testAnalyticsService->getStudentPerformanceReport($student->id, $filters);

        return view('student.test-results', compact('performanceReport', 'filters'));
    }

    /**
     * Teacher-specific test results view
     */
    private function teacherResults(Request $request)
    {
        $user = Auth::user();
        
        // Get tests for batches the teacher teaches
        $testsQuery = Test::with(['batch', 'attempts.student'])
            ->where(function ($query) use ($user) {
                $query->where('teacher_id', $user->id)
                      ->orWhereHas('batch', function ($q) use ($user) {
                          $q->where('teacher_id', $user->id);
                      });
            });

        if ($request->filled('batch_id')) {
            $testsQuery->where('batch_id', $request->batch_id);
        }

        if ($request->filled('test_id')) {
            $testsQuery->where('id', $request->test_id);
        }

        $tests = $testsQuery->orderBy('created_at', 'desc')->paginate(10);

        // Get teacher's batches for filter
        $batches = $user->batches()->where('status', 'active')->get();

        return view('teacher.test-results', compact('tests', 'batches'));
    }

    /**
     * Admin/Owner test results view
     */
    private function adminResults(Request $request)
    {
        $filters = [
            'test_id' => $request->get('test_id', 'all'),
            'batch_id' => $request->get('batch_id', 'all'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        $analytics = $this->testAnalyticsService->getTestPerformanceAnalytics($filters);
        
        // Get available tests and batches for filters
        $testsQuery = Test::with('batch');
        $batchesQuery = \App\Models\Batch::query();
        
        // Apply branch scope for non-owners
        if (!Auth::user()->hasRole('owner')) {
            $testsQuery->whereHas('batch', function ($q) {
                $q->where('branch_id', Auth::user()->branch_id);
            });
            $batchesQuery->where('branch_id', Auth::user()->branch_id);
        }
        
        $tests = $testsQuery->orderBy('created_at', 'desc')->get();
        $batches = $batchesQuery->where('status', 'active')->orderBy('name')->get();

        return view('admin.test-results', compact('analytics', 'tests', 'batches', 'filters'));
    }

    /**
     * Show detailed test result for a specific test
     */
    public function show(Test $test)
    {
        $this->authorize('viewResults', $test);

        $attempts = TestAttempt::with(['student'])
            ->where('test_id', $test->id)
            ->where('status', 'submitted')
            ->orderBy('marks_obtained', 'desc')
            ->paginate(20);

        $statistics = $test->getStatistics();
        $analytics = $this->testAnalyticsService->getTestPerformanceAnalytics(['test_id' => $test->id]);

        return view('test-results.show', compact('test', 'attempts', 'statistics', 'analytics'));
    }

    /**
     * Show individual student's test result
     */
    public function showStudentResult(Test $test, TestAttempt $attempt)
    {
        $user = Auth::user();
        
        // Check permissions based on role
        if ($user->hasRole('student')) {
            // Students can only view their own results
            if (!$user->student || $attempt->student_id !== $user->student->id) {
                abort(403, 'Unauthorized access to this test result.');
            }
            $this->authorize('viewOwnResults', $test);
        } else {
            // Teachers/Admins can view results for their tests/batches
            $this->authorize('viewResults', $test);
        }

        if (!$attempt->isCompleted()) {
            return redirect()->back()->with('error', 'Test attempt is not completed yet.');
        }

        $test->load('testQuestions');
        $answers = $attempt->answers ?? [];

        return view('test-results.student-result', compact('test', 'attempt', 'answers'));
    }

    /**
     * Toggle result visibility for a test
     */
    public function toggleVisibility(Test $test)
    {
        $this->authorize('publish', $test);

        $test->update([
            'show_results_immediately' => !$test->show_results_immediately
        ]);

        $status = $test->show_results_immediately ? 'visible' : 'hidden';
        
        return back()->with('success', "Test results are now {$status} to students.");
    }

    /**
     * Bulk publish test results
     */
    public function bulkPublish(Request $request)
    {
        $request->validate([
            'test_ids' => 'required|array',
            'test_ids.*' => 'exists:tests,id',
        ]);

        $tests = Test::whereIn('id', $request->test_ids)->get();
        
        foreach ($tests as $test) {
            $this->authorize('publish', $test);
            $test->update(['show_results_immediately' => true]);
        }

        return back()->with('success', 'Selected test results have been published.');
    }

    /**
     * Export test results
     */
    public function export(Request $request)
    {
        $filters = [
            'test_id' => $request->get('test_id', 'all'),
            'batch_id' => $request->get('batch_id', 'all'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        $data = $this->testAnalyticsService->exportAnalytics($filters);
        
        $filename = 'test-results-' . now()->format('Y-m-d-H-i-s') . '.json';
        
        return response()->json($data)
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
}