<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\QuestionBank;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestionBankController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:teacher');
    }

    /**
     * Display a listing of questions
     */
    public function index(Request $request)
    {
        $teacher = Auth::user();
        
        $query = QuestionBank::where('teacher_id', $teacher->id)
            ->with('teacher');

        // Apply filters
        if ($request->filled('subject')) {
            $query->bySubject($request->subject);
        }

        if ($request->filled('difficulty')) {
            $query->byDifficulty($request->difficulty);
        }

        if ($request->filled('type')) {
            $query->byType($request->type);
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('question', 'like', '%' . $request->search . '%')
                  ->orWhere('topic', 'like', '%' . $request->search . '%');
            });
        }

        $questions = $query->orderBy('created_at', 'desc')->paginate(15);

        // Get filter options
        $subjects = QuestionBank::where('teacher_id', $teacher->id)
            ->distinct()
            ->pluck('subject');

        $stats = [
            'total_questions' => QuestionBank::where('teacher_id', $teacher->id)->count(),
            'by_difficulty' => [
                'easy' => QuestionBank::where('teacher_id', $teacher->id)->byDifficulty('easy')->count(),
                'medium' => QuestionBank::where('teacher_id', $teacher->id)->byDifficulty('medium')->count(),
                'hard' => QuestionBank::where('teacher_id', $teacher->id)->byDifficulty('hard')->count(),
            ],
            'by_type' => [
                'multiple_choice' => QuestionBank::where('teacher_id', $teacher->id)->byType('multiple_choice')->count(),
                'short_answer' => QuestionBank::where('teacher_id', $teacher->id)->byType('short_answer')->count(),
                'essay' => QuestionBank::where('teacher_id', $teacher->id)->byType('essay')->count(),
                'true_false' => QuestionBank::where('teacher_id', $teacher->id)->byType('true_false')->count(),
            ]
        ];

        return view('teacher.question-bank.index', compact('questions', 'subjects', 'stats'));
    }

    /**
     * Show the form for creating a new question
     */
    public function create()
    {
        $teacher = Auth::user();
        
        // Get existing subjects for dropdown
        $subjects = QuestionBank::where('teacher_id', $teacher->id)
            ->distinct()
            ->pluck('subject');

        return view('teacher.question-bank.create', compact('subjects'));
    }
    /**
     * Store a newly created question
     */
    public function store(Request $request)
    {
        $teacher = Auth::user();

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'topic' => 'required|string|max:255',
            'question' => 'required|string',
            'type' => 'required|in:multiple_choice,short_answer,essay,true_false',
            'marks' => 'required|integer|min:1|max:100',
            'difficulty_level' => 'required|in:easy,medium,hard',
            'explanation' => 'nullable|string',
            'options' => 'required_if:type,multiple_choice|array|min:2|max:6',
            'options.*' => 'required_if:type,multiple_choice|string|max:500',
            'correct_answer' => 'required_unless:type,essay|string',
        ]);

        // Process options for multiple choice
        if ($validated['type'] === 'multiple_choice') {
            $validated['options'] = array_values(array_filter($validated['options']));
            
            // Validate correct answer index for multiple choice
            if (!is_numeric($validated['correct_answer']) || 
                $validated['correct_answer'] < 0 || 
                $validated['correct_answer'] >= count($validated['options'])) {
                return back()->withErrors(['correct_answer' => 'Please select a valid correct answer option.']);
            }
        }

        QuestionBank::create([
            'teacher_id' => $teacher->id,
            'subject' => $validated['subject'],
            'topic' => $validated['topic'],
            'question' => $validated['question'],
            'type' => $validated['type'],
            'options' => $validated['options'] ?? null,
            'correct_answer' => $validated['correct_answer'],
            'marks' => $validated['marks'],
            'difficulty_level' => $validated['difficulty_level'],
            'explanation' => $validated['explanation'],
        ]);

        return redirect()->route('teacher.question-bank.index')
            ->with('success', 'Question added to bank successfully.');
    }

    /**
     * Display the specified question
     */
    public function show(QuestionBank $questionBank)
    {
        $teacher = Auth::user();

        if ($questionBank->teacher_id !== $teacher->id) {
            abort(403);
        }

        return view('teacher.question-bank.show', compact('questionBank'));
    }

    /**
     * Show the form for editing the question
     */
    public function edit(QuestionBank $questionBank)
    {
        $teacher = Auth::user();

        if ($questionBank->teacher_id !== $teacher->id) {
            abort(403);
        }

        // Get existing subjects for dropdown
        $subjects = QuestionBank::where('teacher_id', $teacher->id)
            ->distinct()
            ->pluck('subject');

        return view('teacher.question-bank.edit', compact('questionBank', 'subjects'));
    }

    /**
     * Update the specified question
     */
    public function update(Request $request, QuestionBank $questionBank)
    {
        $teacher = Auth::user();

        if ($questionBank->teacher_id !== $teacher->id) {
            abort(403);
        }

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'topic' => 'required|string|max:255',
            'question' => 'required|string',
            'type' => 'required|in:multiple_choice,short_answer,essay,true_false',
            'marks' => 'required|integer|min:1|max:100',
            'difficulty_level' => 'required|in:easy,medium,hard',
            'explanation' => 'nullable|string',
            'options' => 'required_if:type,multiple_choice|array|min:2|max:6',
            'options.*' => 'required_if:type,multiple_choice|string|max:500',
            'correct_answer' => 'required_unless:type,essay|string',
        ]);

        // Process options for multiple choice
        if ($validated['type'] === 'multiple_choice') {
            $validated['options'] = array_values(array_filter($validated['options']));
            
            // Validate correct answer index for multiple choice
            if (!is_numeric($validated['correct_answer']) || 
                $validated['correct_answer'] < 0 || 
                $validated['correct_answer'] >= count($validated['options'])) {
                return back()->withErrors(['correct_answer' => 'Please select a valid correct answer option.']);
            }
        }

        $questionBank->update([
            'subject' => $validated['subject'],
            'topic' => $validated['topic'],
            'question' => $validated['question'],
            'type' => $validated['type'],
            'options' => $validated['options'] ?? null,
            'correct_answer' => $validated['correct_answer'],
            'marks' => $validated['marks'],
            'difficulty_level' => $validated['difficulty_level'],
            'explanation' => $validated['explanation'],
        ]);

        return redirect()->route('teacher.question-bank.index')
            ->with('success', 'Question updated successfully.');
    }

    /**
     * Remove the specified question
     */
    public function destroy(QuestionBank $questionBank)
    {
        $teacher = Auth::user();

        if ($questionBank->teacher_id !== $teacher->id) {
            abort(403);
        }

        $questionBank->delete();

        return redirect()->route('teacher.question-bank.index')
            ->with('success', 'Question deleted successfully.');
    }

    /**
     * Toggle question active status
     */
    public function toggleStatus(QuestionBank $questionBank)
    {
        $teacher = Auth::user();

        if ($questionBank->teacher_id !== $teacher->id) {
            abort(403);
        }

        $questionBank->update([
            'is_active' => !$questionBank->is_active
        ]);

        $status = $questionBank->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Question {$status} successfully.");
    }

    /**
     * Bulk import questions
     */
    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt|max:2048'
        ]);

        // TODO: Implement CSV import functionality
        return back()->with('info', 'Import functionality will be implemented in the next update.');
    }

    /**
     * Export questions
     */
    public function export(Request $request)
    {
        $teacher = Auth::user();
        
        $questions = QuestionBank::where('teacher_id', $teacher->id);

        if ($request->filled('subject')) {
            $questions->bySubject($request->subject);
        }

        // TODO: Implement CSV export functionality
        return back()->with('info', 'Export functionality will be implemented in the next update.');
    }

    /**
     * Get questions for test creation (AJAX)
     */
    public function getQuestionsForTest(Request $request)
    {
        $teacher = Auth::user();
        
        $query = QuestionBank::where('teacher_id', $teacher->id)->active();

        if ($request->filled('subject')) {
            $query->bySubject($request->subject);
        }

        if ($request->filled('difficulty')) {
            $query->byDifficulty($request->difficulty);
        }

        if ($request->filled('type')) {
            $query->byType($request->type);
        }

        $questions = $query->get(['id', 'question', 'type', 'marks', 'difficulty_level', 'subject', 'topic']);

        return response()->json($questions);
    }
}