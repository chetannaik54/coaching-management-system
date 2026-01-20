<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Submission Details') }}
            </h2>
            <a href="{{ route('student.assignments') }}" class="text-blue-600 hover:text-blue-800">
                Back to Assignments
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Submission Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Assignment Info -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Assignment</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Title</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $submission->assignment->title }}</p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Description</label>
                                    <p class="mt-1 text-sm text-gray-900 whitespace-pre-wrap">{{ $submission->assignment->description }}</p>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Due Date</label>
                                        <p class="mt-1 text-sm text-gray-900">
                                            {{ $submission->assignment->due_date->format('M d, Y h:i A') }}
                                        </p>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Max Marks</label>
                                        <p class="mt-1 text-sm text-gray-900">{{ $submission->assignment->max_marks }}</p>
                                    </div>
                                </div>

                                @if($submission->assignment->attachments && count($submission->assignment->attachments) > 0)
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500 mb-2">Assignment Attachments</label>
                                        <div class="space-y-2">
                                            @foreach($submission->assignment->attachments as $attachment)
                                                <a href="{{ asset('storage/' . $attachment['path']) }}" 
                                                   class="text-blue-600 hover:text-blue-800 text-sm flex items-center">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                    {{ $attachment['name'] }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Your Submission -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Your Submission</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Submitted On</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ $submission->submitted_at->format('M d, Y h:i A') }}
                                        @if($submission->status === 'late')
                                            <span class="ml-2 text-xs text-red-600 font-medium">(Late Submission)</span>
                                        @endif
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Your Answer</label>
                                    <div class="mt-1 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                        <p class="text-sm text-gray-900 whitespace-pre-wrap">{{ $submission->content }}</p>
                                    </div>
                                </div>

                                @if($submission->attachments && count($submission->attachments) > 0)
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500 mb-2">Your Attachments</label>
                                        <div class="space-y-2">
                                            @foreach($submission->attachments as $index => $attachment)
                                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-200">
                                                    <div class="flex items-center">
                                                        <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                                                        </svg>
                                                        <div>
                                                            <p class="text-sm font-medium text-gray-900">{{ $attachment['name'] }}</p>
                                                            <p class="text-xs text-gray-500">{{ number_format($attachment['size'] / 1024, 2) }} KB</p>
                                                        </div>
                                                    </div>
                                                    <a href="{{ route('student.assignment-submission.download', [$submission, $index]) }}" 
                                                       class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                        Download
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Grading Section (if graded) -->
                    @if($submission->isGraded())
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Grading Results</h3>
                                
                                <div class="space-y-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Marks Obtained</label>
                                            <p class="mt-1 text-2xl font-bold text-green-600">
                                                {{ $submission->marks_obtained ?? 0 }} / {{ $submission->assignment->max_marks }}
                                            </p>
                                        </div>
                                        
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Percentage</label>
                                            <p class="mt-1 text-2xl font-bold text-blue-600">
                                                {{ $submission->getPercentage() }}%
                                            </p>
                                        </div>
                                    </div>

                                    @if($submission->feedback)
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Teacher's Feedback</label>
                                            <div class="mt-1 p-4 bg-blue-50 rounded-lg border border-blue-200">
                                                <p class="text-sm text-gray-900 whitespace-pre-wrap">{{ $submission->feedback }}</p>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-2 gap-4 text-sm text-gray-500">
                                        <div>
                                            <label class="block font-medium">Graded By</label>
                                            <p class="mt-1">{{ $submission->gradedBy->name ?? 'N/A' }}</p>
                                        </div>
                                        
                                        <div>
                                            <label class="block font-medium">Graded On</label>
                                            <p class="mt-1">{{ $submission->graded_at ? $submission->graded_at->format('M d, Y h:i A') : 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Status Card -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Submission Status</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Status</label>
                                    <div class="mt-1">
                                        @if($submission->status === 'submitted')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                                </svg>
                                                Submitted
                                            </span>
                                        @elseif($submission->status === 'late')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                                </svg>
                                                Late Submission
                                            </span>
                                        @elseif($submission->status === 'graded')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                                </svg>
                                                Graded
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                {{ ucfirst($submission->status) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Submission Time</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ $submission->submitted_at->format('M d, Y') }}
                                        <br>
                                        <span class="text-xs text-gray-500">{{ $submission->submitted_at->format('h:i A') }}</span>
                                    </p>
                                </div>

                                @if($submission->isLate())
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Late By</label>
                                        <p class="mt-1 text-sm text-red-600">
                                            {{ $submission->submitted_at->diffForHumans($submission->assignment->due_date, true) }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Actions</h3>
                            
                            <div class="space-y-3">
                                <a href="{{ route('student.assignments') }}" 
                                   class="w-full inline-flex justify-center items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                    </svg>
                                    Back to Assignments
                                </a>

                                @if(!$submission->isGraded() && $submission->assignment->due_date->isFuture())
                                    <a href="{{ route('student.assignment-submit', $submission->assignment) }}" 
                                       class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Edit Submission
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Assignment Stats -->
                    @if($submission->isGraded())
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Performance</h3>
                                
                                <div class="space-y-4">
                                    <!-- Grade Circle -->
                                    <div class="flex justify-center">
                                        <div class="relative w-24 h-24">
                                            <svg class="w-24 h-24 transform -rotate-90" viewBox="0 0 100 100">
                                                <circle cx="50" cy="50" r="40" stroke="#e5e7eb" stroke-width="8" fill="none"/>
                                                <circle cx="50" cy="50" r="40" 
                                                        stroke="{{ $submission->getPercentage() >= 80 ? '#10b981' : ($submission->getPercentage() >= 60 ? '#f59e0b' : '#ef4444') }}" 
                                                        stroke-width="8" 
                                                        fill="none"
                                                        stroke-dasharray="{{ 2 * pi() * 40 }}"
                                                        stroke-dashoffset="{{ 2 * pi() * 40 * (1 - $submission->getPercentage() / 100) }}"
                                                        stroke-linecap="round"/>
                                            </svg>
                                            <div class="absolute inset-0 flex items-center justify-center">
                                                <span class="text-lg font-bold text-gray-900">{{ $submission->getPercentage() }}%</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-center">
                                        @if($submission->getPercentage() >= 90)
                                            <p class="text-sm font-medium text-green-600">Excellent!</p>
                                        @elseif($submission->getPercentage() >= 80)
                                            <p class="text-sm font-medium text-green-600">Very Good</p>
                                        @elseif($submission->getPercentage() >= 70)
                                            <p class="text-sm font-medium text-blue-600">Good</p>
                                        @elseif($submission->getPercentage() >= 60)
                                            <p class="text-sm font-medium text-yellow-600">Satisfactory</p>
                                        @else
                                            <p class="text-sm font-medium text-red-600">Needs Improvement</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>