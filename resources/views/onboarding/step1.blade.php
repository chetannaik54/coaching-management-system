@extends('layouts.app')

@section('title', 'Step 1: Branch Configuration')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 py-8">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Step 1: Branch Configuration</h1>
            <p class="text-gray-600">Set up your branch information and basic configuration</p>
        </div>

        <!-- Progress Indicator -->
        <div class="max-w-4xl mx-auto mb-8">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-500 text-white">1</div>
                    <span class="ml-2 text-sm font-medium text-blue-600">Branch Setup</span>
                </div>
                <div class="flex-1 h-1 mx-4 bg-gray-300"></div>
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-gray-300 text-gray-600">2</div>
                    <span class="ml-2 text-sm font-medium text-gray-500">User Setup</span>
                </div>
                <div class="flex-1 h-1 mx-4 bg-gray-300"></div>
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-gray-300 text-gray-600">3</div>
                    <span class="ml-2 text-sm font-medium text-gray-500">Data Import</span>
                </div>
                <div class="flex-1 h-1 mx-4 bg-gray-300"></div>
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-gray-300 text-gray-600">4</div>
                    <span class="ml-2 text-sm font-medium text-gray-500">Complete</span>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <form id="step1-form">
                    @csrf
                    
                    <!-- Branch Action Selection -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Choose Your Setup Option</h3>
                        
                        <div class="space-y-4">
                            <label class="flex items-start p-4 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-blue-300 transition-colors">
                                <input type="radio" name="action" value="create_new" class="mt-1 mr-3" checked>
                                <div>
                                    <div class="font-medium text-gray-900">Create New Branch</div>
                                    <div class="text-sm text-gray-600">Set up a new branch with complete configuration</div>
                                </div>
                            </label>
                            
                            @if($branches->count() > 0)
                            <label class="flex items-start p-4 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-blue-300 transition-colors">
                                <input type="radio" name="action" value="configure_existing" class="mt-1 mr-3">
                                <div>
                                    <div class="font-medium text-gray-900">Configure Existing Branch</div>
                                    <div class="text-sm text-gray-600">Use an existing branch and configure it for your needs</div>
                                </div>
                            </label>
                            @endif
                        </div>
                    </div>

                    <!-- New Branch Form -->
                    <div id="new-branch-form" class="space-y-6">
                        <h4 class="text-md font-semibold text-gray-900">New Branch Information</h4>
                        
                        <div>
                            <label for="branch_name" class="block text-sm font-medium text-gray-700 mb-2">Branch Name *</label>
                            <input type="text" 
                                   id="branch_name" 
                                   name="branch_name" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="e.g., Main Branch, Downtown Center"
                                   required>
                        </div>

                        <div>
                            <label for="branch_address" class="block text-sm font-medium text-gray-700 mb-2">Address *</label>
                            <textarea id="branch_address" 
                                      name="branch_address" 
                                      rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Complete address of your branch"
                                      required></textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="branch_phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                                <input type="tel" 
                                       id="branch_phone" 
                                       name="branch_phone" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="+1 (555) 123-4567"
                                       required>
                            </div>

                            <div>
                                <label for="branch_email" class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                                <input type="email" 
                                       id="branch_email" 
                                       name="branch_email" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="branch@example.com"
                                       required>
                            </div>
                        </div>
                    </div>

                    <!-- Existing Branch Selection -->
                    @if($branches->count() > 0)
                    <div id="existing-branch-form" class="space-y-6 hidden">
                        <h4 class="text-md font-semibold text-gray-900">Select Existing Branch</h4>
                        
                        <div>
                            <label for="existing_branch_id" class="block text-sm font-medium text-gray-700 mb-2">Available Branches</label>
                            <select id="existing_branch_id" 
                                    name="existing_branch_id" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select a branch...</option>
                                @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }} - {{ $branch->address }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @endif

                    <!-- Form Actions -->
                    <div class="flex justify-between items-center pt-6 border-t">
                        <a href="{{ route('onboarding.index') }}" class="text-gray-600 hover:text-gray-700 transition-colors">
                            ← Back to Overview
                        </a>
                        
                        <button type="submit" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                id="submit-btn">
                            <span id="submit-text">Continue to Step 2</span>
                            <div id="submit-spinner" class="hidden inline-block ml-2">
                                <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                            </div>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const actionRadios = document.querySelectorAll('input[name="action"]');
    const newBranchForm = document.getElementById('new-branch-form');
    const existingBranchForm = document.getElementById('existing-branch-form');
    const form = document.getElementById('step1-form');

    // Handle action selection
    actionRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'create_new') {
                newBranchForm.classList.remove('hidden');
                existingBranchForm.classList.add('hidden');
                
                // Make new branch fields required
                document.getElementById('branch_name').required = true;
                document.getElementById('branch_address').required = true;
                document.getElementById('branch_phone').required = true;
                document.getElementById('branch_email').required = true;
                document.getElementById('existing_branch_id').required = false;
            } else {
                newBranchForm.classList.add('hidden');
                existingBranchForm.classList.remove('hidden');
                
                // Make existing branch field required
                document.getElementById('branch_name').required = false;
                document.getElementById('branch_address').required = false;
                document.getElementById('branch_phone').required = false;
                document.getElementById('branch_email').required = false;
                document.getElementById('existing_branch_id').required = true;
            }
        });
    });

    // Handle form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');
        const submitSpinner = document.getElementById('submit-spinner');
        
        // Show loading state
        submitBtn.disabled = true;
        submitText.textContent = 'Processing...';
        submitSpinner.classList.remove('hidden');
        
        const formData = new FormData(form);
        
        fetch('{{ route("onboarding.process-step1") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message and redirect
                showMessage(data.message, 'success');
                setTimeout(() => {
                    window.location.href = data.next_step;
                }, 1500);
            } else {
                showMessage(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('An error occurred. Please try again.', 'error');
        })
        .finally(() => {
            // Reset button state
            submitBtn.disabled = false;
            submitText.textContent = 'Continue to Step 2';
            submitSpinner.classList.add('hidden');
        });
    });

    function showMessage(message, type) {
        // Remove existing messages
        const existingMessages = document.querySelectorAll('.alert-message');
        existingMessages.forEach(msg => msg.remove());
        
        const alertClass = type === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800';
        const messageDiv = document.createElement('div');
        messageDiv.className = `alert-message border rounded-lg p-4 mb-4 ${alertClass}`;
        messageDiv.textContent = message;
        
        form.insertBefore(messageDiv, form.firstChild);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            messageDiv.remove();
        }, 5000);
    }
});
</script>
@endpush
@endsection