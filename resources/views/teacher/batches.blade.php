<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Batches') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            @if($myBatches->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($myBatches as $batch)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900">{{ $batch->name }}</h3>
                                        <p class="text-sm text-gray-600">{{ $batch->subject }}</p>
                                    </div>
                                    <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">Active</span>
                                </div>

                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center text-sm text-gray-600">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                        </svg>
                                        {{ $batch->students->count() }} Students
                                    </div>
                                    
                                    <div class="flex items-center text-sm text-gray-600">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        {{ $batch->start_time }} - {{ $batch->end_time }}
                                    </div>

                                    <div class="flex items-center text-sm text-gray-600">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 4v10a2 2 0 002 2h4a2 2 0 002-2V11m-6 0h6m-6 0l-1.5-1.5m7.5 1.5L16.5 9.5"></path>
                                        </svg>
                                        {{ is_array($batch->days_of_week) ? implode(', ', array_map('ucfirst', $batch->days_of_week)) : $batch->days_of_week }}
                                    </div>
                                </div>

                                <div class="flex space-x-2 mb-4">
                                    <a href="{{ route('teacher.schedule') }}" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-center py-2 px-4 rounded-md text-sm font-medium transition-colors">
                                        View Schedule
                                    </a>
                                    <a href="{{ route('teacher.assignments.index') }}" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white text-center py-2 px-4 rounded-md text-sm font-medium transition-colors">
                                        Assignments
                                    </a>
                                </div>

                                <!-- Students List -->
                                @if($batch->students->count() > 0)
                                    <div class="border-t pt-4">
                                        <h4 class="text-sm font-semibold text-gray-900 mb-3">Students</h4>
                                        <div class="space-y-2 max-h-48 overflow-y-auto">
                                            @foreach($batch->students as $student)
                                                <div class="flex items-center justify-between p-2 bg-gray-50 rounded text-sm">
                                                    <div>
                                                        <p class="font-medium text-gray-900">{{ $student->user->name ?? $student->name }}</p>
                                                        <p class="text-xs text-gray-600">{{ $student->user->email ?? 'N/A' }}</p>
                                                    </div>
                                                    <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded">
                                                        {{ $student->enrollment->status ?? 'Active' }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No Batches Assigned</h3>
                        <p class="mt-1 text-sm text-gray-500">You are not assigned to any batches yet.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>