<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Add Question to Bank') }}
            </h2>
            <a href="{{ route('teacher.question-bank.index') }}" 
               class="text-blue-600 hover:text-blue-800">
                ← Back to Question Bank
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('teacher.question-bank.store') }}" id="questionForm">
                        @csrf

                        <!-- Basic Information -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label for="subject" class="block text-sm font-medium text-gray-700">Subject</label>
                                <input type="text" name="subject" id="subject" value="{{ old('subject') }}" 
                                       list="subjects" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                <datalist id="subjects">
                                    @foreach($subjects as $subject)
                                        <option value="{{ $subject }}">
                                    @endforeach
                                </datalist>
                                @error('subject')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="topic" class="block text-sm font-medium text-gray-700">Topic</label>
                                <input type="text" name="topic" id="topic" value="{{ old('topic') }}" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                @error('topic')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Question Type and Settings -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                            <div>
                                <label for="type" class="block text-sm font-medium text-gray-700">Question Type</label>
                                <select name="type" id="type" required onchange="toggleQuestionType()"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                    <option value="">Select Type</option>
                                    <option value="multiple_choice" {{ old('type') === 'multiple_choice' ? 'selected' : '' }}>Multiple Choice</option>
                                    <option value="short_answer" {{ old('type') === 'short_answer' ? 'selected' : '' }}>Short Answer</option>
                                    <option value="essay" {{ old('type') === 'essay' ? 'selected' : '' }}>Essay</option>
                                    <option value="true_false" {{ old('type') === 'true_false' ? 'selected' : '' }}>True/False</option>
                                </select>
                                @error('type')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="difficulty_level" class="block text-sm font-medium text-gray-700">Difficulty Level</label>
                                <select name="difficulty_level" id="difficulty_level" required
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                    <option value="">Select Difficulty</option>
                                    <option value="easy" {{ old('difficulty_level') === 'easy' ? 'selected' : '' }}>Easy</option>
                                    <option value="medium" {{ old('difficulty_level') === 'medium' ? 'selected' : '' }}>Medium</option>
                                    <option value="hard" {{ old('difficulty_level') === 'hard' ? 'selected' : '' }}>Hard</option>
                                </select>
                                @error('difficulty_level')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="marks" class="block text-sm font-medium text-gray-700">Marks</label>
                                <input type="number" name="marks" id="marks" value="{{ old('marks', 1) }}" 
                                       min="1" max="100" required
                                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                @error('marks')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Question Text -->
                        <div class="mb-6">
                            <label for="question" class="block text-sm font-medium text-gray-700">Question</label>
                            <textarea name="question" id="question" rows="4" required
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">{{ old('question') }}</textarea>
                            @error('question')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <!-- Multiple Choice Options -->
                        <div id="multipleChoiceOptions" class="mb-6 hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-3">Answer Options</label>
                            <div id="optionsContainer">
                                <div class="option-row flex items-center mb-2">
                                    <input type="radio" name="correct_answer" value="0" class="mr-2">
                                    <input type="text" name="options[]" placeholder="Option 1" 
                                           class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                    <button type="button" onclick="removeOption(this)" class="ml-2 text-red-600 hover:text-red-800 hidden">Remove</button>
                                </div>
                                <div class="option-row flex items-center mb-2">
                                    <input type="radio" name="correct_answer" value="1" class="mr-2">
                                    <input type="text" name="options[]" placeholder="Option 2" 
                                           class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                    <button type="button" onclick="removeOption(this)" class="ml-2 text-red-600 hover:text-red-800 hidden">Remove</button>
                                </div>
                            </div>
                            <button type="button" onclick="addOption()" class="mt-2 text-blue-600 hover:text-blue-800 text-sm">
                                + Add Option
                            </button>
                            @error('options')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            @error('correct_answer')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- True/False Options -->
                        <div id="trueFalseOptions" class="mb-6 hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-3">Correct Answer</label>
                            <div class="flex space-x-4">
                                <label class="flex items-center">
                                    <input type="radio" name="correct_answer" value="true" class="mr-2">
                                    <span>True</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="correct_answer" value="false" class="mr-2">
                                    <span>False</span>
                                </label>
                            </div>
                        </div>

                        <!-- Short Answer -->
                        <div id="shortAnswerOptions" class="mb-6 hidden">
                            <label for="short_answer" class="block text-sm font-medium text-gray-700">Correct Answer</label>
                            <input type="text" name="correct_answer" id="short_answer" 
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                            <p class="text-xs text-gray-500 mt-1">Enter the exact answer expected from students</p>
                        </div>

                        <!-- Essay Note -->
                        <div id="essayNote" class="mb-6 hidden">
                            <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm text-yellow-700">
                                            Essay questions require manual grading. No correct answer is needed for this question type.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Explanation -->
                        <div class="mb-6">
                            <label for="explanation" class="block text-sm font-medium text-gray-700">Explanation (Optional)</label>
                            <textarea name="explanation" id="explanation" rows="3"
                                      placeholder="Provide an explanation for the correct answer..."
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">{{ old('explanation') }}</textarea>
                            @error('explanation')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Submit Buttons -->
                        <div class="flex justify-end space-x-3">
                            <a href="{{ route('teacher.question-bank.index') }}" 
                               class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded">
                                Cancel
                            </a>
                            <button type="submit" 
                                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded">
                                Add Question
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let optionCount = 2;

        function toggleQuestionType() {
            const type = document.getElementById('type').value;
            
            // Hide all option containers
            document.getElementById('multipleChoiceOptions').classList.add('hidden');
            document.getElementById('trueFalseOptions').classList.add('hidden');
            document.getElementById('shortAnswerOptions').classList.add('hidden');
            document.getElementById('essayNote').classList.add('hidden');
            
            // Show relevant container
            switch(type) {
                case 'multiple_choice':
                    document.getElementById('multipleChoiceOptions').classList.remove('hidden');
                    break;
                case 'true_false':
                    document.getElementById('trueFalseOptions').classList.remove('hidden');
                    break;
                case 'short_answer':
                    document.getElementById('shortAnswerOptions').classList.remove('hidden');
                    break;
                case 'essay':
                    document.getElementById('essayNote').classList.remove('hidden');
                    break;
            }
        }

        function addOption() {
            if (optionCount >= 6) {
                alert('Maximum 6 options allowed');
                return;
            }

            const container = document.getElementById('optionsContainer');
            const optionRow = document.createElement('div');
            optionRow.className = 'option-row flex items-center mb-2';
            optionRow.innerHTML = `
                <input type="radio" name="correct_answer" value="${optionCount}" class="mr-2">
                <input type="text" name="options[]" placeholder="Option ${optionCount + 1}" 
                       class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                <button type="button" onclick="removeOption(this)" class="ml-2 text-red-600 hover:text-red-800">Remove</button>
            `;
            container.appendChild(optionRow);
            optionCount++;
            
            // Show remove buttons if more than 2 options
            updateRemoveButtons();
        }

        function removeOption(button) {
            if (optionCount <= 2) {
                alert('Minimum 2 options required');
                return;
            }

            button.parentElement.remove();
            optionCount--;
            
            // Update radio button values
            const options = document.querySelectorAll('#optionsContainer .option-row');
            options.forEach((option, index) => {
                const radio = option.querySelector('input[type="radio"]');
                const textInput = option.querySelector('input[type="text"]');
                radio.value = index;
                textInput.placeholder = `Option ${index + 1}`;
            });
            
            updateRemoveButtons();
        }

        function updateRemoveButtons() {
            const removeButtons = document.querySelectorAll('#optionsContainer button');
            removeButtons.forEach(button => {
                if (optionCount > 2) {
                    button.classList.remove('hidden');
                } else {
                    button.classList.add('hidden');
                }
            });
        }

        // Initialize form based on old input
        document.addEventListener('DOMContentLoaded', function() {
            @if(old('type'))
                document.getElementById('type').value = '{{ old('type') }}';
                toggleQuestionType();
            @endif
        });
    </script>
</x-app-layout>