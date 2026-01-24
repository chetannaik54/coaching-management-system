<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Convert Lead') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b">
                <h1 class="text-2xl font-bold text-gray-900">Convert Lead to Student</h1>
                <p class="text-gray-600 mt-1">Converting: {{ $lead->name }}</p>
            </div>

            <form action="{{ route('leads.convert-to-student', $lead) }}" method="POST" class="p-6 space-y-6">
                @csrf

                <!-- Student Information -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Student Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="student_name" class="block text-sm font-medium text-gray-700">Full Name</label>
                            <input type="text" name="student_name" id="student_name" 
                                   value="{{ old('student_name', $lead->name) }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" 
                                   required>
                            @error('student_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="student_email" class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" name="student_email" id="student_email" 
                                   value="{{ old('student_email', $lead->email) }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" 
                                   required>
                            @error('student_email')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="student_phone" class="block text-sm font-medium text-gray-700">Phone</label>
                            <input type="text" name="student_phone" id="student_phone" 
                                   value="{{ old('student_phone', $lead->phone) }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" 
                                   required>
                            @error('student_phone')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="date_of_birth" class="block text-sm font-medium text-gray-700">Date of Birth</label>
                            <input type="date" name="date_of_birth" id="date_of_birth" 
                                   value="{{ old('date_of_birth') }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('date_of_birth')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Guardian Information -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Guardian Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="guardian_name" class="block text-sm font-medium text-gray-700">Guardian Name</label>
                            <input type="text" name="guardian_name" id="guardian_name" 
                                   value="{{ old('guardian_name') }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('guardian_name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="guardian_phone" class="block text-sm font-medium text-gray-700">Guardian Phone</label>
                            <input type="text" name="guardian_phone" id="guardian_phone" 
                                   value="{{ old('guardian_phone') }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('guardian_phone')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
                            <textarea name="address" id="address" rows="3" 
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('address') }}</textarea>
                            @error('address')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Batch Assignment -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Batch Assignment</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="batch_ids" class="block text-sm font-medium text-gray-700">Select Batches</label>
                            <select name="batch_ids[]" id="batch_ids" multiple 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" 
                                    size="5">
                                @foreach($batches as $batch)
                                    <option value="{{ $batch->id }}" 
                                            @if(in_array($batch->id, old('batch_ids', []))) selected @endif>
                                        {{ $batch->name }} - {{ $batch->teacher->name ?? 'No Teacher' }}
                                        ({{ $batch->start_time }} - {{ $batch->end_time }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-sm text-gray-500">Hold Ctrl/Cmd to select multiple batches</p>
                            @error('batch_ids')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="enrollment_date" class="block text-sm font-medium text-gray-700">Enrollment Date</label>
                            <input type="date" name="enrollment_date" id="enrollment_date" 
                                   value="{{ old('enrollment_date', now()->format('Y-m-d')) }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" 
                                   required>
                            @error('enrollment_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Fee Assignment -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Fee Assignment</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="fee_id" class="block text-sm font-medium text-gray-700">Fee Plan</label>
                            <select name="fee_id" id="fee_id" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Select Fee Plan (Optional)</option>
                                @foreach($fees as $fee)
                                    <option value="{{ $fee->id }}" 
                                            @if(old('fee_id') == $fee->id) selected @endif>
                                        {{ $fee->name }} - ₹{{ number_format($fee->amount) }}
                                        @if($fee->installments > 1)
                                            ({{ $fee->installments }} installments)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('fee_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="fee_due_date" class="block text-sm font-medium text-gray-700">First Payment Due Date</label>
                            <input type="date" name="fee_due_date" id="fee_due_date" 
                                   value="{{ old('fee_due_date', now()->addDays(7)->format('Y-m-d')) }}" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('fee_due_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Additional Notes -->
                <div>
                    <label for="conversion_notes" class="block text-sm font-medium text-gray-700">Conversion Notes</label>
                    <textarea name="conversion_notes" id="conversion_notes" rows="3" 
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" 
                              placeholder="Any additional notes about this conversion...">{{ old('conversion_notes') }}</textarea>
                    @error('conversion_notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-between pt-6 border-t">
                    <a href="{{ route('leads.show', $lead) }}" 
                       class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Convert to Student
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-app-layout>

@push('scripts')
<script>
    // Auto-populate guardian phone with student phone if empty
    document.getElementById('student_phone').addEventListener('blur', function() {
        const guardianPhone = document.getElementById('guardian_phone');
        if (!guardianPhone.value) {
            guardianPhone.value = this.value;
        }
    });

    // Show/hide fee due date based on fee selection
    document.getElementById('fee_id').addEventListener('change', function() {
        const feeDueDateField = document.getElementById('fee_due_date').parentElement;
        if (this.value) {
            feeDueDateField.style.display = 'block';
        } else {
            feeDueDateField.style.display = 'none';
        }
    });
</script>
@endpush