<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit Leave Request') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Update Leave Request</h3>
                    <p class="mt-1 text-sm text-gray-600">You can only edit pending requests. Once approved or rejected, changes are not allowed.</p>
                </div>

                <form action="{{ route('teacher.leave-request.update', $leave) }}" method="POST" class="p-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Leave Type -->
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-2">Leave Type *</label>
                        <select id="type" name="type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('type') border-red-500 @enderror">
                            <option value="">Select leave type</option>
                            <option value="sick" {{ old('type', $leave->type) === 'sick' ? 'selected' : '' }}>Sick Leave</option>
                            <option value="casual" {{ old('type', $leave->type) === 'casual' ? 'selected' : '' }}>Casual Leave</option>
                            <option value="emergency" {{ old('type', $leave->type) === 'emergency' ? 'selected' : '' }}>Emergency Leave</option>
                            <option value="personal" {{ old('type', $leave->type) === 'personal' ? 'selected' : '' }}>Personal Leave</option>
                            <option value="other" {{ old('type', $leave->type) === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Start Date -->
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700 mb-2">Start Date *</label>
                        <input type="date" id="start_date" name="start_date" required value="{{ old('start_date', $leave->start_date->format('Y-m-d')) }}" min="{{ now()->toDateString() }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('start_date') border-red-500 @enderror">
                        @error('start_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- End Date -->
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700 mb-2">End Date *</label>
                        <input type="date" id="end_date" name="end_date" required value="{{ old('end_date', $leave->end_date->format('Y-m-d')) }}" min="{{ now()->toDateString() }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('end_date') border-red-500 @enderror">
                        @error('end_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Reason -->
                    <div>
                        <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">Reason for Leave *</label>
                        <textarea id="reason" name="reason" required rows="4" placeholder="Please provide a detailed reason for your leave request..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('reason') border-red-500 @enderror">{{ old('reason', $leave->reason) }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">Minimum 10 characters required</p>
                        @error('reason')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Info Box -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <p class="text-sm text-blue-800">
                            <strong>Note:</strong> Your updated leave request will be resubmitted for admin approval.
                        </p>
                    </div>

                    <!-- Buttons -->
                    <div class="flex gap-4 pt-4">
                        <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            Update Request
                        </button>
                        <a href="{{ route('teacher.leave-request.show', $leave) }}" class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded text-center">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Ensure end date is not before start date
        document.getElementById('start_date').addEventListener('change', function() {
            document.getElementById('end_date').min = this.value;
        });
    </script>
</x-app-layout>
