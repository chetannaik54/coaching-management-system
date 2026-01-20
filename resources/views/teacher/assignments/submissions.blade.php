@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $assignment->title }}</h1>
                <p class="text-gray-600 mt-1">{{ $assignment->batch->name }} - Max Marks: {{ $assignment->max_marks }}</p>
            </div>
            <a href="{{ route('teacher.assignments.index') }}" class="text-blue-600 hover:text-blue-900">
                ← Back to Assignments
            </a>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Total Submissions</div>
                <div class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['total_submissions'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Pending</div>
                <div class="text-3xl font-bold text-orange-600 mt-2">{{ $stats['pending'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Graded</div>
                <div class="text-3xl font-bold text-green-600 mt-2">{{ $stats['graded'] }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Average Marks</div>
                <div class="text-3xl font-bold text-blue-600 mt-2">
                    {{ $stats['average_marks'] ? number_format($stats['average_marks'], 1) : 'N/A' }}
                </div>
            </div>
        </div>

        <!-- Submissions Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            @if($submissions->count() > 0)
            <table class="w-full">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Student</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Submitted</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Marks</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Graded By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($submissions as $submission)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">{{ $submission->student->name }}</div>
                            <div class="text-sm text-gray-600">{{ $submission->student->email }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $submission->created_at->format('M d, Y H:i') }}
                            @if($submission->created_at->isAfter($assignment->due_date))
                            <span class="text-red-600 text-xs">(Late)</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-medium
                                @if($submission->status === 'submitted') bg-orange-100 text-orange-800
                                @elseif($submission->status === 'graded') bg-green-100 text-green-800
                                @else bg-blue-100 text-blue-800
                                @endif">
                                {{ ucfirst($submission->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            @if($submission->marks_obtained !== null)
                            <span class="font-medium text-gray-900">{{ $submission->marks_obtained }}/{{ $assignment->max_marks }}</span>
                            @else
                            <span class="text-gray-500">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $submission->gradedBy->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <a href="{{ route('teacher.assignments.grade', $submission) }}" 
                               class="text-blue-600 hover:text-blue-900">
                                {{ $submission->status === 'submitted' ? 'Grade' : 'Edit' }}
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Pagination -->
            <div class="px-6 py-4 border-t">
                {{ $submissions->links() }}
            </div>
            @else
            <div class="p-6 text-center text-gray-600">
                <p>No submissions found.</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
