<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $batch->name }}</h2>
            <div class="space-x-2">
                @can('batches.edit')
                    <a href="{{ route('batches.edit', $batch) }}" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                @endcan
                @can('batches.delete')
                    <form action="{{ route('batches.destroy', $batch) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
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
                <!-- Batch Details -->
                <div class="md:col-span-2">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Batch Information</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <p class="text-sm text-gray-600">Subject</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->subject }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Branch</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->branch->name }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Teacher</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->teacher->name ?? 'Unassigned' }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Room</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->room ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Status</p>
                                    <span class="inline-block px-3 py-1 text-sm font-medium rounded-full 
                                        {{ $batch->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ ucfirst($batch->status) }}
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Fee Amount</p>
                                    <p class="text-lg font-medium text-gray-900">₹{{ number_format($batch->fee_amount, 2) }}</p>
                                </div>
                            </div>

                            <hr class="my-6">

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <p class="text-sm text-gray-600">Schedule</p>
                                    <p class="text-lg font-medium text-gray-900">
                                        {{ implode(', ', array_map('ucfirst', $batch->getDaysOfWeekArray())) }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Timing</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->start_time }} - {{ $batch->end_time }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Start Date</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->start_date->format('d M Y') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">End Date</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->end_date->format('d M Y') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Max Students</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->max_students ?? 'Unlimited' }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Current Enrollment</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $batch->students->count() }}</p>
                                </div>
                            </div>

                            @if($batch->description)
                                <hr class="my-6">
                                <div>
                                    <p class="text-sm text-gray-600 mb-2">Description</p>
                                    <p class="text-gray-900">{{ $batch->description }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Sidebar Stats -->
                <div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Stats</h3>
                            
                            <div class="space-y-4">
                                <div class="border-l-4 border-blue-500 pl-4">
                                    <p class="text-sm text-gray-600">Total Students</p>
                                    <p class="text-2xl font-bold text-blue-600">{{ $batch->students->count() }}</p>
                                </div>
                                <div class="border-l-4 border-green-500 pl-4">
                                    <p class="text-sm text-gray-600">Enrollments</p>
                                    <p class="text-2xl font-bold text-green-600">{{ $batch->enrollments->count() }}</p>
                                </div>
                                <div class="border-l-4 border-purple-500 pl-4">
                                    <p class="text-sm text-gray-600">Capacity</p>
                                    <p class="text-2xl font-bold text-purple-600">
                                        {{ $batch->max_students ? round(($batch->students->count() / $batch->max_students) * 100) . '%' : 'N/A' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students List -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Enrolled Students</h3>
                    
                    @if($batch->students->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($batch->students as $student)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ $student->user->name }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $student->user->email }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $student->user->phone ?? 'N/A' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 text-xs font-medium rounded-full 
                                                    {{ $student->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                                    {{ ucfirst($student->status) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                                <a href="{{ route('students.show', $student) }}" class="text-blue-600 hover:text-blue-900">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <p class="text-gray-500">No students enrolled in this batch yet</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
