<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Upload Study Material') }}
            </h2>
            <a href="{{ route('study-materials.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                ← Back to Materials
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('study-materials.store') }}" enctype="multipart/form-data" class="space-y-6">
                        @csrf

                        <!-- Title -->
                        <div>
                            <x-input-label for="title" :value="__('Title')" />
                            <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required autofocus />
                            <x-input-error class="mt-2" :messages="$errors->get('title')" />
                        </div>

                        <!-- Description -->
                        <div>
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('description')" />
                        </div>

                        <!-- Batch Selection -->
                        <div>
                            <x-input-label for="batch_id" :value="__('Batch')" />
                            <select id="batch_id" name="batch_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                <option value="">Select a batch</option>
                                @foreach($batches as $batch)
                                    <option value="{{ $batch->id }}" {{ old('batch_id') == $batch->id ? 'selected' : '' }}>
                                        {{ $batch->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('batch_id')" />
                        </div>

                        <!-- Chapter -->
                        <div>
                            <x-input-label for="chapter" :value="__('Chapter (Optional)')" />
                            <x-text-input id="chapter" name="chapter" type="text" class="mt-1 block w-full" :value="old('chapter')" />
                            <x-input-error class="mt-2" :messages="$errors->get('chapter')" />
                        </div>

                        <!-- Material Type -->
                        <div>
                            <x-input-label for="type" :value="__('Material Type')" />
                            <select id="type" name="type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                <option value="">Select material type</option>
                                <option value="pdf" {{ old('type') == 'pdf' ? 'selected' : '' }}>PDF Document</option>
                                <option value="document" {{ old('type') == 'document' ? 'selected' : '' }}>Word Document</option>
                                <option value="presentation" {{ old('type') == 'presentation' ? 'selected' : '' }}>Presentation</option>
                                <option value="image" {{ old('type') == 'image' ? 'selected' : '' }}>Image</option>
                                <option value="video" {{ old('type') == 'video' ? 'selected' : '' }}>Video</option>
                                <option value="link" {{ old('type') == 'link' ? 'selected' : '' }}>External Link</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('type')" />
                        </div>

                        <!-- File Upload -->
                        <div id="file-upload-section">
                            <x-input-label for="file" :value="__('File')" />
                            <input id="file" name="file" type="file" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.mp4,.webm" />
                            <p class="mt-1 text-sm text-gray-500">Maximum file size: 100MB. Supported formats: PDF, DOC, DOCX, PPT, PPTX, JPG, JPEG, PNG, MP4, WEBM</p>
                            <x-input-error class="mt-2" :messages="$errors->get('file')" />
                        </div>

                        <!-- External Link -->
                        <div id="external-link-section" style="display: none;">
                            <x-input-label for="external_link" :value="__('External Link')" />
                            <x-text-input id="external_link" name="external_link" type="url" class="mt-1 block w-full" :value="old('external_link')" placeholder="https://example.com" />
                            <x-input-error class="mt-2" :messages="$errors->get('external_link')" />
                        </div>

                        <!-- Status -->
                        <div>
                            <x-input-label for="status" :value="__('Status')" />
                            <select id="status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('status')" />
                        </div>

                        <!-- Submit Buttons -->
                        <div class="flex items-center justify-end space-x-4">
                            <a href="{{ route('study-materials.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                                Cancel
                            </a>
                            <x-primary-button>
                                {{ __('Upload Material') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('type').addEventListener('change', function() {
            const fileSection = document.getElementById('file-upload-section');
            const linkSection = document.getElementById('external-link-section');
            const fileInput = document.getElementById('file');
            const linkInput = document.getElementById('external_link');
            
            if (this.value === 'link') {
                fileSection.style.display = 'none';
                linkSection.style.display = 'block';
                fileInput.removeAttribute('required');
                linkInput.setAttribute('required', 'required');
            } else {
                fileSection.style.display = 'block';
                linkSection.style.display = 'none';
                linkInput.removeAttribute('required');
                if (this.value !== '') {
                    fileInput.setAttribute('required', 'required');
                }
            }
        });

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const typeSelect = document.getElementById('type');
            if (typeSelect.value) {
                typeSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
</x-app-layout>