<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Attendance Overview') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <!-- Today's Stats -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-medium text-gray-900">Today's Attendance</h3>
                                <p class="text-2xl font-bold text-blue-600">{{ $stats['today']['attendance_percentage'] ?? 0 }}%</p>
                                <p class="text-sm text-gray-500">
                                    {{ $stats['today']['present_count'] ?? 0 }} present of {{ $stats['today']['total_sessions'] ?? 0 }} sessions
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- This Week's Stats -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-medium text-gray-900">This Week</h3>
                                <p class="text-2xl font-bold text-green-600">{{ $stats['this_week']['attendance_percentage'] ?? 0 }}%</p>
                                <p class="text-sm text-gray-500">
                                    {{ $stats['this_week']['present_count'] ?? 0 }} present of {{ $stats['this_week']['total_sessions'] ?? 0 }} sessions
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- This Month's Stats -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-medium text-gray-900">This Month</h3>
                                <p class="text-2xl font-bold text-purple-600">{{ $stats['this_month']['attendance_percentage'] ?? 0 }}%</p>
                                <p class="text-sm text-gray-500">
                                    {{ $stats['this_month']['present_count'] ?? 0 }} present of {{ $stats['this_month']['total_sessions'] ?? 0 }} sessions
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alerts Section -->
            @if($alerts->count() > 0)
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Attendance Alerts</h3>
                    <div class="space-y-3">
                        @foreach($alerts->take(5) as $alert)
                        <div class="flex items-center p-3 rounded-lg {{ $alert['severity'] === 'critical' ? 'bg-red-50 border border-red-200' : ($alert['severity'] === 'high' ? 'bg-orange-50 border border-orange-200' : 'bg-yellow-50 border border-yellow-200') }}">
                            <div class="flex-shrink-0">
                                <svg class="w-5 h-5 {{ $alert['severity'] === 'critical' ? 'text-red-500' : ($alert['severity'] === 'high' ? 'text-orange-500' : 'text-yellow-500') }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                </svg>
                            </div>
                            <div class="ml-3 flex-1">
                                <p class="text-sm font-medium {{ $alert['severity'] === 'critical' ? 'text-red-800' : ($alert['severity'] === 'high' ? 'text-orange-800' : 'text-yellow-800') }}">
                                    {{ $alert['student_name'] }}
                                </p>
                                <p class="text-sm {{ $alert['severity'] === 'critical' ? 'text-red-600' : ($alert['severity'] === 'high' ? 'text-orange-600' : 'text-yellow-600') }}">
                                    {{ $alert['message'] }}
                                </p>
                            </div>
                            <div class="ml-3">
                                <a href="{{ route('admin.attendance.student-details', $alert['student_id']) }}" class="text-sm font-medium {{ $alert['severity'] === 'critical' ? 'text-red-600 hover:text-red-500' : ($alert['severity'] === 'high' ? 'text-orange-600 hover:text-orange-500' : 'text-yellow-600 hover:text-yellow-500') }}">
                                    View Details
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @if($alerts->count() > 5)
                    <div class="mt-4">
                        <a href="{{ route('admin.attendance.reports', ['report_type' => 'low_attendance']) }}" class="text-sm font-medium text-blue-600 hover:text-blue-500">
                            View all {{ $alerts->count() }} alerts →
                        </a>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Quick Actions -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <a href="{{ route('admin.attendance.student') }}" class="bg-white p-6 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-900">Student Attendance</h3>
                            <p class="text-xs text-gray-500">View & manage records</p>
                        </div>
                    </div>
                </a>

                <a href="{{ route('admin.attendance.reports') }}" class="bg-white p-6 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-900">Reports</h3>
                            <p class="text-xs text-gray-500">Generate reports</p>
                        </div>
                    </div>
                </a>

                <a href="{{ route('admin.attendance.corrections') }}" class="bg-white p-6 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-900">Corrections</h3>
                            <p class="text-xs text-gray-500">Edit attendance</p>
                        </div>
                    </div>
                </a>

                <a href="{{ route('admin.attendance.teacher') }}" class="bg-white p-6 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-gray-900">Teacher Attendance</h3>
                            <p class="text-xs text-gray-500">Monitor teachers</p>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Recent Attendance Records -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Recent Attendance Records</h3>
                        <a href="{{ route('admin.attendance.student') }}" class="text-sm font-medium text-blue-600 hover:text-blue-500">
                            View all →
                        </a>
                    </div>
                    
                    @if($recentAttendance->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Batch</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Marked By</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($recentAttendance as $record)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <a href="{{ route('admin.attendance.student-details', $record->student->id) }}" class="text-blue-600 hover:text-blue-500">
                                            {{ $record->student->name }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $record->batch->name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $record->date->format('M d, Y') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($record->status === 'present')
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Present</span>
                                        @elseif($record->status === 'absent')
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Absent</span>
                                        @elseif($record->status === 'late')
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Late</span>
                                        @else
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Excused</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $record->markedBy->name ?? 'N/A' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-8">
                        <p class="text-gray-500">No recent attendance records found.</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Low Attendance Students -->
            @if($lowAttendanceStudents->count() > 0)
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Students with Low Attendance</h3>
                        <a href="{{ route('admin.attendance.reports', ['report_type' => 'low_attendance']) }}" class="text-sm font-medium text-blue-600 hover:text-blue-500">
                            View all →
                        </a>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($lowAttendanceStudents->take(6) as $student)
                        <div class="border border-red-200 rounded-lg p-4 bg-red-50">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-medium text-gray-900">{{ $student->name }}</h4>
                                    <p class="text-xs text-gray-600">{{ $student->email }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-lg font-bold text-red-600">{{ $student->attendance_percentage }}%</p>
                                    <p class="text-xs text-red-500">Attendance</p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="{{ route('admin.attendance.student-details', $student->id) }}" class="text-xs font-medium text-red-600 hover:text-red-500">
                                    View Details →
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>