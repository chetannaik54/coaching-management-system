<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Schedule') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <!-- Schedule Header -->
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Weekly Timetable</h3>
                            <p class="text-sm text-gray-600">
                                @if($scheduleData['user_type'] === 'teacher')
                                    Teaching {{ $scheduleData['total_batches'] }} {{ Str::plural('batch', $scheduleData['total_batches']) }}
                                    with {{ $scheduleData['total_students'] }} {{ Str::plural('student', $scheduleData['total_students']) }}
                                @elseif($scheduleData['user_type'] === 'student')
                                    Enrolled in {{ $scheduleData['total_batches'] }} {{ Str::plural('class', $scheduleData['total_batches']) }}
                                @endif
                            </p>
                        </div>
                        <div class="flex space-x-2">
                            <a href="{{ route('schedule.table') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                                Table View
                            </a>
                            <button onclick="checkCurrentClass()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                                Current Class
                            </button>
                        </div>
                    </div>

                    <!-- Conflicts Alert -->
                    @if(count($scheduleData['conflicts']) > 0)
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-red-800">Schedule Conflicts Detected</h3>
                                    <div class="mt-2 text-sm text-red-700">
                                        <ul class="list-disc pl-5 space-y-1">
                                            @foreach($scheduleData['conflicts'] as $conflict)
                                                <li>
                                                    {{ ucfirst($conflict['day']) }}: 
                                                    "{{ $conflict['class1']['name'] }}" overlaps with "{{ $conflict['class2']['name'] }}"
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Weekly Schedule Grid -->
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="py-3 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Day</th>
                                    <th class="py-3 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Classes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-4 px-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">{{ ucfirst($day) }}</div>
                                            <div class="text-sm text-gray-500">{{ now()->startOfWeek()->addDays(array_search($day, ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']))->format('M d') }}</div>
                                        </td>
                                        <td class="py-4 px-4">
                                            @if(isset($scheduleData['schedule'][$day]) && count($scheduleData['schedule'][$day]) > 0)
                                                <div class="space-y-2">
                                                    @foreach($scheduleData['schedule'][$day] as $class)
                                                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                                            <div class="flex-1">
                                                                <div class="flex items-center">
                                                                    <div class="flex-1">
                                                                        <h4 class="text-sm font-medium text-gray-900">{{ $class['name'] }}</h4>
                                                                        <p class="text-sm text-gray-600">{{ $class['subject'] }}</p>
                                                                        @if($scheduleData['user_type'] === 'student' && isset($class['teacher_name']))
                                                                            <p class="text-xs text-gray-500">Teacher: {{ $class['teacher_name'] }}</p>
                                                                        @endif
                                                                        @if(isset($class['room']) && $class['room'])
                                                                            <p class="text-xs text-gray-500">Room: {{ $class['room'] }}</p>
                                                                        @endif
                                                                    </div>
                                                                    <div class="text-right">
                                                                        <div class="text-sm font-medium text-gray-900">
                                                                            {{ $class['start_time'] ?? 'TBA' }} - {{ $class['end_time'] ?? 'TBA' }}
                                                                        </div>
                                                                        @if($scheduleData['user_type'] === 'teacher')
                                                                            <div class="text-xs text-gray-500">
                                                                                {{ $class['student_count'] }}/{{ $class['max_students'] }} students
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-gray-500 text-sm">No classes scheduled</p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Class Modal -->
    <div id="currentClassModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg font-medium text-gray-900" id="modalTitle">Current Class</h3>
                <div class="mt-2 px-7 py-3">
                    <div id="modalContent" class="text-sm text-gray-500">
                        Loading...
                    </div>
                </div>
                <div class="items-center px-4 py-3">
                    <button onclick="closeModal()" class="px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-600">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function checkCurrentClass() {
            document.getElementById('currentClassModal').classList.remove('hidden');
            
            fetch('{{ route("schedule.current-class") }}')
                .then(response => response.json())
                .then(data => {
                    const modalContent = document.getElementById('modalContent');
                    const modalTitle = document.getElementById('modalTitle');
                    
                    if (data.current_class) {
                        const classInfo = data.current_class;
                        modalTitle.textContent = classInfo.is_current ? 'Current Class' : 'Next Class';
                        
                        modalContent.innerHTML = `
                            <div class="text-left">
                                <h4 class="font-medium text-gray-900">${classInfo.batch.name}</h4>
                                <p class="text-gray-600">${classInfo.batch.subject || classInfo.batch.name}</p>
                                <p class="text-sm text-gray-500 mt-2">
                                    ${classInfo.is_current ? 'Ends' : 'Starts'}: ${classInfo.time_until}
                                </p>
                                ${classInfo.batch.room ? `<p class="text-sm text-gray-500">Room: ${classInfo.batch.room}</p>` : ''}
                            </div>
                        `;
                    } else {
                        modalTitle.textContent = 'No Classes';
                        modalContent.innerHTML = '<p class="text-gray-500">No current or upcoming classes found.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('modalContent').innerHTML = '<p class="text-red-500">Error loading class information.</p>';
                });
        }
        
        function closeModal() {
            document.getElementById('currentClassModal').classList.add('hidden');
        }
    </script>
</x-app-layout>