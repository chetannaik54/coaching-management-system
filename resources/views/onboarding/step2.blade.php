@extends('layouts.app')

@section('title', 'Step 2: User Setup')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 py-8">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Step 2: User Setup</h1>
            <p class="text-gray-600">Add teachers and administrators to your system</p>
        </div>

        <!-- Progress Indicator -->
        <div class="max-w-4xl mx-auto mb-8">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-green-500 text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <span class="ml-2 text-sm font-medium text-green-600">Branch Setup</span>
                </div>
                <div class="flex-1 h-1 mx-4 bg-green-500"></div>
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-500 text-white">2</div>
                    <span class="ml-2 text-sm font-medium text-blue-600">User Setup</span>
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
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <!-- Branch Info -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <h3 class="font-semibold text-blue-900 mb-1">Setting up users for: {{ $branch->name }}</h3>
                    <p class="text-blue-800 text-sm">{{ $branch->address }}</p>
                </div>

                <form id="step2-form">
                    @csrf
                    
                    <div class="mb-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-900">Add Users</h3>
                            <button type="button" 
                                    id="add-user-btn" 
                                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm transition-colors">
                                + Add User
                            </button>
                        </div>
                        
                        <p class="text-gray-600 text-sm mb-4">
                            Add teachers and administrators who will use the system. Default password is "password123" - users should change it on first login.
                        </p>

                        <!-- Users Container -->
                        <div id="users-container" class="space-y-4">
                            <!-- Initial user form will be added here -->
                        </div>
                    </div>

                    <!-- Skip Option -->
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
                        <label class="flex items-center">
                            <input type="checkbox" id="skip-users" class="mr-2">
                            <span class="text-sm text-gray-700">Skip user setup for now (you can add users later from the dashboard)</span>
                        </label>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-between items-center pt-6 border-t">
                        <a href="{{ route('onboarding.step1') }}" class="text-gray-600 hover:text-gray-700 transition-colors">
                            ← Back to Step 1
                        </a>
                        
                        <button type="submit" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                id="submit-btn">
                            <span id="submit-text">Continue to Step 3</span>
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
    const usersContainer = document.getElementById('users-container');
    const addUserBtn = document.getElementById('add-user-btn');
    const form = document.getElementById('step2-form');
    const skipUsersCheckbox = document.getElementById('skip-users');
    let userCount = 0;

    // Add initial user form
    addUserForm();

    // Add user button click
    addUserBtn.addEventListener('click', function() {
        addUserForm();
    });

    // Skip users checkbox
    skipUsersCheckbox.addEventListener('change', function() {
        const userForms = document.querySelectorAll('.user-form');
        userForms.forEach(form => {
            const inputs = form.querySelectorAll('input, select');
            inputs.forEach(input => {
                input.disabled = this.checked;
                if (this.checked) {
                    input.removeAttribute('required');
                } else {
                    if (input.name.includes('name') || input.name.includes('email') || input.name.includes('role')) {
                        input.setAttribute('required', 'required');
                    }
                }
            });
        });
    });

    // Form submission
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
        
        fetch('{{ route("onboarding.process-step2") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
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
            submitText.textContent = 'Continue to Step 3';
            submitSpinner.classList.add('hidden');
        });
    });

    function addUserForm() {
        const userForm = document.createElement('div');
        userForm.className = 'user-form border border-gray-200 rounded-lg p-4';
        userForm.innerHTML = `
            <div class="flex justify-between items-center mb-4">
                <h4 class="font-medium text-gray-900">User ${userCount + 1}</h4>
                ${userCount > 0 ? '<button type="button" class="remove-user text-red-600 hover:text-red-700 text-sm">Remove</button>' : ''}
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                    <input type="text" 
                           name="users[${userCount}][name]" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="John Doe"
                           required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                    <input type="email" 
                           name="users[${userCount}][email]" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="john@example.com"
                           required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                    <select name="users[${userCount}][role]" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            required>
                        <option value="">Select role...</option>
                        <option value="admin">Administrator</option>
                        <option value="teacher">Teacher</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                    <input type="tel" 
                           name="users[${userCount}][phone]" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="+1 (555) 123-4567">
                </div>
            </div>
        `;
        
        usersContainer.appendChild(userForm);
        
        // Add remove functionality
        const removeBtn = userForm.querySelector('.remove-user');
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                userForm.remove();
                updateUserNumbers();
            });
        }
        
        userCount++;
    }

    function updateUserNumbers() {
        const userForms = document.querySelectorAll('.user-form');
        userForms.forEach((form, index) => {
            const title = form.querySelector('h4');
            title.textContent = `User ${index + 1}`;
            
            // Update input names
            const inputs = form.querySelectorAll('input, select');
            inputs.forEach(input => {
                const name = input.name;
                if (name && name.includes('[')) {
                    const baseName = name.substring(name.indexOf(']') + 1);
                    input.name = `users[${index}]${baseName}`;
                }
            });
        });
        
        userCount = userForms.length;
    }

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