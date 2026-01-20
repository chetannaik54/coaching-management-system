<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $assignment->title }}</h2>
            <div class="space-x-2">
                @can('assignments.edit')
                    <a href="{{ route('assignments.edit', $assignment) }}" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                @endcan
                @can('assignments.delete')
                    <form action="{{ route('assignments.destroy', $assignment) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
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
                <!-- Assignment Details -->
                <div class="md:col-span-2">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Assignment Details</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <p class="text-sm text-gray-600">Batch</p>
                                    <p class="text-lg font-medium text-gray-900">
                                        <a href="{{ route('batches.show', $assignment->batch) }}" class="text-blue-600 hover:text-blue-900">
                                            {{ $assignment->batch->name }}
                                        </a>
                                    </p>
                                </div>

                                <div>
                                    <p class="text-sm text-gray-600">Teacher</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $assignment->teacher->name }}</p>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Due Date</p>
                                        <p class="text-lg font-medium text-gray-900">{{ $assignment->due_date->format('d M Y') }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Max Marks</p>
                                        <p class="text-lg font-medium text-gray-900">{{ $assignment->max_marks }}</p>
                                    </div>
                                </div>

                                <div>
                                    <p class="text-sm text-gray-600">Status</p>
                                    <span class="inline-block px-3 py-1 text-sm font-medium rounded-full 
                                        {{ $assignment->status === 'published' ? 'bg-green-100 text-green-800' : ($assignment->status === 'draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                                        {{ ucfirst($assignment->status) }}
                                    </span>
                                </div>

                                <hr class="my-4">

                                <div>
                                    <p class="text-sm text-gray-600 mb-2">Description</p>
                                    <p class="text-gray-900 whitespace-pre-wrap">{{ $assignment->description }}</p>
                                </div>

                                @if($assignment->attachments && count($assignment->attachments) > 0)
                                    <hr class="my-4">
                                    <div>
                                        <p class="text-sm text-gray-600 mb-2">Attachments</p>
                                        <div class="space-y-2">
                                            @foreach($assignment->attachments as $attachment)
                                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                                                    <span class="text-sm text-gray-700">{{ $attachment['name'] }}</span>
                                                    <a href="{{ asset('storage/' . $attachment['path']) }}" target="_blank" class="text-blue-600 hover:text-blue-900 text-sm font-medium">Download</a>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Stats -->
                <div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Submission Stats</h3>
                            
                            <div class="space-y-4">
                                <div class="border-l-4 border-blue-500 pl-4">
                                    <p class="text-sm text-gray-600">Total Submissions</p>
                                    <p class="text-2xl font-bold text-blue-600">{{ $assignment->submissions->count() }}</p>
                                </div>
                                <div class="border-l-4 border-green-500 pl-4">
                                    <p class="text-sm text-gray-600">Submitted</p>
                                    <p class="text-2xl font-bold text-green-600">{{ $assignment->submissions->where('status', 'submitted')->count() }}</p>
                                </div>
                                <div class="border-l-4 border-orange-500 pl-4">
                                    <p class="text-sm text-gray-600">Pending</p>
                                    <p class="text-2xl font-bold text-orange-600">{{ $assignment->submissions->where('status', 'pending')->count() }}</p>
                                </div>
                                <div class="border-l-4 border-red-500 pl-4">
                                    <p class="text-sm text-gray-600">Overdue</p>
                                    <p class="text-2xl font-bold text-red-600">{{ $assignment->submissions->where('status', 'overdue')->count() }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submissions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Student Submissions</h3>
                    
                    @if($assignment->submissions->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted At</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Marks</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($assignment->submissions as $submission)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ $submission->student->user->name }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $submission->submitted_at ? $submission->submitted_at->format('d M Y H:i') : 'Not submitted' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $submission->marks ?? '-' }} / {{ $assignment->max_marks }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 text-xs font-medium rounded-full 
                                                    {{ $submission->status === 'submitted' ? 'bg-green-100 text-green-800' : ($submission->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                                    {{ ucfirst($submission->status) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                                <a href="#" class="text-blue-600 hover:text-blue-900">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <p class="text-gray-500">No submissions yet</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
