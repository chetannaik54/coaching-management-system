@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Content -->
            <div class="lg:col-span-2">
                <!-- Student Submission -->
                <div class="bg-white rounded-lg shadow mb-6">
                    <div class="px-6 py-4 border-b">
                        <h2 class="text-xl font-bold text-gray-900">Student Submission</h2>
                    </div>
                    <div class="p-6">
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Student</label>
                            <p class="text-gray-900 font-medium">{{ $submission->student->name }}</p>
                            <p class="text-sm text-gray-600">{{ $submission->student->email }}</p>
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Submission Date</label>
                            <p class="text-gray-900">{{ $submission->created_at->format('M d, Y H:i') }}</p>
                            @if($submission->created_at->isAfter($submission->assignment->due_date))
                            <p class="text-red-600 text-sm mt-1">Submitted {{ $submission->created_at->diffForHumans($submission->assignment->due_date) }} late</p>
                            @endif
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Submission Content</label>
                            <div class="bg-gray-50 rounded-lg p-4 text-gray-900 whitespace-pre-wrap">
                                {{ $submission->content }}
                            </div>
                        </div>

                        @if($submission->attachments && count($submission->attachments) > 0)
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Attachments</label>
                            <div class="space-y-2">
                                @foreach($submission->attachments as $index => $attachment)
                                <a href="{{ route('student.submission.download-attachment', [$submission, $index]) }}" 
                                   class="flex items-center gap-2 text-blue-600 hover:text-blue-900">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M8 16.5a1 1 0 11-2 0 1 1 0 012 0zM15 7a2 2 0 11-4 0 2 2 0 014 0zM3 20a6 6 0 0112 0v-2h4v2a8 8 0 01-16 0v-2h4v2z"></path>
                                    </svg>
                                    {{ basename($attachment) }}
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Grading Form -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b">
                        <h2 class="text-xl font-bold text-gray-900">Grade Submission</h2>
                    </div>
                    <form action="{{ $submission->status === 'submitted' ? route('teacher.assignments.store-grade', $submission) : route('teacher.assignments.update-grade', $submission) }}" 
                          method="POST" class="p-6 space-y-6">
                        @csrf
                        @if($submission->status !== 'submitted')
                        @method('PUT')
                        @endif

                        <div>
                            <label for="marks" class="block text-sm font-medium text-gray-700 mb-2">Marks *</label>
                            <div class="flex gap-2">
                                <input type="number" id="marks" name="marks" 
                                       value="{{ old('marks', $submission->marks_obtained) }}" 
                                       min="0" max="{{ $submission->assignment->max_marks }}" required
                                       class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('marks') border-red-500 @enderror">
                                <span class="px-4 py-2 bg-gray-100 rounded-lg text-gray-700 font-medium">
                                    / {{ $submission->assignment->max_marks }}
                                </span>
                            </div>
                            @error('marks')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="feedback" class="block text-sm font-medium text-gray-700 mb-2">Feedback</label>
                            <textarea id="feedback" name="feedback" rows="6"
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('feedback') border-red-500 @enderror">{{ old('feedback', $submission->feedback) }}</textarea>
                            @error('feedback')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex gap-4 pt-4">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded">
                                {{ $submission->status === 'submitted' ? 'Grade Submission' : 'Update Grade' }}
                            </button>
                            <a href="{{ route('teacher.assignments.submissions', $submission->assignment) }}" 
                               class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Assignment Info -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Assignment Info</h3>
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-gray-600">Title</p>
                            <p class="font-medium text-gray-900">{{ $submission->assignment->title }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Max Marks</p>
                            <p class="font-medium text-gray-900">{{ $submission->assignment->max_marks }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Due Date</p>
                            <p class="font-medium text-gray-900">{{ $submission->assignment->due_date->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Batch</p>
                            <p class="font-medium text-gray-900">{{ $submission->assignment->batch->name }}</p>
                        </div>
                    </div>
                </div>

                <!-- Grading Status -->
                @if($submission->status === 'graded')
                <div class="bg-green-50 border border-green-200 rounded-lg p-6">
                    <h3 class="text-lg font-medium text-green-900 mb-4">Grading Status</h3>
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-green-700">Graded By</p>
                            <p class="font-medium text-green-900">{{ $submission->gradedBy->name }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-green-700">Graded At</p>
                            <p class="font-medium text-green-900">{{ $submission->graded_at->format('M d, Y H:i') }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-green-700">Current Marks</p>
                            <p class="font-medium text-green-900">{{ $submission->marks_obtained }}/{{ $submission->assignment->max_marks }}</p>
                        </div>
                    </div>
                </div>
                @else
                <div class="bg-orange-50 border border-orange-200 rounded-lg p-6">
                    <h3 class="text-lg font-medium text-orange-900 mb-2">Pending Grading</h3>
                    <p class="text-sm text-orange-700">This submission is waiting to be graded.</p>
                </div>
                @endif

                <!-- Quick Actions -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                    <div class="space-y-2">
                        <a href="{{ route('teacher.assignments.submissions', $submission->assignment) }}" 
                           class="block text-center bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium py-2 px-4 rounded">
                            Back to Submissions
                        </a>
                        <a href="{{ route('teacher.assignments.index') }}" 
                           class="block text-center bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium py-2 px-4 rounded">
                            All Assignments
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
