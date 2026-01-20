<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Student Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Welcome Message -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-2">Welcome, {{ $student->name }}!</h3>
                    <p class="text-gray-600">Student ID: {{ $student->id }}</p>
                </div>
            </div>

            <!-- My Batches -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">My Batches</h3>
                    @if($myBatches->count() > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($myBatches as $batch)
                                <div class="border rounded-lg p-4">
                                    <h4 class="font-semibold">{{ $batch->name }}</h4>
                                    <p class="text-gray-600">{{ $batch->subject }}</p>
                                    <p class="text-sm text-gray-500">Teacher: {{ $batch->teacher->name ?? 'N/A' }}</p>
                                    <p class="text-sm text-gray-500">Schedule: {{ $batch->start_time }} - {{ $batch->end_time }}</p>
                                    @if(isset($attendanceSummary[$batch->id]))
                                        <div class="mt-2">
                                            <p class="text-sm">
                                                Attendance: {{ $attendanceSummary[$batch->id]['percentage'] }}% 
                                                ({{ $attendanceSummary[$batch->id]['present'] }}/{{ $attendanceSummary[$batch->id]['total'] }})
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500">You are not enrolled in any batches.</p>
                    @endif
                </div>
            </div>

            <!-- Upcoming Classes -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Upcoming Classes (Next 7 Days)</h3>
                    @if($upcomingClasses->count() > 0)
                        <div class="space-y-3">
                            @foreach($upcomingClasses as $class)
                                <div class="flex justify-between items-center border-l-4 border-blue-500 pl-4 py-2">
                                    <div>
                                        <h4 class="font-medium">{{ $class['batch']->name }}</h4>
                                        <p class="text-sm text-gray-600">{{ $class['batch']->subject }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-medium">{{ $class['date']->format('M d, Y') }}</p>
                                        <p class="text-sm text-gray-500">{{ $class['time'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500">No upcoming classes in the next 7 days.</p>
                    @endif
                </div>
            </div>

            <!-- Fee Records -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Recent Fee Records</h3>
                    @if($feeRecords->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fee Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($feeRecords as $record)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">{{ $record->fee->name ?? 'N/A' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">₹{{ number_format($record->amount) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">{{ $record->due_date->format('M d, Y') }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    {{ $record->status === 'paid' ? 'bg-green-100 text-green-800' : 
                                                       ($record->status === 'due' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                                    {{ ucfirst($record->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-gray-500">No fee records found.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>