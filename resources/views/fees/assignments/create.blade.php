<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Assign Fee: ') . $fee->name }}
            </h2>
            <a href="{{ route('fees.assignments.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                Back to Assignments
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <!-- Fee Information -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Fee Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fee Name</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $fee->name }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Amount</label>
                            <p class="mt-1 text-sm text-gray-900">₹{{ number_format($fee->amount, 2) }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Type</label>
                            <p class="mt-1 text-sm text-gray-900">{{ ucfirst($fee->type) }}</p>
                        </div>
                    </div>
                    @if ($fee->description)
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700">Description</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $fee->description }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Assignment Form -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Assign Fee to Students</h3>

                    @if ($errors->any())
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('fees.assignments.store', $fee) }}" id="assignmentForm">
                        @csrf

                        <!-- Assignment Type -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-3">Assignment Type</label>
                            <div class="space-y-2">
                                <div class="flex items-center">
                                    <input id="type_students" name="assignment_type" type="radio" value="students" class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300" checked>
                                    <label for="type_students" class="ml-3 block text-sm font-medium text-gray-700">
                                        Select Individual Students
                                    </label>
                                </div>
                                <div class="flex items-center">
                                    <input id="type_batch" name="assignment_type" type="radio" value="all_batch_students" class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300">
                                    <label for="type_batch" class="ml-3 block text-sm font-medium text-gray-700">
                                        All Students in a Batch
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Student Selection -->
                        <div id="student_selection" class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-3">Select Students</label>
                            <div class="max-h-64 overflow-y-auto border border-gray-300 rounded-md p-4">
                                @forelse ($availableStudents as $student)
                                    <div class="flex items-center mb-2">
                                        <input id="student_{{ $student->id }}" name="student_ids[]" type="checkbox" value="{{ $student->id }}" class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded">
                                        <label for="student_{{ $student->id }}" class="ml-3 block text-sm text-gray-700">
                                            {{ $student->name }} ({{ $student->email }})
                                            @if ($student->batches->count() > 0)
                                                <span class="text-xs text-gray-500">
                                                    - Batches: {{ $student->batches->pluck('name')->join(', ') }}
                                                </span>
                                            @endif
                                        </label>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-500">No students available for assignment.</p>
                                @endforelse
                            </div>
                            @if ($availableStudents->count() > 0)
                                <div class="mt-2">
                                    <button type="button" id="selectAll" class="text-sm text-blue-600 hover:text-blue-800">Select All</button>
                                    <span class="text-gray-400 mx-2">|</span>
                                    <button type="button" id="selectNone" class="text-sm text-blue-600 hover:text-blue-800">Select None</button>
                                </div>
                            @endif
                        </div>

                        <!-- Batch Selection -->
                        <div id="batch_selection" class="mb-6 hidden">
                            <label for="batch_id" class="block text-sm font-medium text-gray-700 mb-2">Select Batch</label>
                            <select name="batch_id" id="batch_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Choose a batch...</option>
                                @foreach ($batches as $batch)
                                    <option value="{{ $batch->id }}">{{ $batch->name }} ({{ $batch->students->count() }} students)</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Assignment Options -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label for="due_date" class="block text-sm font-medium text-gray-700 mb-2">Due Date (Optional)</label>
                                <input type="date" name="due_date" id="due_date" value="{{ old('due_date') }}" min="{{ date('Y-m-d', strtotime('+1 day')) }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <p class="mt-1 text-xs text-gray-500">Leave empty to use default due date based on fee type</p>
                            </div>

                            <div>
                                <label for="custom_amount" class="block text-sm font-medium text-gray-700 mb-2">Custom Amount (Optional)</label>
                                <div class="mt-1 relative rounded-md shadow-sm">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-gray-500 sm:text-sm">₹</span>
                                    </div>
                                    <input type="number" name="custom_amount" id="custom_amount" step="0.01" min="0" value="{{ old('custom_amount') }}" placeholder="{{ number_format($fee->amount, 2) }}" class="pl-7 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Leave empty to use default fee amount</p>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="mb-6">
                            <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                            <textarea name="notes" id="notes" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Any additional notes for this assignment...">{{ old('notes') }}</textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="flex justify-end">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                                Assign Fee
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const typeStudents = document.getElementById('type_students');
            const typeBatch = document.getElementById('type_batch');
            const studentSelection = document.getElementById('student_selection');
            const batchSelection = document.getElementById('batch_selection');
            const selectAll = document.getElementById('selectAll');
            const selectNone = document.getElementById('selectNone');

            // Toggle between assignment types
            function toggleAssignmentType() {
                if (typeStudents.checked) {
                    studentSelection.classList.remove('hidden');
                    batchSelection.classList.add('hidden');
                } else {
                    studentSelection.classList.add('hidden');
                    batchSelection.classList.remove('hidden');
                }
            }

            typeStudents.addEventListener('change', toggleAssignmentType);
            typeBatch.addEventListener('change', toggleAssignmentType);

            // Select all/none functionality
            if (selectAll) {
                selectAll.addEventListener('click', function() {
                    const checkboxes = document.querySelectorAll('input[name="student_ids[]"]');
                    checkboxes.forEach(checkbox => checkbox.checked = true);
                });
            }

            if (selectNone) {
                selectNone.addEventListener('click', function() {
                    const checkboxes = document.querySelectorAll('input[name="student_ids[]"]');
                    checkboxes.forEach(checkbox => checkbox.checked = false);
                });
            }

            // Form validation
            document.getElementById('assignmentForm').addEventListener('submit', function(e) {
                if (typeStudents.checked) {
                    const checkedStudents = document.querySelectorAll('input[name="student_ids[]"]:checked');
                    if (checkedStudents.length === 0) {
                        e.preventDefault();
                        alert('Please select at least one student.');
                        return false;
                    }
                } else if (typeBatch.checked) {
                    const batchSelect = document.getElementById('batch_id');
                    if (!batchSelect.value) {
                        e.preventDefault();
                        alert('Please select a batch.');
                        return false;
                    }
                }
            });
        });
    </script>
</x-app-layout>