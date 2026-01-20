<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Assignments') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            @if($assignments->count() > 0)
                <div class="space-y-6">
                    @foreach($assignments as $assignment)
                        @php
                            $submission = $assignment->submissions->first();
                            $isOverdue = $assignment->due_date->isPast();
                            $isSubmitted = $submission !== null;
                        @endphp
                        
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div class="flex-1">
                                        <h3 class="text-lg font-semibold text-gray-900">{{ $assignment->title }}</h3>
                                        <p class="text-sm text-gray-600 mt-1">{{ $assignment->batch->name }} • {{ $assignment->batch->subject }}</p>
                                        <p class="text-sm text-gray-500">Teacher: {{ $assignment->teacher->name }}</p>
                                    </div>
                                    <div class="text-right">
                                        @if($isSubmitted)
                                            @if($submission->status === 'graded')
                                                <span class="px-3 py-1 bg-green-100 text-green-800 text-sm font-medium rounded-full">
                                                    Graded ({{ $submission->marks_obtained }}/{{ $assignment->max_marks }})
                                                </span>
                                            @else
                                                <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-medium rounded-full">
                                                    Submitted
                                                </span>
                                            @endif
                                        @elseif($isOverdue)
                                            <span class="px-3 py-1 bg-red-100 text-red-800 text-sm font-medium rounded-full">
                                                Overdue
                                            </span>
                                        @else
                                            <span class="px-3 py-1 bg-yellow-100 text-yellow-800 text-sm font-medium rounded-full">
                                                Pending
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <p class="text-gray-700">{{ $assignment->description }}</p>
                                </div>

                                <div class="flex justify-between items-center text-sm text-gray-500 mb-4">
                                    <div>
                                        <span class="font-medium">Due:</span> {{ $assignment->due_date->format('M d, Y - H:i') }}
                                        @if($isOverdue && !$isSubmitted)
                                            <span class="text-red-600 ml-2">({{ $assignment->due_date->diffForHumans() }})</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="font-medium">Max Marks:</span> {{ $assignment->max_marks }}
                                    </div>
                                </div>

                                @if($isSubmitted)
                                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                                        <h4 class="font-medium text-gray-900 mb-2">Your Submission</h4>
                                        <p class="text-sm text-gray-600 mb-2">
                                            Submitted on: {{ $submission->submitted_at->format('M d, Y - H:i') }}
                                        </p>
                                        @if($submission->content)
                                            <p class="text-sm text-gray-700 mb-2">{{ $submission->content }}</p>
                                        @endif
                                        @if($submission->feedback)
                                            <div class="mt-3 p-3 bg-blue-50 rounded">
                                                <h5 class="font-medium text-blue-900 mb-1">Teacher Feedback</h5>
                                                <p class="text-sm text-blue-800">{{ $submission->feedback }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <div class="flex justify-between items-center">
                                    <div class="flex space-x-3">
                                        @if($assignment->attachments && count($assignment->attachments) > 0)
                                            <details class="text-blue-600 hover:text-blue-800 text-sm font-medium cursor-pointer">
                                                <summary>📎 View Attachments ({{ count($assignment->attachments) }})</summary>
                                                <div class="mt-2 space-y-1 pl-4">
                                                    @foreach($assignment->attachments as $attachment)
                                                        <a href="{{ asset('storage/' . $attachment['path']) }}" 
                                                           class="block text-blue-600 hover:text-blue-800 text-xs">
                                                            📄 {{ $attachment['name'] }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                    <div class="flex space-x-3">
                                        @if(!$isSubmitted && !$isOverdue)
                                            <a href="{{ route('student.assignment-submit.create', $assignment) }}" 
                                               class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700">
                                                Submit Assignment
                                            </a>
                                        @elseif($isSubmitted && !$submission->isGraded())
                                            <a href="{{ route('student.assignment-submit.create', $assignment) }}" 
                                               class="px-4 py-2 bg-gray-600 text-white text-sm font-medium rounded-md hover:bg-gray-700">
                                                Update Submission
                                            </a>
                                        @endif
                                        <a href="{{ route('student.assignment-submit.create', $assignment) }}" 
                                           class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-6">
                    {{ $assignments->links() }}
                </div>

            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No Assignments</h3>
                        <p class="mt-1 text-sm text-gray-500">No assignments have been posted yet.</p>
                        <div class="mt-6">
                            <a href="{{ route('student.classes') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                View My Classes
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>