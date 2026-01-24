<div 
    x-data="profileForm({{ $validationRules }}, {{ json_encode($formData) }})"
    x-init="init()"
    class="profile-form-component"
>
    <!-- Profile Form Header -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900">
            {{ __('Profile Information') }}
        </h2>
        <p class="mt-2 text-sm text-gray-600">
            {{ __('Update your profile information. Fields marked with * are required.') }}
        </p>
    </div>

    <!-- Success/Error Messages -->
    <div x-show="showMessage" x-transition class="mb-6">
        <div 
            x-show="messageType === 'success'"
            class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md"
        >
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium" x-text="message"></p>
                </div>
            </div>
        </div>
        
        <div 
            x-show="messageType === 'error'"
            class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md"
        >
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium" x-text="message"></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Form -->
    <form 
        @submit.prevent="submitForm()"
        class="space-y-8"
        novalidate
    >
        @csrf
        @method('PATCH')

        @foreach($sections as $sectionKey => $section)
            <div class="profile-section" x-data="{ expanded: {{ $section['expanded'] ? 'true' : 'false' }} }">
                <!-- Section Header -->
                <div class="section-header">
                    @if($section['collapsible'])
                        <button 
                            type="button"
                            @click="expanded = !expanded"
                            class="flex items-center justify-between w-full p-4 text-left bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors duration-200"
                        >
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">
                                    {{ $section['title'] }}
                                </h3>
                                @if($section['description'])
                                    <p class="text-sm text-gray-600 mt-1">
                                        {{ $section['description'] }}
                                    </p>
                                @endif
                            </div>
                            <svg 
                                class="w-5 h-5 text-gray-500 transition-transform duration-200"
                                :class="{ 'rotate-180': expanded }"
                                fill="none" 
                                stroke="currentColor" 
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                    @else
                        <div class="p-4 bg-gray-50 rounded-lg">
                            <h3 class="text-lg font-semibold text-gray-900">
                                {{ $section['title'] }}
                            </h3>
                            @if($section['description'])
                                <p class="text-sm text-gray-600 mt-1">
                                    {{ $section['description'] }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Section Fields -->
                <div 
                    x-show="expanded" 
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 transform scale-100"
                    x-transition:leave-end="opacity-0 transform scale-95"
                    class="section-fields mt-4 p-6 bg-white border border-gray-200 rounded-lg space-y-6"
                >
                    @foreach($section['fields'] as $fieldName => $fieldConfig)
                        <div class="field-group">
                            <!-- Field Label -->
                            <label 
                                for="{{ $fieldName }}" 
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                {{ $fieldConfig['label'] }}
                                @if($fieldConfig['required'])
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>

                            <!-- Field Input -->
                            @switch($fieldConfig['type'])
                                @case('text')
                                @case('email')
                                @case('tel')
                                @case('date')
                                    <input
                                        type="{{ $fieldConfig['type'] }}"
                                        id="{{ $fieldName }}"
                                        name="{{ $fieldName }}"
                                        x-model="formData.{{ $fieldName }}"
                                        @input="validateField('{{ $fieldName }}')"
                                        @blur="validateField('{{ $fieldName }}')"
                                        {{ $fieldConfig['readonly'] ? 'readonly' : '' }}
                                        {{ $fieldConfig['required'] ? 'required' : '' }}
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                        :class="{ 
                                            'border-red-300 focus:border-red-500 focus:ring-red-500': fieldErrors['{{ $fieldName }}'],
                                            'bg-gray-50': {{ $fieldConfig['readonly'] ? 'true' : 'false' }}
                                        }"
                                        placeholder="{{ $fieldConfig['label'] }}"
                                    />
                                    @break

                                @case('textarea')
                                    <textarea
                                        id="{{ $fieldName }}"
                                        name="{{ $fieldName }}"
                                        x-model="formData.{{ $fieldName }}"
                                        @input="validateField('{{ $fieldName }}')"
                                        @blur="validateField('{{ $fieldName }}')"
                                        {{ $fieldConfig['readonly'] ? 'readonly' : '' }}
                                        {{ $fieldConfig['required'] ? 'required' : '' }}
                                        rows="3"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                        :class="{ 
                                            'border-red-300 focus:border-red-500 focus:ring-red-500': fieldErrors['{{ $fieldName }}'],
                                            'bg-gray-50': {{ $fieldConfig['readonly'] ? 'true' : 'false' }}
                                        }"
                                        placeholder="{{ $fieldConfig['label'] }}"
                                    ></textarea>
                                    @break

                                @case('select')
                                    <select
                                        id="{{ $fieldName }}"
                                        name="{{ $fieldName }}"
                                        x-model="formData.{{ $fieldName }}"
                                        @change="validateField('{{ $fieldName }}')"
                                        {{ $fieldConfig['readonly'] ? 'disabled' : '' }}
                                        {{ $fieldConfig['required'] ? 'required' : '' }}
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                        :class="{ 
                                            'border-red-300 focus:border-red-500 focus:ring-red-500': fieldErrors['{{ $fieldName }}'],
                                            'bg-gray-50': {{ $fieldConfig['readonly'] ? 'true' : 'false' }}
                                        }"
                                    >
                                        @if(isset($fieldConfig['options']))
                                            @foreach($fieldConfig['options'] as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @break

                                @case('checkbox')
                                    <div class="flex items-center">
                                        <input
                                            type="checkbox"
                                            id="{{ $fieldName }}"
                                            name="{{ $fieldName }}"
                                            x-model="formData.{{ $fieldName }}"
                                            @change="validateField('{{ $fieldName }}')"
                                            {{ $fieldConfig['readonly'] ? 'disabled' : '' }}
                                            value="1"
                                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded"
                                        />
                                        <label for="{{ $fieldName }}" class="ml-2 block text-sm text-gray-900">
                                            {{ $fieldConfig['help'] ?? 'Enable this option' }}
                                        </label>
                                    </div>
                                    @break

                                @case('file')
                                    <input
                                        type="file"
                                        id="{{ $fieldName }}"
                                        name="{{ $fieldName }}"
                                        @change="handleFileUpload('{{ $fieldName }}', $event)"
                                        {{ $fieldConfig['readonly'] ? 'disabled' : '' }}
                                        accept="image/*"
                                        class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                                    />
                                    @if($fieldConfig['value'])
                                        <div class="mt-2">
                                            <img 
                                                src="{{ asset('storage/' . $fieldConfig['value']) }}" 
                                                alt="Current profile picture" 
                                                class="h-20 w-20 rounded-full object-cover"
                                            />
                                        </div>
                                    @endif
                                    @break

                                @case('json')
                                    <div x-data="jsonField('{{ $fieldName }}', {{ json_encode($fieldConfig['value'] ?? []) }})">
                                        <div class="space-y-2">
                                            <template x-for="(item, index) in items" :key="index">
                                                <div class="flex items-center space-x-2">
                                                    <input
                                                        type="text"
                                                        x-model="item.key"
                                                        @input="updateFormData()"
                                                        placeholder="Key"
                                                        class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                                    />
                                                    <input
                                                        type="text"
                                                        x-model="item.value"
                                                        @input="updateFormData()"
                                                        placeholder="Value"
                                                        class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                                    />
                                                    <button
                                                        type="button"
                                                        @click="removeItem(index)"
                                                        class="text-red-600 hover:text-red-800"
                                                    >
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </template>
                                            <button
                                                type="button"
                                                @click="addItem()"
                                                class="text-indigo-600 hover:text-indigo-800 text-sm font-medium"
                                            >
                                                + Add Item
                                            </button>
                                        </div>
                                    </div>
                                    @break
                            @endswitch

                            <!-- Field Error -->
                            <div 
                                x-show="fieldErrors['{{ $fieldName }}']" 
                                x-transition
                                class="mt-1 text-sm text-red-600"
                                x-text="fieldErrors['{{ $fieldName }}']"
                            ></div>

                            <!-- Field Help Text -->
                            @if(isset($fieldConfig['help']))
                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $fieldConfig['help'] }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <!-- Form Actions -->
        <div class="flex items-center justify-between pt-6 border-t border-gray-200">
            <div class="flex items-center space-x-4">
                <button
                    type="submit"
                    :disabled="isSubmitting || !isFormValid"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <span x-show="!isSubmitting">{{ __('Save Changes') }}</span>
                    <span x-show="isSubmitting" class="flex items-center">
                        <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        {{ __('Saving...') }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="resetForm()"
                    class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                >
                    {{ __('Reset') }}
                </button>
            </div>

            <div class="text-sm text-gray-500">
                <span x-show="hasUnsavedChanges" class="text-amber-600">
                    {{ __('You have unsaved changes') }}
                </span>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function profileForm(validationRules, initialData) {
    return {
        formData: { ...initialData },
        originalData: { ...initialData },
        fieldErrors: {},
        validationRules: validationRules,
        isSubmitting: false,
        showMessage: false,
        message: '',
        messageType: 'success',
        hasUnsavedChanges: false,

        init() {
            // Watch for changes to detect unsaved changes
            this.$watch('formData', () => {
                this.hasUnsavedChanges = JSON.stringify(this.formData) !== JSON.stringify(this.originalData);
            }, { deep: true });

            // Warn user about unsaved changes
            window.addEventListener('beforeunload', (e) => {
                if (this.hasUnsavedChanges) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        },

        validateField(fieldName) {
            const rules = this.validationRules[fieldName];
            const value = this.formData[fieldName];
            
            if (!rules) {
                delete this.fieldErrors[fieldName];
                return true;
            }

            let error = null;

            // Required validation
            if (rules.required && (!value || value.toString().trim() === '')) {
                error = 'This field is required.';
            }
            // Email validation
            else if (rules.email && value && !this.isValidEmail(value)) {
                error = 'Please enter a valid email address.';
            }
            // Numeric validation
            else if (rules.numeric && value && !this.isNumeric(value)) {
                error = 'This field must be a number.';
            }
            // Max length validation
            else if (rules.maxLength && value && value.toString().length > rules.maxLength) {
                error = `This field must not exceed ${rules.maxLength} characters.`;
            }
            // Min length validation
            else if (rules.minLength && value && value.toString().length < rules.minLength) {
                error = `This field must be at least ${rules.minLength} characters.`;
            }
            // In validation
            else if (rules.in && value && !rules.in.includes(value)) {
                error = 'Please select a valid option.';
            }

            if (error) {
                this.fieldErrors[fieldName] = error;
                return false;
            } else {
                delete this.fieldErrors[fieldName];
                return true;
            }
        },

        validateForm() {
            let isValid = true;
            
            for (const fieldName in this.validationRules) {
                if (!this.validateField(fieldName)) {
                    isValid = false;
                }
            }
            
            return isValid;
        },

        get isFormValid() {
            return Object.keys(this.fieldErrors).length === 0;
        },

        async submitForm() {
            if (!this.validateForm()) {
                this.showMessage = true;
                this.messageType = 'error';
                this.message = 'Please correct the errors below.';
                setTimeout(() => this.showMessage = false, 5000);
                return;
            }

            this.isSubmitting = true;

            try {
                const formData = new FormData();
                
                // Add CSRF token
                formData.append('_token', '{{ $csrfToken }}');
                formData.append('_method', 'PATCH');
                
                // Add form data
                for (const [key, value] of Object.entries(this.formData)) {
                    if (value !== null && value !== undefined) {
                        if (typeof value === 'object' && !Array.isArray(value)) {
                            formData.append(key, JSON.stringify(value));
                        } else if (Array.isArray(value)) {
                            formData.append(key, JSON.stringify(value));
                        } else {
                            formData.append(key, value);
                        }
                    }
                }

                const response = await fetch('{{ $formAction }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                });

                if (response.ok) {
                    this.originalData = { ...this.formData };
                    this.hasUnsavedChanges = false;
                    this.showMessage = true;
                    this.messageType = 'success';
                    this.message = 'Profile updated successfully!';
                    setTimeout(() => this.showMessage = false, 5000);
                } else {
                    const errorData = await response.json();
                    if (errorData.errors) {
                        this.fieldErrors = errorData.errors;
                    }
                    throw new Error(errorData.message || 'Failed to update profile');
                }
            } catch (error) {
                this.showMessage = true;
                this.messageType = 'error';
                this.message = error.message || 'An error occurred while updating your profile.';
                setTimeout(() => this.showMessage = false, 5000);
            } finally {
                this.isSubmitting = false;
            }
        },

        resetForm() {
            this.formData = { ...this.originalData };
            this.fieldErrors = {};
            this.hasUnsavedChanges = false;
        },

        handleFileUpload(fieldName, event) {
            const file = event.target.files[0];
            if (file) {
                this.formData[fieldName] = file;
                this.validateField(fieldName);
            }
        },

        isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        },

        isNumeric(value) {
            return !isNaN(value) && !isNaN(parseFloat(value));
        }
    };
}

function jsonField(fieldName, initialValue) {
    return {
        items: Array.isArray(initialValue) ? 
            initialValue.map(item => ({ key: item.key || '', value: item.value || '' })) :
            Object.entries(initialValue || {}).map(([key, value]) => ({ key, value })),

        addItem() {
            this.items.push({ key: '', value: '' });
            this.updateFormData();
        },

        removeItem(index) {
            this.items.splice(index, 1);
            this.updateFormData();
        },

        updateFormData() {
            const data = {};
            this.items.forEach(item => {
                if (item.key && item.value) {
                    data[item.key] = item.value;
                }
            });
            
            // Update the parent component's form data
            this.$dispatch('update-field', { field: fieldName, value: data });
        }
    };
}
</script>
@endpush