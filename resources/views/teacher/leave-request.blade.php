<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Leave Request / Availability') }}</h2>
            <a href="{{ route('teacher.leave-request.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                + Request Leave
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="flex-1">
                            <p class="text-gray-500 text-sm">Pending Requests</p>
                            <p class="text-3xl font-bold text-yellow-600">{{ $stats['pending'] }}</p>
                        </div>
                        <div class="text-4xl text-yellow-200">⏳</div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="flex-1">
                            <p class="text-gray-500 text-sm">Approved</p>
                            <p class="text-3xl font-bold text-green-600">{{ $stats['approved'] }}</p>
                        </div>
                        <div class="text-4xl text-green-200">✓</div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="flex-1">
                            <p class="text-gray-500 text-sm">Rejected</p>
                            <p class="text-3xl font-bold text-red-600">{{ $stats['rejected'] }}</p>
                        </div>
                        <div class="text-4xl text-red-200">✗</div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="flex-1">
                            <p class="text-gray-500 text-sm">View Availability</p>
                            <a href="{{ route('teacher.availability') }}" class="text-blue-600 hover:text-blue-800 font-semibold">
                                Check Schedule →
                            </a>
                        </div>
                        <div class="text-4xl text-blue-200">📅</div>
                    </div>
                </div>
            </div>

            <!-- Leave Requests Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Your Leave Requests</h3>
                </div>

                @if($leaves->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dates</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Duration</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($leaves as $leave)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            {{ $leave->start_date->format('M d, Y') }} - {{ $leave->end_date->format('M d, Y') }}
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                                {{ ucfirst($leave->type) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            {{ $leave->duration_in_days }} day{{ $leave->duration_in_days > 1 ? 's' : '' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            @if($leave->status === 'pending')
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                    Pending
                                                </span>
                                            @elseif($leave->status === 'approved')
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    Approved
                                                </span>
                                            @else
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    Rejected
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <a href="{{ route('teacher.leave-request.show', $leave) }}" class="text-blue-600 hover:text-blue-900 font-semibold">
                                                View
                                            </a>
                                            @if($leave->status === 'pending')
                                                | <a href="{{ route('teacher.leave-request.edit', $leave) }}" class="text-green-600 hover:text-green-900 font-semibold">
                                                    Edit
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $leaves->links() }}
                    </div>
                @else
                    <div class="p-12 text-center">
                        <p class="text-gray-500 text-lg">No leave requests yet.</p>
                        <a href="{{ route('teacher.leave-request.create') }}" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            Request Your First Leave
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>