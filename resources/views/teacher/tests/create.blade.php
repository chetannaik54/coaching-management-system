<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create New Test') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('teacher.tests.store') }}" id="testForm">
                        @csrf

                        <!-- Basic Information -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700">Test Title</label>
                                <input type="text" name="title" id="title" value="{{ old('title') }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('title')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="batch_id" class="block text-sm font-medium text-gray-700">Batch</label>
                                <select name="batch_id" id="batch_id" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select Batch</option>
                                    @foreach($batches as $batch)
                                        <option value="{{ $batch->id }}" {{ old('batch_id') == $batch->id ? 'selected' : '' }}>
                                            {{ $batch->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('batch_id')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-6">
                            <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                            <textarea name="description" id="description" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Schedule -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label for="start_time" class="block text-sm font-medium text-gray-700">Start Time</label>
                                <input type="datetime-local" name="start_time" id="start_time" value="{{ old('start_time') }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('start_time')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="end_time" class="block text-sm font-medium text-gray-700">End Time</label>
                                <input type="datetime-local" name="end_time" id="end_time" value="{{ old('end_time') }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('end_time')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Test Settings -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                            <div>
                                <label for="duration_minutes" class="block text-sm font-medium text-gray-700">Duration (minutes)</label>
                                <input type="number" name="duration_minutes" id="duration_minutes" value="{{ old('duration_minutes', 60) }}" min="1" max="480" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('duration_minutes')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="passing_marks" class="block text-sm font-medium text-gray-700">Passing Marks</label>
                                <input type="number" name="passing_marks" id="passing_marks" value="{{ old('passing_marks') }}" min="0" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('passing_marks')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="max_attempts" class="block text-sm font-medium text-gray-700">Max Attempts</label>
                                <select name="max_attempts" id="max_attempts" required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @for($i = 1; $i <= 5; $i++)
                                        <option value="{{ $i }}" {{ old('max_attempts', 1) == $i ? 'selected' : '' }}>{{ $i }}</option>
                                    @endfor
                                </select>
                                @error('max_attempts')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-6">
                            <label for="instructions" class="block text-sm font-medium text-gray-700">Instructions</label>
                            <textarea name="instructions" id="instructions" rows="4"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('instructions') }}</textarea>
                            @error('instructions')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Test Options -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div class="flex items-center">
                                <input type="checkbox" name="show_results_immediately" id="show_results_immediately" value="1" 
                                    {{ old('show_results_immediately') ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <label for="show_results_immediately" class="ml-2 block text-sm text-gray-900">
                                    Show results immediately after submission
                                </label>
                            </div>

                            <div class="flex items-center">
                                <input type="checkbox" name="randomize_questions" id="randomize_questions" value="1" 
                                    {{ old('randomize_questions') ? 'checked' : '' }}
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <label for="randomize_questions" class="ml-2 block text-sm text-gray-900">
                                    Randomize question order
                                </label>
                            </div>
                        </div>

                        <!-- Questions Section -->
                        <div class="mb-6">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-lg font-medium text-gray-900">Questions</h3>
                                <button type="button" id="addQuestion" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                    Add Question
                                </button>
                            </div>

                            <div id="questionsContainer">
                                <!-- Questions will be added here dynamically -->
                            </div>
                        </div>

                        <div class="flex justify-end space-x-4">
                            <a href="{{ route('teacher.tests.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                Cancel
                            </a>
                            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Create Test
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let questionCount = 0;

        document.getElementById('addQuestion').addEventListener('click', function() {
            addQuestion();
        });

        function addQuestion() {
            questionCount++;
            const container = document.getElementById('questionsContainer');
            const questionDiv = document.createElement('div');
            questionDiv.className = 'border border-gray-200 rounded-lg p-4 mb-4';
            questionDiv.id = `question-${questionCount}`;
            
            questionDiv.innerHTML = `
                <div class="flex justify-between items-center mb-4">
                    <h4 class="text-md font-medium text-gray-900">Question ${questionCount}</h4>
                    <button type="button" onclick="removeQuestion(${questionCount})" class="text-red-600 hover:text-red-900">
                        Remove
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Question Type</label>
                        <select name="questions[${questionCount-1}][type]" onchange="updateQuestionType(${questionCount}, this.value)" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="mcq">Multiple Choice</option>
                            <option value="short_answer">Short Answer</option>
                            <option value="essay">Essay</option>
                            <option value="true_false">True/False</option>
                            <option value="fill_blank">Fill in the Blank</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Marks</label>
                        <input type="number" name="questions[${questionCount-1}][marks]" min="1" value="1" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Question</label>
                    <textarea name="questions[${questionCount-1}][question]" rows="3" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>

                <div id="options-${questionCount}" class="mb-4">
                    <!-- Options will be added here based on question type -->
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Explanation (Optional)</label>
                    <textarea name="questions[${questionCount-1}][explanation]" rows="2"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>
            `;
            
            container.appendChild(questionDiv);
            updateQuestionType(questionCount, 'mcq');
        }

        function removeQuestion(questionId) {
            document.getElementById(`question-${questionId}`).remove();
        }

        function updateQuestionType(questionId, type) {
            const optionsDiv = document.getElementById(`options-${questionId}`);
            const questionIndex = questionId - 1;
            
            if (type === 'mcq') {
                optionsDiv.innerHTML = `
                    <label class="block text-sm font-medium text-gray-700 mb-2">Options</label>
                    <div class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="questions[${questionIndex}][correct_answers][]" value="0" required>
                            <input type="text" name="questions[${questionIndex}][options][]" placeholder="Option A" required
                                class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="questions[${questionIndex}][correct_answers][]" value="1" required>
                            <input type="text" name="questions[${questionIndex}][options][]" placeholder="Option B" required
                                class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="questions[${questionIndex}][correct_answers][]" value="2">
                            <input type="text" name="questions[${questionIndex}][options][]" placeholder="Option C"
                                class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="questions[${questionIndex}][correct_answers][]" value="3">
                            <input type="text" name="questions[${questionIndex}][options][]" placeholder="Option D"
                                class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                `;
            } else if (type === 'true_false') {
                optionsDiv.innerHTML = `
                    <label class="block text-sm font-medium text-gray-700 mb-2">Correct Answer</label>
                    <div class="space-y-2">
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="questions[${questionIndex}][correct_answers][]" value="true" required>
                            <label>True</label>
                        </div>
                        <div class="flex items-center space-x-2">
                            <input type="radio" name="questions[${questionIndex}][correct_answers][]" value="false" required>
                            <label>False</label>
                        </div>
                    </div>
                `;
            } else if (type === 'fill_blank') {
                optionsDiv.innerHTML = `
                    <label class="block text-sm font-medium text-gray-700">Correct Answer(s)</label>
                    <input type="text" name="questions[${questionIndex}][correct_answers][]" placeholder="Enter correct answer" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="text-xs text-gray-500 mt-1">For multiple acceptable answers, separate with commas</p>
                `;
            } else {
                optionsDiv.innerHTML = `
                    <p class="text-sm text-gray-500">This question type will be graded manually.</p>
                    <input type="hidden" name="questions[${questionIndex}][correct_answers][]" value="">
                `;
            }
        }

        // Add first question by default
        addQuestion();
    </script>
</x-app-layout>