<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Bulk Enroll Students') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form action="{{ route('admin.enrollments.bulk-enroll') }}" method="POST" class="space-y-6">
                        @csrf

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Batch</label>
                            <select name="batch_id" id="batch_id" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Select a batch...</option>
                                @foreach($batches as $batch)
                                    <option value="{{ $batch->id }}" data-max-students="{{ $batch->max_students }}" data-current-count="{{ $batch->getCurrentEnrollmentCount() }}">
                                        {{ $batch->name }} - {{ $batch->subject }} 
                                        ({{ $batch->getCurrentEnrollmentCount() }}/{{ $batch->max_students ?? 'Unlimited' }} students)
                                        @if($batch->teacher)
                                            - Teacher: {{ $batch->teacher->name }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('batch_id')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div id="batch-info" class="hidden bg-blue-50 border border-blue-200 rounded-md p-4">
                            <h4 class="font-medium text-blue-900 mb-2">Batch Information</h4>
                            <div class="grid grid-cols-2 gap-4 text-sm text-blue-800">
                                <div>
                                    <span class="font-medium">Current Enrollment:</span>
                                    <span id="current-enrollment">0</span>
                                </div>
                                <div>
                                    <span class="font-medium">Maximum Capacity:</span>
                                    <span id="max-capacity">Unlimited</span>
                                </div>
                                <div>
                                    <span class="font-medium">Available Spots:</span>
                                    <span id="available-spots">Unlimited</span>
                                </div>
                                <div>
                                    <span class="font-medium">Selected Students:</span>
                                    <span id="selected-count">0</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Students</label>
                            <div class="mb-4">
                                <input type="text" id="student-search" placeholder="Search students by name or email..." 
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            
                            <div class="border border-gray-300 rounded-md max-h-96 overflow-y-auto">
                                <div class="p-3 bg-gray-50 border-b border-gray-300">
                                    <label class="flex items-center">
                                        <input type="checkbox" id="select-all" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        <span class="ml-2 text-sm font-medium text-gray-700">Select All</span>
                                    </label>
                                </div>
                                
                                <div id="students-list" class="divide-y divide-gray-200">
                                    @foreach($students as $student)
                                        <div class="student-item p-3 hover:bg-gray-50" data-name="{{ strtolower($student->name) }}" data-email="{{ strtolower($student->email) }}">
                                            <label class="flex items-center">
                                                <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" 
                                                       class="student-checkbox rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                                <div class="ml-3">
                                                    <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                                                    <div class="text-sm text-gray-500">{{ $student->email }}</div>
                                                    @if($student->phone)
                                                        <div class="text-xs text-gray-400">{{ $student->phone }}</div>
                                                    @endif
                                                </div>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            @error('student_ids')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                            @error('student_ids.*')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end space-x-3">
                            <a href="{{ route('admin.enrollments.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                Cancel
                            </a>
                            <button type="submit" id="enroll-button" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                Enroll Selected Students
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const batchSelect = document.getElementById('batch_id');
            const batchInfo = document.getElementById('batch-info');
            const currentEnrollmentSpan = document.getElementById('current-enrollment');
            const maxCapacitySpan = document.getElementById('max-capacity');
            const availableSpotsSpan = document.getElementById('available-spots');
            const selectedCountSpan = document.getElementById('selected-count');
            const selectAllCheckbox = document.getElementById('select-all');
            const studentCheckboxes = document.querySelectorAll('.student-checkbox');
            const enrollButton = document.getElementById('enroll-button');
            const studentSearch = document.getElementById('student-search');
            const studentItems = document.querySelectorAll('.student-item');

            // Batch selection handler
            batchSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    const maxStudents = selectedOption.dataset.maxStudents;
                    const currentCount = parseInt(selectedOption.dataset.currentCount);
                    
                    batchInfo.classList.remove('hidden');
                    currentEnrollmentSpan.textContent = currentCount;
                    maxCapacitySpan.textContent = maxStudents || 'Unlimited';
                    
                    if (maxStudents) {
                        const available = parseInt(maxStudents) - currentCount;
                        availableSpotsSpan.textContent = Math.max(0, available);
                    } else {
                        availableSpotsSpan.textContent = 'Unlimited';
                    }
                } else {
                    batchInfo.classList.add('hidden');
                }
                updateEnrollButton();
            });

            // Select all functionality
            selectAllCheckbox.addEventListener('change', function() {
                const visibleCheckboxes = Array.from(studentCheckboxes).filter(checkbox => {
                    return !checkbox.closest('.student-item').classList.contains('hidden');
                });
                
                visibleCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateSelectedCount();
                updateEnrollButton();
            });

            // Individual checkbox handlers
            studentCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    updateSelectedCount();
                    updateSelectAllState();
                    updateEnrollButton();
                });
            });

            // Search functionality
            studentSearch.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                
                studentItems.forEach(item => {
                    const name = item.dataset.name;
                    const email = item.dataset.email;
                    
                    if (name.includes(searchTerm) || email.includes(searchTerm)) {
                        item.classList.remove('hidden');
                    } else {
                        item.classList.add('hidden');
                    }
                });
                
                updateSelectAllState();
            });

            function updateSelectedCount() {
                const selectedCount = Array.from(studentCheckboxes).filter(cb => cb.checked).length;
                selectedCountSpan.textContent = selectedCount;
            }

            function updateSelectAllState() {
                const visibleCheckboxes = Array.from(studentCheckboxes).filter(checkbox => {
                    return !checkbox.closest('.student-item').classList.contains('hidden');
                });
                
                const checkedVisibleCount = visibleCheckboxes.filter(cb => cb.checked).length;
                
                selectAllCheckbox.checked = visibleCheckboxes.length > 0 && checkedVisibleCount === visibleCheckboxes.length;
                selectAllCheckbox.indeterminate = checkedVisibleCount > 0 && checkedVisibleCount < visibleCheckboxes.length;
            }

            function updateEnrollButton() {
                const selectedCount = Array.from(studentCheckboxes).filter(cb => cb.checked).length;
                const batchSelected = batchSelect.value;
                
                enrollButton.disabled = !batchSelected || selectedCount === 0;
                
                if (selectedCount > 0) {
                    enrollButton.textContent = `Enroll ${selectedCount} Student${selectedCount > 1 ? 's' : ''}`;
                } else {
                    enrollButton.textContent = 'Enroll Selected Students';
                }
            }

            // Initial state
            updateSelectedCount();
            updateSelectAllState();
            updateEnrollButton();
        });
    </script>
</x-app-layout>