<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Tests') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Active Tests -->
            @if($activeTests->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-semibold text-green-600 mb-4">🟢 Active Tests</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($activeTests as $test)
                                <div class="border border-green-200 rounded-lg p-4 bg-green-50">
                                    <div class="flex justify-between items-start mb-2">
                                        <h4 class="font-semibold text-gray-900">{{ $test->title }}</h4>
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                            Active
                                        </span>
                                    </div>
                                    
                                    <p class="text-sm text-gray-600 mb-3">{{ Str::limit($test->description, 100) }}</p>
                                    
                                    <div class="text-xs text-gray-500 space-y-1 mb-3">
                                        <div>⏱️ Duration: {{ $test->duration_minutes }} minutes</div>
                                        <div>📊 Total Marks: {{ $test->total_marks }}</div>
                                        <div>🎯 Passing Marks: {{ $test->passing_marks }}</div>
                                        <div>🔄 Max Attempts: {{ $test->max_attempts }}</div>
                                        <div>⏰ Ends: {{ $test->end_time->format('M d, Y h:i A') }}</div>
                                    </div>

                                    @php
                                        $attempt = $test->attempts->first();
                                        $attemptCount = $test->attempts->count();
                                    @endphp

                                    @if($attempt && $attempt->status === 'in_progress')
                                        <a href="{{ route('student.tests.take', [$test, $attempt]) }}" 
                                           class="block w-full bg-orange-500 hover:bg-orange-700 text-white text-center font-bold py-2 px-4 rounded">
                                            Continue Test
                                        </a>
                                    @elseif($test->canStudentAttempt(Auth::user()->student->id ?? 0))
                                        <a href="{{ route('student.tests.show', $test) }}" 
                                           class="block w-full bg-green-500 hover:bg-green-700 text-white text-center font-bold py-2 px-4 rounded">
                                            Start Test
                                        </a>
                                    @else
                                        <div class="text-center text-sm text-gray-500">
                                            Maximum attempts reached ({{ $attemptCount }}/{{ $test->max_attempts }})
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Upcoming Tests -->
            @if($upcomingTests->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-semibold text-blue-600 mb-4">🔵 Upcoming Tests</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($upcomingTests as $test)
                                <div class="border border-blue-200 rounded-lg p-4 bg-blue-50">
                                    <div class="flex justify-between items-start mb-2">
                                        <h4 class="font-semibold text-gray-900">{{ $test->title }}</h4>
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                            Upcoming
                                        </span>
                                    </div>
                                    
                                    <p class="text-sm text-gray-600 mb-3">{{ Str::limit($test->description, 100) }}</p>
                                    
                                    <div class="text-xs text-gray-500 space-y-1 mb-3">
                                        <div>⏱️ Duration: {{ $test->duration_minutes }} minutes</div>
                                        <div>📊 Total Marks: {{ $test->total_marks }}</div>
                                        <div>🎯 Passing Marks: {{ $test->passing_marks }}</div>
                                        <div>🔄 Max Attempts: {{ $test->max_attempts }}</div>
                                        <div>🚀 Starts: {{ $test->start_time->format('M d, Y h:i A') }}</div>
                                        <div>⏰ Ends: {{ $test->end_time->format('M d, Y h:i A') }}</div>
                                    </div>

                                    <a href="{{ route('student.tests.show', $test) }}" 
                                       class="block w-full bg-blue-500 hover:bg-blue-700 text-white text-center font-bold py-2 px-4 rounded">
                                        View Details
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Completed Tests -->
            @if($completedTests->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-semibold text-gray-600 mb-4">⚫ Completed Tests</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Test</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grade</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($completedTests as $test)
                                        @php
                                            $attempt = $test->attempts->first();
                                        @endphp
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900">{{ $test->title }}</div>
                                                    <div class="text-sm text-gray-500">{{ $test->duration_minutes }} min • {{ $test->total_marks }} marks</div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $test->end_time->format('M d, Y') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                @if($attempt)
                                                    {{ $attempt->marks_obtained ?? 'Pending' }}/{{ $test->total_marks }}
                                                    @if($attempt->marks_obtained)
                                                        ({{ $attempt->getPercentage() }}%)
                                                    @endif
                                                @else
                                                    Not Attempted
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if($attempt && $attempt->marks_obtained !== null)
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                        @if($attempt->hasPassedTest()) bg-green-100 text-green-800 @else bg-red-100 text-red-800 @endif">
                                                        {{ $attempt->getGrade() }}
                                                    </span>
                                                @else
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                        Pending
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if($attempt)
                                                    @if($attempt->hasPassedTest())
                                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                            Passed
                                                        </span>
                                                    @elseif($attempt->marks_obtained !== null)
                                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                            Failed
                                                        </span>
                                                    @else
                                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                            Grading
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                                        Missed
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                @if($attempt)
                                                    <a href="{{ route('student.tests.result', [$test, $attempt]) }}" class="text-indigo-600 hover:text-indigo-900">
                                                        View Result
                                                    </a>
                                                @else
                                                    <span class="text-gray-400">No attempt</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- No Tests Message -->
            @if($activeTests->count() === 0 && $upcomingTests->count() === 0 && $completedTests->count() === 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <div class="text-center py-12">
                            <div class="text-gray-500 text-lg mb-4">No tests available</div>
                            <p class="text-gray-400">Your teacher hasn't created any tests yet. Check back later!</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>