<x-app-layout>
    <x-slot name="header">
        <h1 class="text-3xl font-bold text-gray-900">Assignment Grading</h1>
        <p class="text-gray-600 mt-1">Manage and grade student assignments</p>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-gray-600 text-sm font-medium">Total Assignments</div>
                    <div class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['total_assignments'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-gray-600 text-sm font-medium">Pending Grading</div>
                    <div class="text-3xl font-bold text-orange-600 mt-2">{{ $stats['pending_grading'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-gray-600 text-sm font-medium">Graded</div>
                    <div class="text-3xl font-bold text-green-600 mt-2">{{ $stats['graded'] }}</div>
                </div>
            </div>

            <!-- Assignments Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                @if($assignments->count() > 0)
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Assignment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Batch</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Due Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Submissions</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Pending</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($assignments as $assignment)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900">{{ $assignment->title }}</div>
                                <div class="text-sm text-gray-600">Max Marks: {{ $assignment->max_marks }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $assignment->batch->name }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $assignment->due_date->format('M d, Y') }}
                                @if($assignment->due_date->isPast())
                                <span class="text-red-600 text-xs">(Overdue)</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    {{ $assignment->submissions->count() }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-3 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                    {{ $assignment->submissions->where('status', 'submitted')->count() }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('teacher.assignments.submissions', $assignment) }}" 
                                   class="text-blue-600 hover:text-blue-900">
                                    Grade
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Pagination -->
                <div class="px-6 py-4 border-t">
                    {{ $assignments->links() }}
                </div>
                @else
                <div class="p-6 text-center text-gray-600">
                    <p>No assignments found.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
