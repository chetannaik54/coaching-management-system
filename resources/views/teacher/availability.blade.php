<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Your Availability') }}</h2>
            <a href="{{ route('teacher.leave-request.index') }}" class="text-blue-600 hover:text-blue-900">
                ← Back to Leave Requests
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Upcoming Leaves -->
            @if(count($availability['upcoming_leaves']) > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Upcoming Approved Leaves</h3>
                    </div>

                    <div class="divide-y divide-gray-200">
                        @foreach($availability['upcoming_leaves'] as $leave)
                            <div class="p-6 hover:bg-gray-50">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-sm font-medium text-gray-500">{{ ucfirst($leave['type']) }} Leave</p>
                                        <p class="text-lg font-semibold text-gray-900 mt-1">
                                            {{ \Carbon\Carbon::parse($leave['start_date'])->format('M d, Y') }} - {{ \Carbon\Carbon::parse($leave['end_date'])->format('M d, Y') }}
                                        </p>
                                        <p class="text-sm text-gray-600 mt-2">Duration: {{ $leave['duration'] }} day{{ $leave['duration'] > 1 ? 's' : '' }}</p>
                                    </div>
                                    <span class="px-4 py-2 rounded-full text-sm font-semibold bg-green-100 text-green-800">
                                        ✓ Approved
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                    <p class="text-blue-800">No upcoming approved leaves. You are available for all scheduled classes.</p>
                </div>
            @endif

            <!-- Affected Batches -->
            @if(count($availability['batches_affected']) > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Classes Affected by Leave</h3>
                        <p class="text-sm text-gray-600 mt-1">These classes will be impacted during your approved leave period</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Batch Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($availability['batches_affected'] as $batch)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                            {{ $batch['batch_name'] }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            {{ \Carbon\Carbon::parse($batch['date'])->format('M d, Y (l)') }}
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                No Class
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <p class="text-gray-500 text-lg">No classes are affected by your approved leaves.</p>
                    </div>
                </div>
            @endif

            <!-- Info Box -->
            <div class="mt-6 bg-green-50 border border-green-200 rounded-lg p-6">
                <h4 class="font-semibold text-green-900 mb-2">Important Information</h4>
                <ul class="text-sm text-green-800 space-y-1">
                    <li>✓ Only approved leaves are shown here</li>
                    <li>✓ Pending requests are not reflected in your availability</li>
                    <li>✓ Admin will be notified of your leave and can arrange substitutes if needed</li>
                    <li>✓ You can view all your leave requests in the Leave Request section</li>
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
