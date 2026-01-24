@extends('layouts.app')

@section('title', 'Step 4: Complete Setup')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 py-8">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Step 4: Complete Setup</h1>
            <p class="text-gray-600">Review your configuration and complete the onboarding process</p>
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
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-green-500 text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <span class="ml-2 text-sm font-medium text-green-600">User Setup</span>
                </div>
                <div class="flex-1 h-1 mx-4 bg-green-500"></div>
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-green-500 text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <span class="ml-2 text-sm font-medium text-green-600">Data Import</span>
                </div>
                <div class="flex-1 h-1 mx-4 bg-green-500"></div>
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-500 text-white">4</div>
                    <span class="ml-2 text-sm font-medium text-blue-600">Complete</span>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                <!-- Success Header -->
                <div class="text-center mb-8">
                    <div class="w-20 h-20 mx-auto mb-4 bg-green-100 rounded-full flex items-center justify-center">
                        <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">🎉 Setup Almost Complete!</h2>
                    <p class="text-gray-600">Your Education Management System is ready to use</p>
                </div>

                <!-- Setup Summary -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Setup Summary</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        <!-- Branch Info -->
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex items-center mb-2">
                                <div class="text-2xl mr-2">🏢</div>
                                <h4 class="font-medium text-blue-900">Branch</h4>
                            </div>
                            <p class="text-sm text-blue-800 font-medium">{{ $summary['branch_name'] }}</p>
                            <p class="text-xs text-blue-600">Active and configured</p>
                        </div>

                        <!-- Users -->
                        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                            <div class="flex items-center mb-2">
                                <div class="text-2xl mr-2">👥</div>
                                <h4 class="font-medium text-green-900">Users</h4>
                            </div>
                            <p class="text-sm text-green-800 font-medium">{{ $summary['total_users'] }} users</p>
                            <p class="text-xs text-green-600">Ready to access system</p>
                        </div>

                        <!-- Students -->
                        <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                            <div class="flex items-center mb-2">
                                <div class="text-2xl mr-2">🎓</div>
                                <h4 class="font-medium text-purple-900">Students</h4>
                            </div>
                            <p class="text-sm text-purple-800 font-medium">{{ $summary['total_students'] }} students</p>
                            <p class="text-xs text-purple-600">
                                @if($summary['total_students'] > 0)
                                    Imported successfully
                                @else
                                    Ready for manual entry
                                @endif
                            </p>
                        </div>

                        <!-- Batches -->
                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                            <div class="flex items-center mb-2">
                                <div class="text-2xl mr-2">📚</div>
                                <h4 class="font-medium text-orange-900">Batches</h4>
                            </div>
                            <p class="text-sm text-orange-800 font-medium">{{ $summary['total_batches'] }} batches</p>
                            <p class="text-xs text-orange-600">
                                @if($summary['total_batches'] > 0)
                                    Classes configured
                                @else
                                    Ready for setup
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Final Configuration -->
                <form id="step4-form">
                    @csrf
                    
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Final Preferences</h3>
                        
                        <div class="space-y-4">
                            <!-- Notifications -->
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <h4 class="font-medium text-gray-900 mb-3">Notification Settings</h4>
                                
                                <div class="space-y-3">
                                    <label class="flex items-center">
                                        <input type="checkbox" name="notifications_enabled" value="1" class="mr-3" checked>
                                        <span class="text-sm text-gray-700">Enable system notifications</span>
                                    </label>
                                    
                                    <label class="flex items-center">
                                        <input type="checkbox" name="email_notifications" value="1" class="mr-3" checked>
                                        <span class="text-sm text-gray-700">Send email notifications for important events</span>
                                    </label>
                                    
                                    <label class="flex items-center">
                                        <input type="checkbox" name="sms_notifications" value="1" class="mr-3">
                                        <span class="text-sm text-gray-700">Enable SMS notifications (requires configuration)</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Next Steps -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">What's Next?</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="border border-gray-200 rounded-lg p-4">
                                <h4 class="font-medium text-gray-900 mb-2">📊 Dashboard</h4>
                                <p class="text-sm text-gray-600 mb-3">
                                    Access your main dashboard to view system overview, today's classes, and quick actions.
                                </p>
                                <div class="text-xs text-blue-600">Available immediately after setup</div>
                            </div>
                            
                            <div class="border border-gray-200 rounded-lg p-4">
                                <h4 class="font-medium text-gray-900 mb-2">👥 Manage Students</h4>
                                <p class="text-sm text-gray-600 mb-3">
                                    Add new students, manage enrollments, and track attendance from the students section.
                                </p>
                                <div class="text-xs text-blue-600">Navigate to Students → Add Student</div>
                            </div>
                            
                            <div class="border border-gray-200 rounded-lg p-4">
                                <h4 class="font-medium text-gray-900 mb-2">📚 Create Batches</h4>
                                <p class="text-sm text-gray-600 mb-3">
                                    Set up classes, assign teachers, and create timetables for your batches.
                                </p>
                                <div class="text-xs text-blue-600">Navigate to Batches → Create Batch</div>
                            </div>
                            
                            <div class="border border-gray-200 rounded-lg p-4">
                                <h4 class="font-medium text-gray-900 mb-2">💰 Fee Management</h4>
                                <p class="text-sm text-gray-600 mb-3">
                                    Configure fee structures, record payments, and generate fee reports.
                                </p>
                                <div class="text-xs text-blue-600">Navigate to Fees → Fee Plans</div>
                            </div>
                        </div>
                    </div>

                    <!-- Help & Support -->
                    <div class="mb-8 bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <h4 class="font-medium text-blue-900 mb-2">Need Help Getting Started?</h4>
                        <p class="text-sm text-blue-800 mb-3">
                            We're here to help you make the most of your Education Management System.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <a href="#" class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded transition-colors">
                                📖 User Guide
                            </a>
                            <a href="#" class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded transition-colors">
                                🎥 Video Tutorials
                            </a>
                            <a href="#" class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded transition-colors">
                                💬 Contact Support
                            </a>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-between items-center pt-6 border-t">
                        <a href="{{ route('onboarding.step3') }}" class="text-gray-600 hover:text-gray-700 transition-colors">
                            ← Back to Step 3
                        </a>
                        
                        <button type="submit" 
                                class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-lg text-lg font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                id="submit-btn">
                            <span id="submit-text">🚀 Complete Setup & Go to Dashboard</span>
                            <div id="submit-spinner" class="hidden inline-block ml-2">
                                <div class="animate-spin rounded-full h-5 w-5 border-b-2 border-white"></div>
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
    const form = document.getElementById('step4-form');

    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');
        const submitSpinner = document.getElementById('submit-spinner');
        
        // Show loading state
        submitBtn.disabled = true;
        submitText.textContent = '🎉 Completing Setup...';
        submitSpinner.classList.remove('hidden');
        
        const formData = new FormData(form);
        
        fetch('{{ route("onboarding.complete") }}', {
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
                
                // Show completion animation
                submitText.textContent = '✅ Setup Complete!';
                
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 2000);
            } else {
                showMessage(data.message, 'error');
                // Reset button state
                submitBtn.disabled = false;
                submitText.textContent = '🚀 Complete Setup & Go to Dashboard';
                submitSpinner.classList.add('hidden');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('An error occurred. Please try again.', 'error');
            
            // Reset button state
            submitBtn.disabled = false;
            submitText.textContent = '🚀 Complete Setup & Go to Dashboard';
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