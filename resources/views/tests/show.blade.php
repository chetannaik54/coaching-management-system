<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $test->title }}</h2>
            <div class="space-x-2">
                @can('tests.edit')
                    <a href="{{ route('tests.edit', $test) }}" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                @endcan
                @can('tests.delete')
                    <form action="{{ route('tests.destroy', $test) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                            Delete
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Test Details -->
                <div class="md:col-span-2">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Test Information</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <p class="text-sm text-gray-600">Batch</p>
                                    <p class="text-lg font-medium text-gray-900">
                                        <a href="{{ route('batches.show', $test->batch) }}" class="text-blue-600 hover:text-blue-900">
                                            {{ $test->batch->name }}
                                        </a>
                                    </p>
                                </div>

                                <div>
                                    <p class="text-sm text-gray-600">Teacher</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $test->teacher->name }}</p>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Test Type</p>
                                        <span class="inline-block px-3 py-1 text-sm font-medium rounded-full bg-purple-100 text-purple-800">
                                            {{ ucfirst($test->type) }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Status</p>
                                        <span class="inline-block px-3 py-1 text-sm font-medium rounded-full 
                                            {{ $test->status === 'published' ? 'bg-green-100 text-green-800' : ($test->status === 'draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                                            {{ ucfirst($test->status) }}
                                        </span>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Start Time</p>
                                        <p class="text-lg font-medium text-gray-900">{{ $test->start_time->format('d M Y H:i') }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">End Time</p>
                                        <p class="text-lg font-medium text-gray-900">{{ $test->end_time->format('d M Y H:i') }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Duration</p>
                                        <p class="text-lg font-medium text-gray-900">{{ $test->duration_minutes }} minutes</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Total Marks</p>
                                        <p class="text-lg font-medium text-gray-900">{{ $test->total_marks }}</p>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <div>
                                    <p class="text-sm text-gray-600 mb-2">Description</p>
                                    <p class="text-gray-900 whitespace-pre-wrap">{{ $test->description }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Stats -->
                <div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Test Stats</h3>
                            
                            <div class="space-y-4">
                                <div class="border-l-4 border-blue-500 pl-4">
                                    <p class="text-sm text-gray-600">Total Attempts</p>
                                    <p class="text-2xl font-bold text-blue-600">{{ $test->attempts->count() }}</p>
                                </div>
                                <div class="border-l-4 border-green-500 pl-4">
                                    <p class="text-sm text-gray-600">Completed</p>
                                    <p class="text-2xl font-bold text-green-600">{{ $test->attempts->where('status', 'completed')->count() }}</p>
                                </div>
                                <div class="border-l-4 border-orange-500 pl-4">
                                    <p class="text-sm text-gray-600">In Progress</p>
                                    <p class="text-2xl font-bold text-orange-600">{{ $test->attempts->where('status', 'in_progress')->count() }}</p>
                                </div>
                                <div class="border-l-4 border-red-500 pl-4">
                                    <p class="text-sm text-gray-600">Not Started</p>
                                    <p class="text-2xl font-bold text-red-600">{{ $test->attempts->where('status', 'not_started')->count() }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Test Attempts -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Student Attempts</h3>
                    
                    @if($test->attempts->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Started At</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Completed At</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Marks</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($test->attempts as $attempt)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ $attempt->student->user->name }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $attempt->started_at ? $attempt->started_at->format('d M Y H:i') : '-' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $attempt->completed_at ? $attempt->completed_at->format('d M Y H:i') : '-' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $attempt->marks ?? '-' }} / {{ $test->total_marks }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 text-xs font-medium rounded-full 
                                                    {{ $attempt->status === 'completed' ? 'bg-green-100 text-green-800' : ($attempt->status === 'in_progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                                                    {{ ucfirst(str_replace('_', ' ', $attempt->status)) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <p class="text-gray-500">No attempts yet</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
