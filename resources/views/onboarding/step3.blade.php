@extends('layouts.app')

@section('title', 'Step 3: Data Import')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 py-8">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Step 3: Data Import</h1>
            <p class="text-gray-600">Import your existing data or set up manually</p>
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
                    <div class="flex items-center justify-center w-10 h-10 rounded-full bg-blue-500 text-white">3</div>
                    <span class="ml-2 text-sm font-medium text-blue-600">Data Import</span>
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
                    <h3 class="font-semibold text-blue-900 mb-1">Setting up data for: {{ $branch->name }}</h3>
                    <p class="text-blue-800 text-sm">Choose how you want to populate your system with data</p>
                </div>

                <form id="step3-form">
                    @csrf
                    
                    <!-- Import Method Selection -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Choose Your Data Setup Method</h3>
                        
                        <div class="space-y-4">
                            <!-- Excel Import Option -->
                            <label class="flex items-start p-6 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-blue-300 transition-colors">
                                <input type="radio" name="import_method" value="excel" class="mt-1 mr-4" checked>
                                <div class="flex-1">
                                    <div class="flex items-center mb-2">
                                        <div class="text-2xl mr-3">📊</div>
                                        <div class="font-medium text-gray-900">Import from Excel Files</div>
                                    </div>
                                    <div class="text-sm text-gray-600 mb-3">
                                        Upload Excel files with your existing student, batch, and fee data. Perfect for migrating from other systems.
                                    </div>
                                    <div class="text-xs text-blue-600">
                                        ✓ Fastest setup for existing data ✓ Bulk import capability ✓ Data validation included
                                    </div>
                                </div>
                            </label>
                            
                            <!-- Manual Setup Option -->
                            <label class="flex items-start p-6 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-blue-300 transition-colors">
                                <input type="radio" name="import_method" value="manual" class="mt-1 mr-4">
                                <div class="flex-1">
                                    <div class="flex items-center mb-2">
                                        <div class="text-2xl mr-3">✏️</div>
                                        <div class="font-medium text-gray-900">Manual Setup</div>
                                    </div>
                                    <div class="text-sm text-gray-600 mb-3">
                                        Start with a clean system and add data manually through the dashboard. Ideal for new institutions.
                                    </div>
                                    <div class="text-xs text-green-600">
                                        ✓ Full control over data entry ✓ Learn the system gradually ✓ No file preparation needed
                                    </div>
                                </div>
                            </label>
                            
                            <!-- Skip Option -->
                            <label class="flex items-start p-6 border-2 border-gray-200 rounded-lg cursor-pointer hover:border-blue-300 transition-colors">
                                <input type="radio" name="import_method" value="skip" class="mt-1 mr-4">
                                <div class="flex-1">
                                    <div class="flex items-center mb-2">
                                        <div class="text-2xl mr-3">⏭️</div>
                                        <div class="font-medium text-gray-900">Skip for Now</div>
                                    </div>
                                    <div class="text-sm text-gray-600 mb-3">
                                        Complete the setup without importing data. You can add data later from the dashboard.
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        ✓ Quick setup completion ✓ Add data when ready ✓ Explore system first
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Excel Import Section -->
                    <div id="excel-import-section" class="mb-8">
                        <h4 class="text-md font-semibold text-gray-900 mb-4">Excel Import Options</h4>
                        
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                            <div class="flex items-start">
                                <div class="text-yellow-600 mr-2">⚠️</div>
                                <div class="text-sm text-yellow-800">
                                    <strong>Important:</strong> Make sure your Excel files follow the required format. 
                                    <a href="#" id="download-samples" class="text-blue-600 hover:text-blue-700 underline">Download sample files</a> 
                                    to see the expected structure.
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Students Import -->
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex items-center mb-3">
                                    <div class="text-2xl mr-2">👥</div>
                                    <h5 class="font-medium text-gray-900">Students</h5>
                                </div>
                                <p class="text-sm text-gray-600 mb-3">Import student records with personal details and contact information.</p>
                                <div class="space-y-2">
                                    <input type="file" id="students-file" accept=".xlsx,.xls,.csv" class="hidden">
                                    <button type="button" 
                                            onclick="document.getElementById('students-file').click()" 
                                            class="w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded text-sm border border-blue-200 transition-colors">
                                        Choose File
                                    </button>
                                    <div id="students-file-info" class="text-xs text-gray-500 hidden"></div>
                                </div>
                            </div>

                            <!-- Batches Import -->
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex items-center mb-3">
                                    <div class="text-2xl mr-2">📚</div>
                                    <h5 class="font-medium text-gray-900">Batches</h5>
                                </div>
                                <p class="text-sm text-gray-600 mb-3">Import class/batch information with schedules and teacher assignments.</p>
                                <div class="space-y-2">
                                    <input type="file" id="batches-file" accept=".xlsx,.xls,.csv" class="hidden">
                                    <button type="button" 
                                            onclick="document.getElementById('batches-file').click()" 
                                            class="w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded text-sm border border-blue-200 transition-colors">
                                        Choose File
                                    </button>
                                    <div id="batches-file-info" class="text-xs text-gray-500 hidden"></div>
                                </div>
                            </div>

                            <!-- Fees Import -->
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex items-center mb-3">
                                    <div class="text-2xl mr-2">💰</div>
                                    <h5 class="font-medium text-gray-900">Fees</h5>
                                </div>
                                <p class="text-sm text-gray-600 mb-3">Import fee structures and payment records for students.</p>
                                <div class="space-y-2">
                                    <input type="file" id="fees-file" accept=".xlsx,.xls,.csv" class="hidden">
                                    <button type="button" 
                                            onclick="document.getElementById('fees-file').click()" 
                                            class="w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded text-sm border border-blue-200 transition-colors">
                                        Choose File
                                    </button>
                                    <div id="fees-file-info" class="text-xs text-gray-500 hidden"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Import Button -->
                        <div class="mt-6 text-center">
                            <button type="button" 
                                    id="start-import-btn" 
                                    class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                    disabled>
                                Start Import Process
                            </button>
                        </div>

                        <!-- Import Progress -->
                        <div id="import-progress" class="mt-6 hidden">
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <h5 class="font-medium text-gray-900 mb-3">Import Progress</h5>
                                <div id="import-status" class="space-y-2 text-sm"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Setup Section -->
                    <div id="manual-setup-section" class="mb-8 hidden">
                        <h4 class="text-md font-semibold text-gray-900 mb-4">Manual Setup</h4>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <div class="text-green-600 mr-2">✓</div>
                                <div class="text-sm text-green-800">
                                    <strong>Ready for manual setup!</strong> After completing the onboarding, you can add students, batches, and fees through the dashboard. 
                                    The system will guide you through each step.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Skip Section -->
                    <div id="skip-section" class="mb-8 hidden">
                        <h4 class="text-md font-semibold text-gray-900 mb-4">Skip Data Import</h4>
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <div class="text-blue-600 mr-2">ℹ️</div>
                                <div class="text-sm text-blue-800">
                                    <strong>No problem!</strong> You can explore the system first and add data whenever you're ready. 
                                    All import and manual entry options will be available from the dashboard.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-between items-center pt-6 border-t">
                        <a href="{{ route('onboarding.step2') }}" class="text-gray-600 hover:text-gray-700 transition-colors">
                            ← Back to Step 2
                        </a>
                        
                        <button type="submit" 
                                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                id="submit-btn">
                            <span id="submit-text">Continue to Step 4</span>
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
    const form = document.getElementById('step3-form');
    const importMethodRadios = document.querySelectorAll('input[name="import_method"]');
    const excelSection = document.getElementById('excel-import-section');
    const manualSection = document.getElementById('manual-setup-section');
    const skipSection = document.getElementById('skip-section');
    const startImportBtn = document.getElementById('start-import-btn');
    
    let selectedFiles = {
        students: null,
        batches: null,
        fees: null
    };

    // Handle import method selection
    importMethodRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            excelSection.classList.add('hidden');
            manualSection.classList.add('hidden');
            skipSection.classList.add('hidden');
            
            if (this.value === 'excel') {
                excelSection.classList.remove('hidden');
            } else if (this.value === 'manual') {
                manualSection.classList.remove('hidden');
            } else if (this.value === 'skip') {
                skipSection.classList.remove('hidden');
            }
        });
    });

    // Handle file selections
    ['students', 'batches', 'fees'].forEach(type => {
        const fileInput = document.getElementById(`${type}-file`);
        const fileInfo = document.getElementById(`${type}-file-info`);
        
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                selectedFiles[type] = file;
                fileInfo.textContent = `${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                fileInfo.classList.remove('hidden');
                
                // Enable import button if at least one file is selected
                const hasFiles = Object.values(selectedFiles).some(file => file !== null);
                startImportBtn.disabled = !hasFiles;
            }
        });
    });

    // Download samples
    document.getElementById('download-samples').addEventListener('click', function(e) {
        e.preventDefault();
        // You can implement sample file downloads here
        alert('Sample files download will be implemented');
    });

    // Start import process
    startImportBtn.addEventListener('click', function() {
        const progressDiv = document.getElementById('import-progress');
        const statusDiv = document.getElementById('import-status');
        
        progressDiv.classList.remove('hidden');
        statusDiv.innerHTML = '<div class="text-blue-600">Starting import process...</div>';
        
        // Here you would implement the actual import process
        // For now, we'll simulate it
        setTimeout(() => {
            statusDiv.innerHTML = '<div class="text-green-600">✓ Import completed successfully!</div>';
        }, 2000);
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
        
        fetch('{{ route("onboarding.process-step3") }}', {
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
            submitText.textContent = 'Continue to Step 4';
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