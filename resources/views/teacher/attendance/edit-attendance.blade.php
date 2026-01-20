<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Edit Attendance') }}
                </h2>
                <p class="text-sm text-gray-600 mt-1">
                    {{ $batch->name }} • {{ \Carbon\Carbon::parse($attendanceDate)->format('l, M d, Y') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            
            <!-- Batch Info Card -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-sm text-gray-600">Subject</p>
                        <p class="font-semibold text-gray-900">{{ $batch->subject }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Time</p>
                        <p class="font-semibold text-gray-900">{{ $batch->start_time->format('H:i') }} - {{ $batch->end_time->format('H:i') }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Room</p>
                        <p class="font-semibold text-gray-900">{{ $batch->room ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Students</p>
                        <p class="font-semibold text-gray-900">{{ $students->count() }}</p>
                    </div>
                </div>
            </div>

            <!-- Attendance Form -->
            <form action="{{ route('teacher.attendance.update', [$batch->id, $attendanceDate]) }}" method="POST" class="bg-white rounded-lg shadow overflow-hidden">
                @csrf
                @method('PUT')

                <!-- Quick Select Buttons -->
                <div class="bg-gray-50 p-6 border-b border-gray-200">
                    <p class="text-sm font-medium text-gray-700 mb-3">Quick Actions:</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="markAllAs('present')" class="px-4 py-2 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition font-medium text-sm">
                            Mark All Present
                        </button>
                        <button type="button" onclick="markAllAs('absent')" class="px-4 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition font-medium text-sm">
                            Mark All Absent
                        </button>
                        <button type="button" onclick="clearAll()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium text-sm">
                            Clear All
                        </button>
                    </div>
                </div>

                <!-- Students List -->
                <div class="divide-y divide-gray-200">
                    @forelse($students as $student)
                        <div class="p-4 hover:bg-gray-50 transition">
                            <input type="hidden" name="attendance[{{ $loop->index }}][student_id]" value="{{ $student->id }}">
                            
                            <div class="flex items-center justify-between">
                                <div class="flex-1">
                                    <p class="font-medium text-gray-900">{{ $student->name }}</p>
                                    <p class="text-sm text-gray-600">{{ $student->email }}</p>
                                </div>

                                <div class="flex items-center space-x-2">
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="attendance[{{ $loop->index }}][status]" value="present" 
                                            {{ $student->attendance_status === 'present' ? 'checked' : '' }}
                                            class="attendance-radio">
                                        <span class="text-sm font-medium text-green-700">Present</span>
                                    </label>

                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="attendance[{{ $loop->index }}][status]" value="absent"
                                            {{ $student->attendance_status === 'absent' ? 'checked' : '' }}
                                            class="attendance-radio">
                                        <span class="text-sm font-medium text-red-700">Absent</span>
                                    </label>

                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="attendance[{{ $loop->index }}][status]" value="late"
                                            {{ $student->attendance_status === 'late' ? 'checked' : '' }}
                                            class="attendance-radio">
                                        <span class="text-sm font-medium text-yellow-700">Late</span>
                                    </label>

                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="attendance[{{ $loop->index }}][status]" value="excused"
                                            {{ $student->attendance_status === 'excused' ? 'checked' : '' }}
                                            class="attendance-radio">
                                        <span class="text-sm font-medium text-blue-700">Excused</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-gray-500">
                            No students enrolled in this batch
                        </div>
                    @endforelse
                </div>

                <!-- Notes Section -->
                <div class="bg-gray-50 p-6 border-t border-gray-200">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                    <textarea name="notes" rows="3" placeholder="Add any notes about this attendance..." 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                </div>

                <!-- Submit Buttons -->
                <div class="bg-white px-6 py-4 border-t border-gray-200 flex justify-between">
                    <a href="{{ route('teacher.attendance.history', $batch->id) }}" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition font-medium">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                        Update Attendance
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function markAllAs(status) {
            document.querySelectorAll(`input[value="${status}"]`).forEach(input => {
                if (input.type === 'radio') {
                    input.checked = true;
                }
            });
        }

        function clearAll() {
            document.querySelectorAll('.attendance-radio').forEach(input => {
                input.checked = false;
            });
        }
    </script>
</x-app-layout>
