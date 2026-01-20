<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Classes') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            @if($myBatches->count() > 0)
                <!-- Weekly Schedule Section -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-6">Weekly Schedule</h3>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="text-left py-3 px-4 font-medium text-gray-900">Day</th>
                                        <th class="text-left py-3 px-4 font-medium text-gray-900">Classes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day)
                                        <tr class="{{ strtolower(now()->format('l')) === $day ? 'bg-blue-50' : '' }}">
                                            <td class="py-4 px-4 font-medium text-gray-900 capitalize">
                                                {{ $day }}
                                                @if(strtolower(now()->format('l')) === $day)
                                                    <span class="ml-2 px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded-full">Today</span>
                                                @endif
                                            </td>
                                            <td class="py-4 px-4">
                                                @if(isset($schedule[$day]) && count($schedule[$day]) > 0)
                                                    <div class="space-y-2">
                                                        @foreach($schedule[$day] as $class)
                                                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                                                <div class="flex-1">
                                                                    <h4 class="font-medium text-gray-900">{{ $class->name }}</h4>
                                                                    <p class="text-sm text-gray-600">{{ $class->subject }}</p>
                                                                    <p class="text-sm text-gray-500">
                                                                        Teacher: {{ $class->teacher->name ?? 'TBA' }}
                                                                    </p>
                                                                </div>
                                                                <div class="text-right">
                                                                    <p class="text-sm font-medium text-gray-900">
                                                                        {{ $class->start_time }} - {{ $class->end_time }}
                                                                    </p>
                                                                    @if($class->room)
                                                                        <p class="text-sm text-gray-500">{{ $class->room }}</p>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-gray-500 text-sm">No classes scheduled</p>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- My Classes Grid -->
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-4">My Classes</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($myBatches as $batch)
                            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow">
                                <div class="p-6">
                                    <!-- Batch Header -->
                                    <div class="flex justify-between items-start mb-4">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-900">{{ $batch->name }}</h3>
                                            <p class="text-sm text-gray-600">{{ $batch->subject }}</p>
                                        </div>
                                        <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">
                                            Active
                                        </span>
                                    </div>

                                    <!-- Teacher Info -->
                                    <div class="mb-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="flex-shrink-0">
                                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                                    <span class="text-xs font-medium text-white">
                                                        {{ $batch->teacher ? substr($batch->teacher->name, 0, 2) : 'T' }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium text-gray-900">
                                                    {{ $batch->teacher->name ?? 'Teacher Not Assigned' }}
                                                </p>
                                                <p class="text-xs text-gray-500">Instructor</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Class Details -->
                                    <div class="space-y-2 mb-4">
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
                                            {{ $batch->getDaysOfWeekArray() ? implode(', ', array_map('ucfirst', $batch->getDaysOfWeekArray())) : 'N/A' }}
                                        </div>

                                        @if($batch->room)
                                            <div class="flex items-center text-sm text-gray-600">
                                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                </svg>
                                                {{ $batch->room }}
                                            </div>
                                        @endif

                                        <div class="flex items-center text-sm text-gray-600">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                            </svg>
                                            {{ $batch->students->count() }}/{{ $batch->max_students }} Students
                                        </div>
                                    </div>

                                    <!-- Description -->
                                    @if($batch->description)
                                        <div class="mb-4">
                                            <p class="text-sm text-gray-600">{{ Str::limit($batch->description, 100) }}</p>
                                        </div>
                                    @endif

                                    <!-- Action Buttons -->
                                    <div class="flex space-x-2">
                                        <a href="{{ route('student.study-materials') }}" 
                                           class="flex-1 bg-gray-600 hover:bg-gray-700 text-white text-center py-2 px-4 rounded-md text-sm font-medium transition-colors">
                                            Materials
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

            @else
                <!-- No Classes State -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No Classes Enrolled</h3>
                        <p class="mt-1 text-sm text-gray-500">You are not currently enrolled in any classes.</p>
                        <div class="mt-6">
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                <svg class="mr-2 -ml-1 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                Contact Administrator
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>