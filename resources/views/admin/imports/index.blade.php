@extends('layouts.app')

@section('title', 'Excel Import')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Excel Import</h1>
        <p class="text-gray-600 mt-2">Import students, batches, and fees from Excel files</p>
    </div>

    <!-- Import Type Selection -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Select Import Type</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <button type="button" 
                    class="import-type-btn p-4 border-2 border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors"
                    data-type="students">
                <div class="text-center">
                    <div class="text-2xl mb-2">👥</div>
                    <div class="font-medium text-gray-900">Students</div>
                    <div class="text-sm text-gray-500">Import student records</div>
                </div>
            </button>

            <button type="button" 
                    class="import-type-btn p-4 border-2 border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors"
                    data-type="batches">
                <div class="text-center">
                    <div class="text-2xl mb-2">📚</div>
                    <div class="font-medium text-gray-900">Batches</div>
                    <div class="text-sm text-gray-500">Import batch/class data</div>
                </div>
            </button>

            <button type="button" 
                    class="import-type-btn p-4 border-2 border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors"
                    data-type="fees">
                <div class="text-center">
                    <div class="text-2xl mb-2">💰</div>
                    <div class="font-medium text-gray-900">Fees</div>
                    <div class="text-sm text-gray-500">Import fee structures</div>
                </div>
            </button>

            <button type="button" 
                    class="import-type-btn p-4 border-2 border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors"
                    data-type="fee_records">
                <div class="text-center">
                    <div class="text-2xl mb-2">📊</div>
                    <div class="font-medium text-gray-900">Fee Records</div>
                    <div class="text-sm text-gray-500">Import payment records</div>
                </div>
            </button>
        </div>
    </div>

    <!-- Import Interface -->
    <div id="import-interface" class="bg-white rounded-lg shadow-md p-6 hidden">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-gray-900">
                Import <span id="import-type-title"></span>
            </h2>
            <button id="download-sample" 
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors">
                📥 Download Sample File
            </button>
        </div>

        <!-- Required Headers Info -->
        <div id="headers-info" class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6 hidden">
            <h3 class="font-medium text-blue-900 mb-2">Required Headers:</h3>
            <div id="headers-list" class="text-sm text-blue-800"></div>
        </div>

        <!-- File Upload -->
        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">
                Select Excel File
            </label>
            <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-gray-400 transition-colors">
                <input type="file" 
                       id="excel-file" 
                       accept=".xlsx,.xls,.csv" 
                       class="hidden">
                <label for="excel-file" class="cursor-pointer">
                    <div class="text-4xl text-gray-400 mb-2">📁</div>
                    <div class="text-gray-600">
                        Click to select Excel file or drag and drop
                    </div>
                    <div class="text-sm text-gray-500 mt-1">
                        Supports .xlsx, .xls, and .csv files (max 10MB)
                    </div>
                </label>
            </div>
            <div id="file-info" class="mt-2 text-sm text-gray-600 hidden"></div>
        </div>

        <!-- File Preview -->
        <div id="file-preview" class="mb-6 hidden">
            <h3 class="font-medium text-gray-900 mb-3">File Preview</h3>
            <div class="bg-gray-50 rounded-lg p-4">
                <div id="preview-info" class="mb-3 text-sm text-gray-600"></div>
                <div class="overflow-x-auto">
                    <table id="preview-table" class="min-w-full divide-y divide-gray-200">
                        <thead id="preview-headers" class="bg-gray-100"></thead>
                        <tbody id="preview-rows" class="bg-white divide-y divide-gray-200"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Import Button -->
        <div class="flex justify-end">
            <button id="import-btn" 
                    class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    disabled>
                <span id="import-btn-text">Import Data</span>
                <div id="import-spinner" class="hidden inline-block ml-2">
                    <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                </div>
            </button>
        </div>
    </div>

    <!-- Import Results -->
    <div id="import-results" class="mt-6 hidden">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Import Results</h3>
            
            <div id="import-summary" class="mb-4"></div>
            
            <div id="import-errors" class="hidden">
                <h4 class="font-medium text-red-900 mb-2">Errors:</h4>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                    <div id="errors-list" class="text-sm text-red-800"></div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedType = null;
    let uploadedFile = null;

    // Import type selection
    document.querySelectorAll('.import-type-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active state from all buttons
            document.querySelectorAll('.import-type-btn').forEach(b => {
                b.classList.remove('border-blue-500', 'bg-blue-50');
                b.classList.add('border-gray-200');
            });

            // Add active state to clicked button
            this.classList.remove('border-gray-200');
            this.classList.add('border-blue-500', 'bg-blue-50');

            selectedType = this.dataset.type;
            document.getElementById('import-type-title').textContent = this.querySelector('.font-medium').textContent;
            
            // Show import interface
            document.getElementById('import-interface').classList.remove('hidden');
            
            // Load required headers
            loadRequiredHeaders(selectedType);
            
            // Reset file input and preview
            resetFileInput();
        });
    });

    // File input change
    document.getElementById('excel-file').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            uploadedFile = file;
            showFileInfo(file);
            previewFile(file);
        }
    });

    // Download sample file
    document.getElementById('download-sample').addEventListener('click', function() {
        if (!selectedType) return;
        
        window.location.href = `/admin/imports/sample?type=${selectedType}`;
    });

    // Import button
    document.getElementById('import-btn').addEventListener('click', function() {
        if (!uploadedFile || !selectedType) return;
        
        performImport();
    });

    function loadRequiredHeaders(type) {
        fetch(`/admin/imports/headers?type=${type}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const headersList = document.getElementById('headers-list');
                    headersList.innerHTML = '';
                    
                    Object.entries(data.headers).forEach(([key, description]) => {
                        const div = document.createElement('div');
                        div.className = 'mb-1';
                        div.innerHTML = `<strong>${key}:</strong> ${description}`;
                        headersList.appendChild(div);
                    });
                    
                    document.getElementById('headers-info').classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Error loading headers:', error);
            });
    }

    function showFileInfo(file) {
        const fileInfo = document.getElementById('file-info');
        fileInfo.innerHTML = `
            <strong>File:</strong> ${file.name} 
            <strong>Size:</strong> ${(file.size / 1024 / 1024).toFixed(2)} MB
        `;
        fileInfo.classList.remove('hidden');
    }

    function previewFile(file) {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('import_type', selectedType);

        fetch('/admin/imports/preview', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPreview(data.preview);
                document.getElementById('import-btn').disabled = false;
            } else {
                showError('Preview failed: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error previewing file:', error);
            showError('Failed to preview file');
        });
    }

    function showPreview(preview) {
        const previewDiv = document.getElementById('file-preview');
        const previewInfo = document.getElementById('preview-info');
        const headersRow = document.getElementById('preview-headers');
        const rowsBody = document.getElementById('preview-rows');

        previewInfo.textContent = `Total rows: ${preview.total_rows} (showing first ${preview.preview_rows.length} rows)`;

        // Clear previous content
        headersRow.innerHTML = '';
        rowsBody.innerHTML = '';

        // Add headers
        preview.headers.forEach(header => {
            const th = document.createElement('th');
            th.className = 'px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider';
            th.textContent = header;
            headersRow.appendChild(th);
        });

        // Add preview rows
        preview.preview_rows.forEach(row => {
            const tr = document.createElement('tr');
            Object.values(row).forEach(value => {
                const td = document.createElement('td');
                td.className = 'px-6 py-4 whitespace-nowrap text-sm text-gray-900';
                td.textContent = value || '';
                tr.appendChild(td);
            });
            rowsBody.appendChild(tr);
        });

        previewDiv.classList.remove('hidden');
    }

    function performImport() {
        const importBtn = document.getElementById('import-btn');
        const btnText = document.getElementById('import-btn-text');
        const spinner = document.getElementById('import-spinner');

        // Show loading state
        importBtn.disabled = true;
        btnText.textContent = 'Importing...';
        spinner.classList.remove('hidden');

        const formData = new FormData();
        formData.append('file', uploadedFile);
        
        if (selectedType === 'fee_records') {
            formData.append('import_type', 'fee_records');
        }

        let endpoint = '/admin/imports/';
        switch (selectedType) {
            case 'students':
                endpoint += 'students';
                break;
            case 'batches':
                endpoint += 'batches';
                break;
            case 'fees':
            case 'fee_records':
                endpoint += 'fees';
                break;
        }

        fetch(endpoint, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            showImportResults(data);
        })
        .catch(error => {
            console.error('Error importing:', error);
            showError('Import failed: ' + error.message);
        })
        .finally(() => {
            // Reset button state
            importBtn.disabled = false;
            btnText.textContent = 'Import Data';
            spinner.classList.add('hidden');
        });
    }

    function showImportResults(result) {
        const resultsDiv = document.getElementById('import-results');
        const summaryDiv = document.getElementById('import-summary');
        const errorsDiv = document.getElementById('import-errors');
        const errorsList = document.getElementById('errors-list');

        // Show summary
        const summaryClass = result.success ? 'text-green-800 bg-green-50 border-green-200' : 'text-red-800 bg-red-50 border-red-200';
        summaryDiv.innerHTML = `
            <div class="border rounded-lg p-4 ${summaryClass}">
                <div class="font-medium">${result.message}</div>
                <div class="text-sm mt-1">
                    Imported: ${result.imported_count} | Skipped: ${result.skipped_count}
                </div>
            </div>
        `;

        // Show errors if any
        if (result.has_errors && result.errors.length > 0) {
            errorsList.innerHTML = '';
            result.errors.forEach(error => {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'mb-2 p-2 bg-white border border-red-300 rounded';
                errorDiv.innerHTML = `
                    <div class="font-medium">Row ${error.row}:</div>
                    <ul class="list-disc list-inside text-sm">
                        ${error.errors.map(err => `<li>${err}</li>`).join('')}
                    </ul>
                `;
                errorsList.appendChild(errorDiv);
            });
            errorsDiv.classList.remove('hidden');
        } else {
            errorsDiv.classList.add('hidden');
        }

        resultsDiv.classList.remove('hidden');
    }

    function showError(message) {
        const resultsDiv = document.getElementById('import-results');
        const summaryDiv = document.getElementById('import-summary');
        
        summaryDiv.innerHTML = `
            <div class="border border-red-200 rounded-lg p-4 text-red-800 bg-red-50">
                <div class="font-medium">Error</div>
                <div class="text-sm mt-1">${message}</div>
            </div>
        `;
        
        resultsDiv.classList.remove('hidden');
    }

    function resetFileInput() {
        document.getElementById('excel-file').value = '';
        document.getElementById('file-info').classList.add('hidden');
        document.getElementById('file-preview').classList.add('hidden');
        document.getElementById('import-results').classList.add('hidden');
        document.getElementById('import-btn').disabled = true;
        uploadedFile = null;
    }
});
</script>
@endpush
@endsection