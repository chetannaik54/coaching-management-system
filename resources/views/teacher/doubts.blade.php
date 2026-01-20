<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Doubts & Q&A') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if($pendingDoubts->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Pending Doubts ({{ $pendingDoubts->total() }})</h3>
                        <div class="space-y-4">
                            @foreach($pendingDoubts as $doubt)
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">{{ $doubt->subject }}</h4>
                                            <p class="text-sm text-gray-600">From: {{ $doubt->student->name ?? 'Unknown' }}</p>
                                            <p class="text-xs text-gray-500">{{ $doubt->created_at->diffForHumans() }}</p>
                                        </div>
                                        <span class="px-3 py-1 bg-yellow-100 text-yellow-800 text-xs font-medium rounded-full">Pending</span>
                                    </div>
                                    <p class="text-sm text-gray-700 bg-gray-50 p-3 rounded mb-4">{{ $doubt->question }}</p>
                                    
                                    @if($doubt->attachments && count($doubt->attachments) > 0)
                                        <div class="mb-4">
                                            <p class="text-sm font-medium text-gray-700 mb-2">Attachments:</p>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($doubt->attachments as $attachment)
                                                    <a href="{{ asset('storage/' . $attachment) }}" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">
                                                        📎 View Image
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <form action="{{ route('teacher.doubts.answer', $doubt) }}" method="POST" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Your Answer</label>
                                            <textarea name="answer" rows="3" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Provide a detailed answer..."></textarea>
                                        </div>
                                        <div class="flex justify-end">
                                            <button type="submit" class="px-4 py-2 bg-green-600 text-white font-medium rounded-md hover:bg-green-700">
                                                Submit Answer
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-6">{{ $pendingDoubts->links() }}</div>
                    </div>
                </div>
            @endif
            @if($answeredDoubts->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Answered Doubts ({{ $answeredDoubts->total() }})</h3>
                        <div class="space-y-4">
                            @foreach($answeredDoubts as $doubt)
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">{{ $doubt->subject }}</h4>
                                            <p class="text-sm text-gray-600">From: {{ $doubt->student->name ?? 'Unknown' }}</p>
                                        </div>
                                        <span class="px-3 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full">Answered</span>
                                    </div>
                                    <div class="mb-3">
                                        <p class="text-sm text-gray-700 bg-gray-50 p-3 rounded">{{ $doubt->question }}</p>
                                    </div>
                                    <div class="bg-blue-50 p-3 rounded">
                                        <p class="text-sm font-medium text-gray-900 mb-1">Your Answer:</p>
                                        <p class="text-sm text-gray-800">{{ $doubt->answer }}</p>
                                        <p class="text-xs text-gray-500 mt-2">Answered {{ $doubt->answered_at->diffForHumans() }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-6">{{ $answeredDoubts->links() }}</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>