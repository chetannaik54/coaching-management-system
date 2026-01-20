<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Tests') }}</h2>
            <a href="#" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                Create Test
            </a>
        </div>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Filters -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Batch</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <option value="">All Batches</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <option value="">All</option>
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">&nbsp;</label>
                            <button class="w-full px-4 py-2 bg-blue-600 text-white rounded-md text-sm font-medium hover:bg-blue-700">
                                Filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tests List -->
            <div class="space-y-4">
                @if($tests->count() > 0)
                    @foreach($tests as $test)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div class="flex-1">
                                        <h3 class="text-lg font-semibold text-gray-900">{{ $test->title }}</h3>
                                        <p class="text-sm text-gray-600 mt-1">{{ $test->batch->name }} • {{ $test->teacher->name }}</p>
                                    </div>
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-medium rounded-full">
                                        {{ ucfirst($test->status) }}
                                    </span>
                                </div>
                                <p class="text-gray-700 mb-4">{{ Str::limit($test->description, 150) }}</p>
                                <div class="flex justify-between items-center">
                                    <div class="text-sm text-gray-600">
                                        <span class="font-medium">Start:</span> {{ $test->start_time->format('M d, Y H:i') }}
                                        <span class="ml-4"><span class="font-medium">Duration:</span> {{ $test->duration_minutes }} mins</span>
                                        <span class="ml-4"><span class="font-medium">Total Marks:</span> {{ $test->total_marks }}</span>
                                        <span class="ml-4"><span class="font-medium">Attempts:</span> {{ $test->attempts->count() }}</span>
                                    </div>
                                    <a href="#" class="text-blue-600 hover:text-blue-900 text-sm font-medium">View Details</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    <div class="mt-6">{{ $tests->links() }}</div>
                @else
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-12 text-center">
                            <h3 class="text-sm font-medium text-gray-900">No Tests</h3>
                            <p class="mt-1 text-sm text-gray-500">Create your first test.</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
