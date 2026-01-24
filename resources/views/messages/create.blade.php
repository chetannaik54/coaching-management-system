@extends('layouts.app')

@section('title', 'Create Message')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex items-center mb-6">
        <a href="{{ route('messages.index') }}" class="text-gray-600 hover:text-gray-900 mr-4">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Create New Message</h1>
            <p class="text-gray-600">Compose and send messages to students, teachers, and staff</p>
        </div>
    </div>

    <div class="max-w-4xl mx-auto">
        <form method="POST" action="{{ route('messages.store') }}" class="space-y-6">
            @csrf

            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Message Details</h3>
                </div>
                
                <div class="p-6 space-y-6">
                    <!-- Subject -->
                    <div>
                        <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">
                            Subject <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="subject" 
                               name="subject" 
                               value="{{ old('subject') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('subject') border-red-500 @enderror"
                               placeholder="Enter message subject"
                               required>
                        @error('subject')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Message Type -->
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                            Message Type <span class="text-red-500">*</span>
                        </label>
                        <select id="type" 
                                name="type" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('type') border-red-500 @enderror"
                                required>
                            <option value="">Select message type</option>
                            <option value="announcement" {{ old('type') === 'announcement' ? 'selected' : '' }}>Announcement</option>
                            <option value="fee_reminder" {{ old('type') === 'fee_reminder' ? 'selected' : '' }}>Fee Reminder</option>
                            <option value="schedule_change" {{ old('type') === 'schedule_change' ? 'selected' : '' }}>Schedule Change</option>
                            <option value="general" {{ old('type') === 'general' ? 'selected' : '' }}>General</option>
                        </select>
                        @error('type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Content -->
                    <div>
                        <label for="content" class="block text-sm font-medium text-gray-700 mb-2">
                            Message Content <span class="text-red-500">*</span>
                        </label>
                        <textarea id="content" 
                                  name="content" 
                                  rows="6"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('content') border-red-500 @enderror"
                                  placeholder="Enter your message content here..."
                                  required>{{ old('content') }}</textarea>
                        @error('content')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Target Selection -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Target Recipients</h3>
                </div>
                
                <div class="p-6 space-y-6">
                    <!-- Target Type -->
                    <div>
                        <label for="target_type" class="block text-sm font-medium text-gray-700 mb-2">
                            Send To <span class="text-red-500">*</span>
                        </label>
                        <select id="target_type" 
                                name="target_type" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('target_type') border-red-500 @enderror"
                                required>
                            <option value="">Select target</option>
                            <option value="all" {{ old('target_type') === 'all' ? 'selected' : '' }}>All Users</option>
                            <option value="batch" {{ old('target_type') === 'batch' ? 'selected' : '' }}>Specific Batches</option>
                            <option value="student" {{ old('target_type') === 'student' ? 'selected' : '' }}>Specific Students</option>
                            <option value="role" {{ old('target_type') === 'role' ? 'selected' : '' }}>By Role</option>
                        </select>
                        @error('target_type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Batch Selection -->
                    <div id="batch_selection" class="hidden">
                        <label for="batch_ids" class="block text-sm font-medium text-gray-700 mb-2">
                            Select Batches
                        </label>
                        <div class="max-h-48 overflow-y-auto border border-gray-300 rounded-md p-3">
                            @foreach($batches as $batch)
                                <label class="flex items-center py-2">
                                    <input type="checkbox" 
                                           name="target_ids[]" 
                                           value="{{ $batch->id }}"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                           {{ in_array($batch->id, old('target_ids', [])) ? 'checked' : '' }}>
                                    <span class="ml-2 text-sm text-gray-700">{{ $batch->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Student Selection -->
                    <div id="student_selection" class="hidden">
                        <label for="student_ids" class="block text-sm font-medium text-gray-700 mb-2">
                            Select Students
                        </label>
                        <div class="max-h-48 overflow-y-auto border border-gray-300 rounded-md p-3">
                            @foreach($students as $student)
                                <label class="flex items-center py-2">
                                    <input type="checkbox" 
                                           name="target_ids[]" 
                                           value="{{ $student->id }}"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                           {{ in_array($student->id, old('target_ids', [])) ? 'checked' : '' }}>
                                    <span class="ml-2 text-sm text-gray-700">{{ $student->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Role Selection -->
                    <div id="role_selection" class="hidden">
                        <label for="role_ids" class="block text-sm font-medium text-gray-700 mb-2">
                            Select Roles
                        </label>
                        <div class="space-y-2">
                            @foreach($roles as $role)
                                <label class="flex items-center">
                                    <input type="checkbox" 
                                           name="target_ids[]" 
                                           value="{{ $role }}"
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                           {{ in_array($role, old('target_ids', [])) ? 'checked' : '' }}>
                                    <span class="ml-2 text-sm text-gray-700 capitalize">{{ $role }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @error('target_ids')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <!-- Recipient Preview -->
                    <div id="recipient_preview" class="hidden">
                        <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                            <h4 class="text-sm font-medium text-blue-900 mb-2">Recipients Preview</h4>
                            <div id="recipient_count" class="text-sm text-blue-700"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery Options -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Delivery Options</h3>
                </div>
                
                <div class="p-6 space-y-6">
                    <!-- Delivery Method -->
                    <div>
                        <label for="delivery_method" class="block text-sm font-medium text-gray-700 mb-2">
                            Delivery Method <span class="text-red-500">*</span>
                        </label>
                        <select id="delivery_method" 
                                name="delivery_method" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('delivery_method') border-red-500 @enderror"
                                required>
                            <option value="system" {{ old('delivery_method') === 'system' ? 'selected' : '' }}>System Notification</option>
                            <option value="email" {{ old('delivery_method') === 'email' ? 'selected' : '' }}>Email</option>
                            <option value="sms" {{ old('delivery_method') === 'sms' ? 'selected' : '' }}>SMS</option>
                            <option value="whatsapp" {{ old('delivery_method') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                        </select>
                        @error('delivery_method')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Schedule Option -->
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" 
                                   id="schedule_toggle"
                                   class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700">Schedule for later</span>
                        </label>
                    </div>

                    <!-- Scheduled Date -->
                    <div id="schedule_date" class="hidden">
                        <label for="scheduled_at" class="block text-sm font-medium text-gray-700 mb-2">
                            Schedule Date & Time
                        </label>
                        <input type="datetime-local" 
                               id="scheduled_at" 
                               name="scheduled_at" 
                               value="{{ old('scheduled_at') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('scheduled_at') border-red-500 @enderror">
                        @error('scheduled_at')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('messages.index') }}" 
                   class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit" 
                        name="send_now" 
                        value="0"
                        class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Save as Draft
                </button>
                <button type="submit" 
                        name="send_now" 
                        value="1"
                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    Send Now
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const targetType = document.getElementById('target_type');
    const batchSelection = document.getElementById('batch_selection');
    const studentSelection = document.getElementById('student_selection');
    const roleSelection = document.getElementById('role_selection');
    const recipientPreview = document.getElementById('recipient_preview');
    const scheduleToggle = document.getElementById('schedule_toggle');
    const scheduleDate = document.getElementById('schedule_date');

    // Handle target type changes
    targetType.addEventListener('change', function() {
        // Hide all selections
        batchSelection.classList.add('hidden');
        studentSelection.classList.add('hidden');
        roleSelection.classList.add('hidden');
        recipientPreview.classList.add('hidden');

        // Show relevant selection
        switch(this.value) {
            case 'batch':
                batchSelection.classList.remove('hidden');
                break;
            case 'student':
                studentSelection.classList.remove('hidden');
                break;
            case 'role':
                roleSelection.classList.remove('hidden');
                break;
        }

        updateRecipientPreview();
    });

    // Handle schedule toggle
    scheduleToggle.addEventListener('change', function() {
        if (this.checked) {
            scheduleDate.classList.remove('hidden');
        } else {
            scheduleDate.classList.add('hidden');
        }
    });

    // Handle checkbox changes for recipient preview
    document.addEventListener('change', function(e) {
        if (e.target.name === 'target_ids[]') {
            updateRecipientPreview();
        }
    });

    function updateRecipientPreview() {
        const targetTypeValue = targetType.value;
        const selectedIds = Array.from(document.querySelectorAll('input[name="target_ids[]"]:checked')).map(cb => cb.value);

        if (targetTypeValue === 'all') {
            recipientPreview.classList.remove('hidden');
            document.getElementById('recipient_count').textContent = 'All users in your branch will receive this message.';
            return;
        }

        if (selectedIds.length > 0) {
            // Make AJAX request to get recipient count
            fetch('{{ route("messages.recipients") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    target_type: targetTypeValue,
                    target_ids: selectedIds
                })
            })
            .then(response => response.json())
            .then(data => {
                recipientPreview.classList.remove('hidden');
                document.getElementById('recipient_count').textContent = `${data.count} recipients will receive this message.`;
            })
            .catch(error => {
                console.error('Error:', error);
            });
        } else {
            recipientPreview.classList.add('hidden');
        }
    }

    // Initialize on page load
    if (targetType.value) {
        targetType.dispatchEvent(new Event('change'));
    }
});
</script>
@endpush
@endsection