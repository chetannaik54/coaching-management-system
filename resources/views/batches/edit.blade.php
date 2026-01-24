<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit Batch: ' . $batch->name) }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form action="{{ route('batches.update', $batch) }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Batch Name *</label>
                                <input type="text" name="name" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('name', $batch->name) }}">
                                @error('name')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Subject *</label>
                                <input type="text" name="subject" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('subject', $batch->subject) }}">
                                @error('subject')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Branch *</label>
                                <select name="branch_id" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}" {{ old('branch_id', $batch->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Teacher</label>
                                <select name="teacher_id" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Select Teacher (Optional)</option>
                                    @foreach($teachers as $teacher)
                                        <option value="{{ $teacher->id }}" {{ old('teacher_id', $batch->teacher_id) == $teacher->id ? 'selected' : '' }}>{{ $teacher->name }}</option>
                                    @endforeach
                                </select>
                                @error('teacher_id')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Room</label>
                                <input type="text" name="room" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('room', $batch->room) }}">
                                @error('room')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Max Students</label>
                                <input type="number" name="max_students" min="1" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('max_students', $batch->max_students) }}">
                                @error('max_students')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Start Time *</label>
                                <input type="time" name="start_time" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('start_time', $batch->start_time) }}">
                                @error('start_time')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">End Time *</label>
                                <input type="time" name="end_time" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('end_time', $batch->end_time) }}">
                                @error('end_time')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Days of Week *</label>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                @foreach($daysOfWeek as $day)
                                    <label class="flex items-center">
                                        <input type="checkbox" name="days_of_week[]" value="{{ $day }}" {{ in_array($day, old('days_of_week', $selectedDays)) ? 'checked' : '' }} class="rounded">
                                        <span class="ml-2 text-sm text-gray-700">{{ ucfirst($day) }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('days_of_week')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Start Date *</label>
                                <input type="date" name="start_date" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('start_date', $batch->start_date) }}">
                                @error('start_date')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">End Date *</label>
                                <input type="date" name="end_date" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('end_date', $batch->end_date) }}">
                                @error('end_date')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Fee Amount</label>
                            <input type="number" name="fee_amount" step="0.01" min="0" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="{{ old('fee_amount', $batch->fee_amount) }}">
                            @error('fee_amount')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select name="status" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="active" {{ old('status', $batch->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $batch->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" rows="4" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $batch->description) }}</textarea>
                            @error('description')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end space-x-3">
                            <a href="{{ route('batches.show', $batch) }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                Cancel
                            </a>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                Update Batch
                            </button>
                        </div>
                    </form>

                    <!-- Conflict Alert Section -->
                    <div id="conflict-alert" class="mt-6 hidden">
                        <div class="bg-red-50 border border-red-200 rounded-md p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-red-800">Scheduling Conflicts Detected</h3>
                                    <div class="mt-2 text-sm text-red-700" id="conflict-details">
                                        <!-- Conflict details will be populated here -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const conflictAlert = document.getElementById('conflict-alert');
            const conflictDetails = document.getElementById('conflict-details');
            
            // Fields to monitor for conflicts
            const teacherField = document.querySelector('select[name="teacher_id"]');
            const roomField = document.querySelector('input[name="room"]');
            const startTimeField = document.querySelector('input[name="start_time"]');
            const endTimeField = document.querySelector('input[name="end_time"]');
            const dayCheckboxes = document.querySelectorAll('input[name="days_of_week[]"]');
            
            let conflictCheckTimeout;
            
            function checkConflicts() {
                // Clear previous timeout
                clearTimeout(conflictCheckTimeout);
                
                // Set new timeout to avoid too many requests
                conflictCheckTimeout = setTimeout(() => {
                    const teacherId = teacherField.value;
                    const room = roomField.value;
                    const startTime = startTimeField.value;
                    const endTime = endTimeField.value;
                    const selectedDays = Array.from(dayCheckboxes)
                        .filter(cb => cb.checked)
                        .map(cb => cb.value);
                    
                    // Only check if we have minimum required data
                    if (!startTime || !endTime || selectedDays.length === 0) {
                        conflictAlert.classList.add('hidden');
                        return;
                    }
                    
                    // Only check if teacher or room is specified
                    if (!teacherId && !room) {
                        conflictAlert.classList.add('hidden');
                        return;
                    }
                    
                    const formData = new FormData();
                    if (teacherId) formData.append('teacher_id', teacherId);
                    if (room) formData.append('room', room);
                    formData.append('start_time', startTime);
                    formData.append('end_time', endTime);
                    formData.append('exclude_batch_id', '{{ $batch->id }}'); // Exclude current batch
                    selectedDays.forEach(day => formData.append('days_of_week[]', day));
                    formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
                    
                    fetch('{{ route("batches.check-conflicts") }}', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.has_conflicts) {
                            displayConflicts(data.conflicts);
                            conflictAlert.classList.remove('hidden');
                        } else {
                            conflictAlert.classList.add('hidden');
                        }
                    })
                    .catch(error => {
                        console.error('Error checking conflicts:', error);
                    });
                }, 500); // 500ms delay
            }
            
            function displayConflicts(conflicts) {
                let html = '';
                
                if (conflicts.teacher) {
                    html += '<div class="mb-3"><strong>Teacher Conflicts:</strong><ul class="list-disc list-inside mt-1">';
                    conflicts.teacher.forEach(conflict => {
                        html += `<li>${conflict.name} (${conflict.subject}) - ${conflict.days} at ${conflict.time}`;
                        if (conflict.room) html += ` in ${conflict.room}`;
                        html += '</li>';
                    });
                    html += '</ul></div>';
                }
                
                if (conflicts.room) {
                    html += '<div><strong>Room Conflicts:</strong><ul class="list-disc list-inside mt-1">';
                    conflicts.room.forEach(conflict => {
                        html += `<li>${conflict.name} (${conflict.subject}) with ${conflict.teacher} - ${conflict.days} at ${conflict.time}</li>`;
                    });
                    html += '</ul></div>';
                }
                
                conflictDetails.innerHTML = html;
            }
            
            // Add event listeners
            teacherField.addEventListener('change', checkConflicts);
            roomField.addEventListener('input', checkConflicts);
            startTimeField.addEventListener('change', checkConflicts);
            endTimeField.addEventListener('change', checkConflicts);
            dayCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', checkConflicts);
            });
            
            // Check for conflicts on page load
            checkConflicts();
        });
    </script>
