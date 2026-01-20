<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Attendance') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Attendance Summary by Batch -->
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

            <!-- Attendance Records -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-medium text-gray-900">Attendance History</h3>
                        <div class="text-sm text-gray-500">
                            Last 3 months
                        </div>
                    </div>

                    @if($attendanceRecords->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remarks</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($attendanceRecords as $record)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $record->date->format('M d, Y') }}
                                                <div class="text-xs text-gray-500">{{ $record->date->format('l') }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">{{ $record->batch->name }}</div>
                                                <div class="text-sm text-gray-500">{{ $record->batch->subject }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    {{ $record->status === 'present' ? 'bg-green-100 text-green-800' : 
                                                       ($record->status === 'absent' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                                    {{ ucfirst($record->status) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">
                                                {{ $record->remarks ?? '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Attendance Statistics -->
                        <div class="mt-6 grid grid-cols-1 md:grid-cols-4 gap-4 pt-6 border-t border-gray-200">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-gray-900">{{ $attendanceRecords->count() }}</div>
                                <div class="text-sm text-gray-500">Total Sessions</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-green-600">{{ $attendanceRecords->where('status', 'present')->count() }}</div>
                                <div class="text-sm text-gray-500">Present</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-red-600">{{ $attendanceRecords->where('status', 'absent')->count() }}</div>
                                <div class="text-sm text-gray-500">Absent</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-yellow-600">{{ $attendanceRecords->where('status', 'late')->count() }}</div>
                                <div class="text-sm text-gray-500">Late</div>
                            </div>
                        </div>

                    @else
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No Attendance Records</h3>
                            <p class="mt-1 text-sm text-gray-500">No attendance has been recorded yet.</p>
                        </div>
                    @endif
                </div>
            </div>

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