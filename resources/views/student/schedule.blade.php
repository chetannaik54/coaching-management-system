<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Schedule') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Weekly Timetable -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Weekly Timetable</h3>
                    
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

            <!-- Today's Classes (if any) -->
            @php
                $today = strtolower(now()->format('l'));
                $todaysClasses = $schedule[$today] ?? [];
            @endphp
            
            @if(count($todaysClasses) > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Today's Classes</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($todaysClasses as $class)
                                <div class="border-l-4 border-blue-500 bg-blue-50 p-4 rounded-r-lg">
                                    <div class="flex justify-between items-start mb-2">
                                        <h4 class="font-semibold text-gray-900">{{ $class->name }}</h4>
                                        <span class="text-sm font-medium text-blue-600">
                                            {{ $class->start_time }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-600 mb-1">{{ $class->subject }}</p>
                                    <p class="text-sm text-gray-500">{{ $class->teacher->name ?? 'TBA' }}</p>
                                    @if($class->room)
                                        <p class="text-sm text-gray-500">Room: {{ $class->room }}</p>
                                    @endif
                                    
                                    @php
                                        $classTime = now()->setTimeFromTimeString($class->start_time);
                                        $isUpcoming = $classTime->isFuture();
                                        $isOngoing = now()->between(
                                            now()->setTimeFromTimeString($class->start_time),
                                            now()->setTimeFromTimeString($class->end_time)
                                        );
                                    @endphp
                                    
                                    @if($isOngoing)
                                        <div class="mt-2">
                                            <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">
                                                Ongoing
                                            </span>
                                        </div>
                                    @elseif($isUpcoming)
                                        <div class="mt-2">
                                            <span class="px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded-full">
                                                Starts in {{ $classTime->diffForHumans() }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Quick Actions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                    <div class="flex flex-wrap gap-4">
                        <a href="{{ route('student.classes') }}" 
                           class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition ease-in-out duration-150">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            View All Classes
                        </a>
                        
                        <a href="{{ route('student.attendance') }}" 
                           class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition ease-in-out duration-150">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Check Attendance
                        </a>
                        
                        <a href="{{ route('student.assignments') }}" 
                           class="inline-flex items-center px-4 py-2 bg-yellow-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-700 transition ease-in-out duration-150">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                            </svg>
                            View Assignments
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>