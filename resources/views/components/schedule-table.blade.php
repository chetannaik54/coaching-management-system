<div class="schedule-table-container">
    <!-- Schedule Summary -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
        @php $stats = $getSummaryStats() @endphp
        
        <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
            <div class="text-2xl font-bold text-gray-900">{{ $stats['total_classes'] }}</div>
            <div class="text-sm text-gray-600">Total Classes</div>
        </div>
        
        <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
            <div class="text-2xl font-bold text-gray-900">{{ $stats['total_hours'] }}h</div>
            <div class="text-sm text-gray-600">Weekly Hours</div>
        </div>
        
        <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
            <div class="text-2xl font-bold text-gray-900">{{ $stats['days_with_classes'] }}</div>
            <div class="text-sm text-gray-600">Active Days</div>
        </div>
        
        <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
            <div class="text-2xl font-bold {{ $stats['conflicts_count'] > 0 ? 'text-red-600' : 'text-green-600' }}">
                {{ $stats['conflicts_count'] }}
            </div>
            <div class="text-sm text-gray-600">Conflicts</div>
        </div>
    </div>

    <!-- Legend -->
    <div class="mb-6 flex flex-wrap gap-4 p-4 bg-gray-50 rounded-lg">
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-green-100 border border-green-300 rounded"></div>
            <span class="text-sm text-gray-700">Current Class</span>
        </div>
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-blue-100 border border-blue-300 rounded"></div>
            <span class="text-sm text-gray-700">Next Class</span>
        </div>
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-red-100 border border-red-300 rounded"></div>
            <span class="text-sm text-gray-700">Conflict</span>
        </div>
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-gray-50 border border-gray-200 rounded"></div>
            <span class="text-sm text-gray-700">Today</span>
        </div>
    </div>

    <!-- Conflicts Alert -->
    @if($hasConflicts)
        <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">Schedule Conflicts Detected</h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>{{ count($conflicts) }} {{ Str::plural('conflict', count($conflicts)) }} found in your schedule. Check the highlighted cells below.</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Responsive Table Container -->
    <div class="{{ $getResponsiveClasses() }}">
        <table class="{{ $getTableContainerClasses() }}">
            <!-- Table Header -->
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-300">
                        Time
                    </th>
                    @foreach($days as $day)
                        @php $dayInfo = $getFormattedDay($day) @endphp
                        <th class="px-2 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider border-r border-gray-300 min-w-[120px] {{ $dayInfo['is_today'] ? 'bg-blue-50' : '' }}">
                            <div class="flex flex-col items-center">
                                <span class="{{ $dayInfo['is_today'] ? 'text-blue-700 font-semibold' : '' }}">
                                    {{ $dayInfo['name'] }}
                                </span>
                                <span class="text-xs text-gray-400 mt-1">{{ $dayInfo['date'] }}</span>
                                @if($dayInfo['is_today'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mt-1">
                                        Today
                                    </span>
                                @endif
                            </div>
                        </th>
                    @endforeach
                </tr>
            </thead>

            <!-- Table Body -->
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($timeSlots as $timeSlot)
                    <tr class="hover:bg-gray-50">
                        <!-- Time Column -->
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900 border-r border-gray-300 bg-gray-50">
                            <div class="flex flex-col">
                                <span>{{ $timeSlot }}</span>
                                @if($timeSlot !== 'TBA')
                                    @php
                                        $startTime = \Carbon\Carbon::parse(explode(' - ', $timeSlot)[0]);
                                        $now = now();
                                        $isCurrentHour = $now->format('H:i') >= $startTime->format('H:i') && 
                                                        $now->format('H:i') < $startTime->addHour()->format('H:i');
                                    @endphp
                                    @if($isCurrentHour && $isToday(strtolower($now->format('l'))))
                                        <span class="text-xs text-green-600 font-medium">Now</span>
                                    @endif
                                @endif
                            </div>
                        </td>

                        <!-- Day Columns -->
                        @foreach($days as $day)
                            <td class="{{ $getCellClasses($timeSlot, $day) }}">
                                @php $classes = $getClassesAt($timeSlot, $day) @endphp
                                
                                @if(!empty($classes))
                                    <div class="space-y-1">
                                        @foreach($classes as $class)
                                            <div class="class-item bg-white rounded-md p-2 shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
                                                <!-- Status Badge -->
                                                @php $statusBadge = $getStatusBadge($timeSlot, $day) @endphp
                                                @if($statusBadge)
                                                    <div class="flex justify-between items-start mb-1">
                                                        <span class="{{ $statusBadge['classes'] }}">{{ $statusBadge['text'] }}</span>
                                                    </div>
                                                @endif

                                                <!-- Class Info -->
                                                <div class="class-info">
                                                    <h4 class="text-sm font-semibold text-gray-900 truncate" title="{{ $class['name'] }}">
                                                        {{ $class['name'] }}
                                                    </h4>
                                                    
                                                    @if(isset($class['subject']) && $class['subject'] !== $class['name'])
                                                        <p class="text-xs text-gray-600 truncate" title="{{ $class['subject'] }}">
                                                            {{ $class['subject'] }}
                                                        </p>
                                                    @endif

                                                    <!-- Role-specific information -->
                                                    @if($user->isStudent() && isset($class['teacher_name']))
                                                        <p class="text-xs text-gray-500 truncate" title="Teacher: {{ $class['teacher_name'] }}">
                                                            <svg class="inline w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                                            </svg>
                                                            {{ $class['teacher_name'] }}
                                                        </p>
                                                    @endif

                                                    @if($user->isTeacher() && isset($class['student_count']))
                                                        <p class="text-xs text-gray-500">
                                                            <svg class="inline w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                                            </svg>
                                                            {{ $class['student_count'] }}{{ isset($class['max_students']) ? '/' . $class['max_students'] : '' }}
                                                        </p>
                                                    @endif

                                                    @if(isset($class['room']) && $class['room'])
                                                        <p class="text-xs text-gray-500 truncate" title="Room: {{ $class['room'] }}">
                                                            <svg class="inline w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                                            </svg>
                                                            {{ $class['room'] }}
                                                        </p>
                                                    @endif
                                                </div>

                                                <!-- Conflict Indicator -->
                                                @if($hasConflictAt($timeSlot, $day))
                                                    <div class="mt-1 flex items-center text-red-600">
                                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                                        </svg>
                                                        <span class="text-xs">Conflict</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <!-- Empty cell -->
                                    <div class="h-full min-h-[60px] flex items-center justify-center text-gray-400">
                                        <span class="text-xs">—</span>
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($days) + 1 }}" class="px-6 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 4v10m6-10v10m-6 4h6a2 2 0 002-2V7a2 2 0 00-2-2H8a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                </svg>
                                <p class="text-lg font-medium text-gray-900 mb-2">No Schedule Available</p>
                                <p class="text-sm text-gray-500">There are no classes scheduled at this time.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Mobile-friendly Schedule (shown on small screens) -->
    <div class="lg:hidden mt-6">
        <div class="space-y-4">
            @foreach($days as $day)
                @php $dayInfo = $getFormattedDay($day) @endphp
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm {{ $dayInfo['is_today'] ? 'ring-2 ring-blue-500' : '' }}">
                    <div class="px-4 py-3 border-b border-gray-200 {{ $dayInfo['is_today'] ? 'bg-blue-50' : 'bg-gray-50' }}">
                        <div class="flex justify-between items-center">
                            <h3 class="text-lg font-medium {{ $dayInfo['is_today'] ? 'text-blue-900' : 'text-gray-900' }}">
                                {{ $dayInfo['name'] }}
                            </h3>
                            <div class="text-right">
                                <div class="text-sm text-gray-500">{{ $dayInfo['date'] }}</div>
                                @if($dayInfo['is_today'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        Today
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-4">
                        @php $dayHasClasses = false @endphp
                        @foreach($timeSlots as $timeSlot)
                            @php $classes = $getClassesAt($timeSlot, $day) @endphp
                            @if(!empty($classes))
                                @php $dayHasClasses = true @endphp
                                <div class="mb-4 last:mb-0">
                                    <div class="text-sm font-medium text-gray-700 mb-2">{{ $timeSlot }}</div>
                                    <div class="space-y-2">
                                        @foreach($classes as $class)
                                            <div class="p-3 rounded-lg {{ $getCellClasses($timeSlot, $day) }}">
                                                @php $statusBadge = $getStatusBadge($timeSlot, $day) @endphp
                                                @if($statusBadge)
                                                    <div class="mb-2">
                                                        <span class="{{ $statusBadge['classes'] }}">{{ $statusBadge['text'] }}</span>
                                                    </div>
                                                @endif
                                                
                                                <h4 class="font-semibold text-gray-900">{{ $class['name'] }}</h4>
                                                @if(isset($class['subject']) && $class['subject'] !== $class['name'])
                                                    <p class="text-sm text-gray-600">{{ $class['subject'] }}</p>
                                                @endif
                                                
                                                <div class="mt-2 space-y-1">
                                                    @if($user->isStudent() && isset($class['teacher_name']))
                                                        <p class="text-sm text-gray-500">Teacher: {{ $class['teacher_name'] }}</p>
                                                    @endif
                                                    @if($user->isTeacher() && isset($class['student_count']))
                                                        <p class="text-sm text-gray-500">Students: {{ $class['student_count'] }}{{ isset($class['max_students']) ? '/' . $class['max_students'] : '' }}</p>
                                                    @endif
                                                    @if(isset($class['room']) && $class['room'])
                                                        <p class="text-sm text-gray-500">Room: {{ $class['room'] }}</p>
                                                    @endif
                                                </div>
                                                
                                                @if($hasConflictAt($timeSlot, $day))
                                                    <div class="mt-2 flex items-center text-red-600">
                                                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                                        </svg>
                                                        <span class="text-sm">Schedule Conflict</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                        
                        @if(!$dayHasClasses)
                            <p class="text-gray-500 text-center py-8">No classes scheduled</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<style>
/* Custom styles for the schedule table */
.schedule-table-container .schedule-cell {
    transition: all 0.2s ease-in-out;
}

.schedule-table-container .schedule-cell:hover {
    transform: translateY(-1px);
}

.schedule-table-container .current-class {
    animation: pulse-green 2s infinite;
}

.schedule-table-container .next-class {
    animation: pulse-blue 2s infinite;
}

.schedule-table-container .conflict-cell {
    animation: pulse-red 2s infinite;
}

@keyframes pulse-green {
    0%, 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
    50% { box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.1); }
}

@keyframes pulse-blue {
    0%, 100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4); }
    50% { box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); }
}

@keyframes pulse-red {
    0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
    50% { box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1); }
}

.schedule-table-container .class-item {
    transition: all 0.2s ease-in-out;
}

.schedule-table-container .class-item:hover {
    transform: scale(1.02);
}

/* Responsive table improvements */
@media (max-width: 1024px) {
    .schedule-table-container table {
        font-size: 0.875rem;
    }
    
    .schedule-table-container .class-item {
        padding: 0.5rem;
    }
}

@media (max-width: 768px) {
    .schedule-table-container table {
        min-width: 800px;
    }
}
</style>