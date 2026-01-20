<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Doubts & Q&A') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Ask New Doubt -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Ask a New Doubt</h3>
                    <form action="{{ route('student.doubts.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>
                                <select name="batch_id" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Choose a class...</option>
                                    @foreach($myBatches as $batch)
                                        <option value="{{ $batch->id }}">{{ $batch->name }} - {{ $batch->subject }}</option>
                                    @endforeach
                                </select>
                                @error('batch_id')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Subject/Topic</label>
                                <input type="text" name="subject" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="e.g., Algebra - Quadratic Equations">
                                @error('subject')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Your Question</label>
                            <textarea name="question" rows="4" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Describe your doubt in detail..."></textarea>
                            @error('question')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Attach Image (Optional)</label>
                            <input type="file" name="attachments[]" accept="image/*" multiple class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">Max 5MB per image</p>
                            @error('attachments.*')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700">
                                Submit Doubt
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- My Doubts -->
            @if($doubts->count() > 0)
                <div class="space-y-6">
                    @foreach($doubts as $doubt)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-gray-900">{{ $doubt->subject }}</h3>
                                        <p class="text-sm text-gray-600">{{ $doubt->batch->name }} • {{ $doubt->batch->subject }}</p>
                                        <p class="text-sm text-gray-500">Asked {{ $doubt->created_at->diffForHumans() }}</p>
                                    </div>
                                    <span class="px-3 py-1 text-sm font-medium rounded-full 
                                        {{ $doubt->status === 'answered' ? 'bg-green-100 text-green-800' : 
                                           ($doubt->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                                        {{ ucfirst($doubt->status) }}
                                    </span>
                                </div>

                                <div class="mb-4">
                                    <h4 class="font-medium text-gray-900 mb-2">Your Question:</h4>
                                    <p class="text-gray-700 bg-gray-50 p-3 rounded-lg">{{ $doubt->question }}</p>
                                </div>

                                @if($doubt->answer)
                                    <div class="mb-4">
                                        <h4 class="font-medium text-gray-900 mb-2">Teacher's Answer:</h4>
                                        <div class="bg-blue-50 p-4 rounded-lg">
                                            <p class="text-gray-800 mb-2">{{ $doubt->answer }}</p>
                                            <div class="flex items-center text-sm text-gray-600">
                                                <span class="font-medium">Answered by:</span>
                                                <span class="ml-1">{{ $doubt->answeredBy->name ?? 'Teacher' }}</span>
                                                <span class="mx-2">•</span>
                                                <span>{{ $doubt->answered_at->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="flex justify-between items-center">
                                    <div class="text-sm text-gray-500">
                                        @if($doubt->status === 'pending')
                                            Waiting for teacher response...
                                        @elseif($doubt->status === 'answered')
                                            Resolved
                                        @endif
                                    </div>
                                    <div class="flex space-x-3">
                                        @if($doubt->status === 'answered')
                                            <button class="text-green-600 hover:text-green-800 text-sm font-medium">
                                                ✓ Mark as Helpful
                                            </button>
                                        @endif
                                        <button class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-6">
                    {{ $doubts->links() }}
                </div>

            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No Doubts Yet</h3>
                        <p class="mt-1 text-sm text-gray-500">You haven't asked any doubts yet. Use the form above to ask your first question!</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>