<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Submit Assignment: ') . $assignment->title }}
            </h2>
            <a href="{{ route('student.assignments') }}" class="text-blue-600 hover:text-blue-800">
                Back to Assignments
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Assignment Details -->
                <div class="lg:col-span-2">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Assignment Details</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Title</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $assignment->title }}</p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-500">Description</label>
                                    <p class="mt-1 text-sm text-gray-900 whitespace-pre-wrap">{{ $assignment->description }}</p>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Due Date</label>
                                        <p class="mt-1 text-sm text-gray-900">
                                            {{ $assignment->due_date->format('M d, Y h:i A') }}
                                            @if($assignment->due_date->isPast())
                                                <span class="ml-2 text-xs text-red-600 font-medium">(Overdue)</span>
                                            @else
                                                <span class="ml-2 text-xs text-green-600 font-medium">({{ $assignment->due_date->diffForHumans() }})</span>
                                            @endif
                                        </p>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Max Marks</label>
                                        <p class="mt-1 text-sm text-gray-900">{{ $assignment->max_marks }}</p>
                                    </div>
                                </div>

                                @if($assignment->attachments && count($assignment->attachments) > 0)
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500 mb-2">Attachments</label>
                                        <div class="space-y-2">
                                            @foreach($assignment->attachments as $attachment)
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

                    <!-- Submission Form -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                {{ $existingSubmission ? 'Update Submission' : 'Submit Assignment' }}
                            </h3>
                            
                            <form method="POST" action="{{ route('student.assignment-submit.store', $assignment) }}" enctype="multipart/form-data" class="space-y-6">
                                @csrf

                                <!-- Content -->
                                <div>
                                    <label for="content" class="block text-sm font-medium text-gray-700">Your Answer / Content</label>
                                    <textarea id="content" name="content" rows="8" 
                                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm @error('content') border-red-500 @enderror"
                                              placeholder="Write your assignment answer here...">{{ old('content', $existingSubmission?->content) }}</textarea>
                                    @error('content')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- File Attachments -->
                                <div>
                                    <label for="attachments" class="block text-sm font-medium text-gray-700">Attachments (Optional)</label>
                                    <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md hover:border-gray-400 transition">
                                        <div class="space-y-1 text-center">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-12l-3.172-3.172a4 4 0 00-5.656 0L28 20M9 20l3.172-3.172a4 4 0 015.656 0L28 20" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                            </svg>
                                            <div class="flex text-sm text-gray-600">
                                                <label for="attachments" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                                    <span>Upload files</span>
                                                    <input id="attachments" name="attachments[]" type="file" class="sr-only" multiple accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.zip">
                                                </label>
                                                <p class="pl-1">or drag and drop</p>
                                            </div>
                                            <p class="text-xs text-gray-500">PNG, JPG, PDF, DOC up to 5MB each</p>
                                        </div>
                                    </div>
                                    @error('attachments.*')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                @if($existingSubmission && $existingSubmission->attachments && count($existingSubmission->attachments) > 0)
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Previously Uploaded Files</label>
                                        <div class="space-y-2">
                                            @foreach($existingSubmission->attachments as $index => $attachment)
                                                <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                                                    <a href="{{ asset('storage/' . $attachment['path']) }}" 
                                                       class="text-blue-600 hover:text-blue-800 text-sm flex items-center">
                                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                        {{ $attachment['name'] }}
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- Submit Button -->
                                <div class="flex justify-end space-x-3">
                                    <a href="{{ route('student.assignments') }}" 
                                       class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                                        Cancel
                                    </a>
                                    <button type="submit" 
                                            class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">
                                        {{ $existingSubmission ? 'Update Submission' : 'Submit Assignment' }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Submission Status -->
                <div class="space-y-6">
                    @if($existingSubmission)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Submission Status</h3>
                                
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Status</label>
                                        <p class="mt-1">
                                            <span class="px-3 py-1 text-sm font-semibold rounded-full 
                                                {{ $existingSubmission->status === 'graded' ? 'bg-green-100 text-green-800' : 
                                                   ($existingSubmission->status === 'late' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') }}">
                                                {{ ucfirst($existingSubmission->status) }}
                                            </span>
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Submitted At</label>
                                        <p class="mt-1 text-sm text-gray-900">{{ $existingSubmission->submitted_at->format('M d, Y h:i A') }}</p>
                                    </div>

                                    @if($existingSubmission->isGraded())
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Marks Obtained</label>
                                            <p class="mt-1 text-sm text-gray-900">
                                                {{ $existingSubmission->marks_obtained }} / {{ $assignment->max_marks }}
                                                <span class="text-xs text-gray-500">({{ $existingSubmission->getPercentage() }}%)</span>
                                            </p>
                                        </div>

                                        @if($existingSubmission->feedback)
                                            <div>
                                                <label class="block text-sm font-medium text-gray-500">Feedback</label>
                                                <p class="mt-1 text-sm text-gray-900 bg-gray-50 p-3 rounded">{{ $existingSubmission->feedback }}</p>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">First Submission</h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <p>Submit your assignment before the due date to avoid late submission penalties.</p>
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
