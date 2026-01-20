<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $test->title }}
            </h2>
            <div id="timer" class="text-lg font-bold text-red-600">
                <!-- Timer will be updated by JavaScript -->
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    
                    <!-- Test Info Bar -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                            <div>
                                <span class="font-semibold">Duration:</span> {{ $test->duration_minutes }} minutes
                            </div>
                            <div>
                                <span class="font-semibold">Total Marks:</span> {{ $test->total_marks }}
                            </div>
                            <div>
                                <span class="font-semibold">Questions:</span> {{ $questions->count() }}
                            </div>
                            <div>
                                <span class="font-semibold">Attempt:</span> {{ $attempt->attempt_number }}/{{ $test->max_attempts }}
                            </div>
                        </div>
                    </div>

                    <form id="testForm" method="POST" action="{{ route('student.tests.submit', [$test, $attempt]) }}">
                        @csrf

                        <!-- Questions -->
                        <div class="space-y-8">
                            @foreach($questions as $index => $question)
                                <div class="border border-gray-200 rounded-lg p-6" id="question-{{ $question->id }}">
                                    <div class="flex justify-between items-start mb-4">
                                        <h3 class="text-lg font-semibold text-gray-900">
                                            Question {{ $index + 1 }}
                                            @if($question->is_required)
                                                <span class="text-red-500">*</span>
                                            @endif
                                        </h3>
                                        <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded">
                                            {{ $question->marks }} {{ $question->marks == 1 ? 'mark' : 'marks' }}
                                        </span>
                                    </div>

                                    <div class="mb-6">
                                        <p class="text-gray-700 leading-relaxed">{{ $question->question }}</p>
                                    </div>

                                    @php
                                        $savedAnswer = $attempt->answers[$question->id] ?? null;
                                    @endphp

                                    <!-- Question Type Specific Inputs -->
                                    @if($question->type === 'mcq')
                                        <div class="space-y-3">
                                            @foreach($question->getFormattedOptions() as $optionIndex => $option)
                                                <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                                                    <input type="radio" 
                                                           name="answers[{{ $question->id }}]" 
                                                           value="{{ $optionIndex }}"
                                                           {{ $savedAnswer == $optionIndex ? 'checked' : '' }}
                                                           class="text-blue-600 focus:ring-blue-500"
                                                           onchange="saveAnswer({{ $question->id }}, this.value)">
                                                    <span class="font-semibold text-gray-700">{{ $option['key'] }}.</span>
                                                    <span class="text-gray-700">{{ $option['value'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>

                                    @elseif($question->type === 'true_false')
                                        <div class="space-y-3">
                                            <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                                                <input type="radio" 
                                                       name="answers[{{ $question->id }}]" 
                                                       value="true"
                                                       {{ $savedAnswer === 'true' ? 'checked' : '' }}
                                                       class="text-blue-600 focus:ring-blue-500"
                                                       onchange="saveAnswer({{ $question->id }}, this.value)">
                                                <span class="text-gray-700">True</span>
                                            </label>
                                            <label class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                                                <input type="radio" 
                                                       name="answers[{{ $question->id }}]" 
                                                       value="false"
                                                       {{ $savedAnswer === 'false' ? 'checked' : '' }}
                                                       class="text-blue-600 focus:ring-blue-500"
                                                       onchange="saveAnswer({{ $question->id }}, this.value)">
                                                <span class="text-gray-700">False</span>
                                            </label>
                                        </div>

                                    @elseif($question->type === 'fill_blank')
                                        <input type="text" 
                                               name="answers[{{ $question->id }}]" 
                                               value="{{ $savedAnswer }}"
                                               placeholder="Enter your answer"
                                               class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                               onchange="saveAnswer({{ $question->id }}, this.value)">

                                    @elseif($question->type === 'short_answer')
                                        <textarea name="answers[{{ $question->id }}]" 
                                                  rows="4" 
                                                  placeholder="Enter your answer"
                                                  class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                                  onchange="saveAnswer({{ $question->id }}, this.value)">{{ $savedAnswer }}</textarea>

                                    @elseif($question->type === 'essay')
                                        <textarea name="answers[{{ $question->id }}]" 
                                                  rows="8" 
                                                  placeholder="Write your essay here"
                                                  class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                                                  onchange="saveAnswer({{ $question->id }}, this.value)">{{ $savedAnswer }}</textarea>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-8 flex justify-center">
                            <button type="submit" 
                                    class="bg-green-500 hover:bg-green-700 text-white font-bold py-3 px-8 rounded-lg text-lg"
                                    onclick="return confirm('Are you sure you want to submit your test? You cannot change your answers after submission.')">
                                Submit Test
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let remainingTime = {{ $attempt->getRemainingTime() }}; // in minutes
        let timerInterval;

        function updateTimer() {
            const hours = Math.floor(remainingTime / 60);
            const minutes = remainingTime % 60;
            
            document.getElementById('timer').textContent = 
                `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;
            
            if (remainingTime <= 0) {
                clearInterval(timerInterval);
                alert('Time is up! Your test will be automatically submitted.');
                document.getElementById('testForm').submit();
                return;
            }
            
            if (remainingTime <= 5) {
                document.getElementById('timer').className = 'text-lg font-bold text-red-600 animate-pulse';
            } else if (remainingTime <= 15) {
                document.getElementById('timer').className = 'text-lg font-bold text-orange-600';
            }
            
            remainingTime--;
        }

        function saveAnswer(questionId, answer) {
            fetch(`{{ route('student.tests.save-answer', [$test, $attempt]) }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    question_id: questionId,
                    answer: answer
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    remainingTime = data.remaining_time;
                } else {
                    console.error('Failed to save answer:', data.error);
                }
            })
            .catch(error => {
                console.error('Error saving answer:', error);
            });
        }

        // Start timer
        updateTimer();
        timerInterval = setInterval(updateTimer, 60000); // Update every minute

        // Prevent accidental page refresh
        window.addEventListener('beforeunload', function (e) {
            e.preventDefault();
            e.returnValue = '';
        });

        // Remove beforeunload when submitting
        document.getElementById('testForm').addEventListener('submit', function() {
            window.removeEventListener('beforeunload', function() {});
        });
    </script>
</x-app-layout>