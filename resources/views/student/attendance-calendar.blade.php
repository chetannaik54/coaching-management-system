<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Attendance') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Attendance Summary by Batch -->
            @if(count($batchStats) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($batchStats as $stat)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-medium text-gray-900">{{ $stat['batch']->name }}</h3>
                                    <span class="text-2xl font-bold {{ $stat['percentage'] >= 75 ? 'text-green-600' : ($stat['percentage'] >= 50 ? 'text-yellow-600' : 'text-red-600') }}">
                                        {{ $stat['percentage'] }}%
                                    </span>
                                </div>
                                
                                <div class="mb-4">
                                    <div class="flex justify-between text-sm text-gray-600 mb-1">
                                        <span>Present: {{ $stat['present'] }}</span>
                                        <span>Total: {{ $stat['total'] }}</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="h-2 rounded-full {{ $stat['percentage'] >= 75 ? 'bg-green-500' : ($stat['percentage'] >= 50 ? 'bg-yellow-500' : 'bg-red-500') }}" 
                                             style="width: {{ $stat['percentage'] }}%"></div>
                                    </div>
                                </div>
                                
                                <div class="text-sm text-gray-600">
                                    <p>Subject: {{ $stat['batch']->subject }}</p>
                                    <p>Teacher: {{ $stat['batch']->teacher->name ?? 'TBA' }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <p class="text-yellow-800">No batch statistics available. This could mean:</p>
                    <ul class="list-disc list-inside text-yellow-700 mt-2">
                        <li>You are not enrolled in any active batches</li>
                        <li>No attendance has been marked yet</li>
                        <li>There may be a data synchronization issue</li>
                    </ul>
                </div>
            @endif

            <!-- Unified Calendar View for All Batches -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Combined Attendance Calendar</h3>
                    
                    @php
                        $currentMonth = now()->month;
                        $currentYear = now()->year;
                        $firstDay = Carbon\Carbon::create($currentYear, $currentMonth, 1);
                        $daysInMonth = $firstDay->daysInMonth;
                        $startingDayOfWeek = $firstDay->dayOfWeek;
                    @endphp

                    <div class="mb-4 flex justify-between items-center flex-wrap gap-4">
                        <h4 class="text-sm font-medium text-gray-700">{{ $firstDay->format('F Y') }}</h4>
                        <div class="flex gap-2 text-xs flex-wrap">
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 bg-green-500 rounded"></span> Present
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 bg-red-500 rounded"></span> Absent
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 bg-yellow-500 rounded"></span> Late
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 bg-blue-500 rounded"></span> Excused
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="w-3 h-3 bg-gray-300 rounded"></span> No Class
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 gap-1">
                        <!-- Day headers -->
                        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day)
                            <div class="text-center font-semibold text-gray-600 text-sm py-2">{{ $day }}</div>
                        @endforeach

                        <!-- Empty cells for days before month starts -->
                        @for($i = 0; $i < $startingDayOfWeek; $i++)
                            <div class="aspect-square bg-gray-50 rounded"></div>
                        @endfor

                        <!-- Days of month -->
                        @for($day = 1; $day <= $daysInMonth; $day++)
                            @php
                                $date = Carbon\Carbon::create($currentYear, $currentMonth, $day);
                                $dateString = $date->format('Y-m-d');
                                $dayAttendances = $attendanceRecords->filter(function($record) use ($dateString) {
                                    return $record->date->format('Y-m-d') === $dateString;
                                });
                                
                                // Determine the status to show (priority: present > late > absent > excused > no class)
                                $statusColor = 'bg-gray-300';
                                $statusText = '-';
                                $attendanceDetails = [];
                                
                                if ($dayAttendances->count() > 0) {
                                    // Collect all attendance records for this day
                                    foreach ($dayAttendances as $att) {
                                        $attendanceDetails[] = [
                                            'batch' => $att->batch->name ?? 'Unknown',
                                            'status' => $att->status,
                                            'notes' => $att->notes
                                        ];
                                    }
                                    
                                    // Determine priority status
                                    if ($dayAttendances->where('status', 'present')->count() > 0) {
                                        $statusColor = 'bg-green-500';
                                        $statusText = 'P';
                                    } elseif ($dayAttendances->where('status', 'late')->count() > 0) {
                                        $statusColor = 'bg-yellow-500';
                                        $statusText = 'L';
                                    } elseif ($dayAttendances->where('status', 'absent')->count() > 0) {
                                        $statusColor = 'bg-red-500';
                                        $statusText = 'A';
                                    } elseif ($dayAttendances->where('status', 'excused')->count() > 0) {
                                        $statusColor = 'bg-blue-500';
                                        $statusText = 'E';
                                    }
                                }
                            @endphp
                            
                            <div class="aspect-square rounded border border-gray-200 flex items-center justify-center cursor-pointer hover:shadow-md transition group relative"
                                 title="{{ $dayAttendances->count() > 0 ? $dayAttendances->count() . ' class(es)' : 'No attendance' }}">
                                <div class="text-center">
                                    <div class="text-xs font-semibold text-gray-600">{{ $day }}</div>
                                    <div class="w-5 h-5 rounded-full {{ $statusColor }} flex items-center justify-center text-white text-xs font-bold mx-auto mt-1">
                                        {{ $statusText }}
                                    </div>
                                </div>
                                
                                @if($dayAttendances->count() > 0)
                                    <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 bg-gray-900 text-white text-xs rounded py-2 px-3 whitespace-nowrap opacity-0 group-hover:opacity-100 transition z-10 max-w-xs">
                                        <div class="font-semibold mb-1">{{ $date->format('M d, Y') }}</div>
                                        @foreach($attendanceDetails as $detail)
                                            <div class="text-xs mb-1">
                                                <span class="font-medium">{{ $detail['batch'] }}:</span> {{ ucfirst($detail['status']) }}
                                                @if($detail['notes'])
                                                    <br><span class="text-gray-300">{{ $detail['notes'] }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endfor
                    </div>
                </div>
            </div>

            <!-- Attendance Statistics -->
            @if($attendanceRecords->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-6">Overall Statistics</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div class="text-center p-4 bg-gray-50 rounded-lg">
                                <div class="text-2xl font-bold text-gray-900">{{ $attendanceRecords->count() }}</div>
                                <div class="text-sm text-gray-500 mt-1">Total Sessions</div>
                            </div>
                            <div class="text-center p-4 bg-green-50 rounded-lg">
                                <div class="text-2xl font-bold text-green-600">{{ $attendanceRecords->where('status', 'present')->count() }}</div>
                                <div class="text-sm text-gray-500 mt-1">Present</div>
                            </div>
                            <div class="text-center p-4 bg-red-50 rounded-lg">
                                <div class="text-2xl font-bold text-red-600">{{ $attendanceRecords->where('status', 'absent')->count() }}</div>
                                <div class="text-sm text-gray-500 mt-1">Absent</div>
                            </div>
                            <div class="text-center p-4 bg-yellow-50 rounded-lg">
                                <div class="text-2xl font-bold text-yellow-600">{{ $attendanceRecords->where('status', 'late')->count() }}</div>
                                <div class="text-sm text-gray-500 mt-1">Late</div>
                            </div>
                            <div class="text-center p-4 bg-blue-50 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600">{{ $attendanceRecords->where('status', 'excused')->count() }}</div>
                                <div class="text-sm text-gray-500 mt-1">Excused</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Attendance Guidelines -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">Attendance Guidelines</h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <ul class="list-disc list-inside space-y-1">
                                <li>Minimum 75% attendance is required for course completion</li>
                                <li>Late arrivals (more than 15 minutes) are marked as "Late"</li>
                                <li>Contact your teacher for any attendance discrepancies</li>
                                <li>Medical leave requires proper documentation</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
