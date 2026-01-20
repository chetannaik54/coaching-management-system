<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Leave Request Details') }}</h2>
            <a href="{{ route('teacher.leave-request.index') }}" class="text-blue-600 hover:text-blue-900">
                ← Back to Requests
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <!-- Status Header -->
                <div class="p-6 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Leave Request</h3>
                            <p class="text-sm text-gray-600 mt-1">Submitted on {{ $leave->created_at->format('M d, Y \a\t h:i A') }}</p>
                        </div>
                        <div>
                            @if($leave->status === 'pending')
                                <span class="px-4 py-2 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-800">
                                    ⏳ Pending Review
                                </span>
                            @elseif($leave->status === 'approved')
                                <span class="px-4 py-2 rounded-full text-sm font-semibold bg-green-100 text-green-800">
                                    ✓ Approved
                                </span>
                            @else
                                <span class="px-4 py-2 rounded-full text-sm font-semibold bg-red-100 text-red-800">
                                    ✗ Rejected
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Details -->
                <div class="p-6 space-y-6">
                    <!-- Leave Dates -->
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $leave->start_date->format('M d, Y') }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $leave->end_date->format('M d, Y') }}</p>
                        </div>
                    </div>

                    <!-- Duration -->
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Duration</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $leave->duration_in_days }} day{{ $leave->duration_in_days > 1 ? 's' : '' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Leave Type</label>
                            <p class="text-lg font-semibold text-gray-900">{{ ucfirst($leave->type) }}</p>
                        </div>
                    </div>

                    <!-- Reason -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reason</label>
                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                            <p class="text-gray-900">{{ $leave->reason }}</p>
                        </div>
                    </div>

                    <!-- Admin Remarks (if available) -->
                    @if($leave->admin_remarks)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Admin Remarks</label>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                                <p class="text-gray-900">{{ $leave->admin_remarks }}</p>
                            </div>
                        </div>
                    @endif

                    <!-- Approval Info -->
                    @if($leave->status !== 'pending')
                        <div class="border-t border-gray-200 pt-6">
                            <div class="grid grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Approved By</label>
                                    <p class="text-gray-900">{{ $leave->approvedBy?->name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Approval Date</label>
                                    <p class="text-gray-900">{{ $leave->approved_at?->format('M d, Y \a\t h:i A') ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Actions -->
                <div class="p-6 border-t border-gray-200 bg-gray-50 flex gap-4">
                    @if($leave->status === 'pending')
                        <a href="{{ route('teacher.leave-request.edit', $leave) }}" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-center">
                            Edit Request
                        </a>
                        <form action="{{ route('teacher.leave-request.cancel', $leave) }}" method="POST" class="flex-1" onsubmit="return confirm('Are you sure you want to cancel this request?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                                Cancel Request
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('teacher.leave-request.index') }}" class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded text-center">
                        Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
