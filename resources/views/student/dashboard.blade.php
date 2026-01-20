<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Student Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Welcome Card -->
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 overflow-hidden shadow-sm sm:rounded-lg text-white">
                <div class="p-6">
                    <h3 class="text-2xl font-bold mb-2">Welcome back, {{ $student->name }}! 👋</h3>
                    <p class="text-blue-100">
                        @if($nextClass)
                            Your next class is <strong>{{ $nextClass['batch']->name }}</strong> 
                            {{ $nextClass['is_today'] ? 'today' : 'on ' . $nextClass['date']->format('M d') }} 
                            at {{ $nextClass['batch']->start_time }}
                        @else
                            No classes scheduled for the next 7 days
                        @endif
                    </p>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Pending Assignments -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Pending Assignments</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $pendingAssignments->count() }}</p>
                            </div>
                            <div class="text-4xl">📝</div>
                        </div>
                        @if($pendingAssignments->count() > 0)
                            <p class="text-xs text-red-600 mt-3">
                                Due in {{ $pendingAssignments->first()->due_date->diffInDays() }} days
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Attendance -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Attendance</p>
                                <p class="text-3xl font-bold {{ $attendanceStats['percentage'] >= 75 ? 'text-green-600' : 'text-red-600' }} mt-2">
                                    {{ $attendanceStats['percentage'] ?? 'N/A' }}%
                                </p>
                            </div>
                            <div class="text-4xl">✓</div>
                        </div>
                        <p class="text-xs text-gray-600 mt-3">
                            {{ $attendanceStats['present'] ?? 0 }} / {{ $attendanceStats['total'] ?? 0 }} sessions
                        </p>
                    </div>
                </div>

                <!-- Upcoming Tests -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Upcoming Tests</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $upcomingTests->count() }}</p>
                            </div>
                            <div class="text-4xl">📊</div>
                        </div>
                        @if($upcomingTests->count() > 0)
                            <p class="text-xs text-blue-600 mt-3">
                                Next: {{ $upcomingTests->first()->start_time->format('M d') }}
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Enrolled Batches -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Enrolled Batches</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $myBatches->count() }}</p>
                            </div>
                            <div class="text-4xl">🎓</div>
                        </div>
                        <p class="text-xs text-gray-600 mt-3">
                            Active courses
                        </p>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Today's Classes -->
                    @if($todaysClasses->count() > 0)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Today's Classes</h3>
                                <div class="space-y-3">
                                    @foreach($todaysClasses as $batch)
                                        <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg border border-blue-200">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $batch->name }}</p>
                                                <p class="text-sm text-gray-600">{{ $batch->subject }} • {{ $batch->start_time }} - {{ $batch->end_time }}</p>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-sm font-medium text-blue-600">{{ $batch->teacher->name ?? 'TBA' }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Pending Assignments -->
                    @if($pendingAssignments->count() > 0)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-center mb-4">
                                    <h3 class="text-lg font-medium text-gray-900">Pending Assignments</h3>
                                    <a href="{{ route('student.assignments') }}" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
                                </div>
                                <div class="space-y-3">
                                    @foreach($pendingAssignments->take(5) as $assignment)
                                        <div class="flex items-center justify-between p-3 bg-yellow-50 rounded-lg border border-yellow-200">
                                            <div class="flex-1">
                                                <p class="font-medium text-gray-900">{{ $assignment->title }}</p>
                                                <p class="text-sm text-gray-600">{{ $assignment->batch->name }}</p>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-sm font-medium {{ $assignment->due_date->diffInDays() <= 2 ? 'text-red-600' : 'text-gray-600' }}">
                                                    Due in {{ $assignment->due_date->diffInDays() }} days
                                                </p>
                                                <a href="{{ route('student.assignment-submit.create', $assignment) }}" class="text-blue-600 hover:text-blue-800 text-xs">Submit</a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Announcements -->
                    @if($announcements->count() > 0)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Latest Announcements</h3>
                                <div class="space-y-3">
                                    @foreach($announcements as $announcement)
                                        <div class="p-3 bg-purple-50 rounded-lg border border-purple-200">
                                            <p class="font-medium text-gray-900">{{ $announcement->title }}</p>
                                            <p class="text-sm text-gray-600 mt-1">{{ Str::limit($announcement->content, 100) }}</p>
                                            <p class="text-xs text-gray-500 mt-2">{{ $announcement->created_at->diffForHumans() }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Quick Links -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Links</h3>
                            <div class="space-y-2">
                                <a href="{{ route('student.assignments') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    📝 My Assignments
                                </a>
                                <a href="{{ route('student.attendance') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    ✓ Attendance
                                </a>
                                <a href="{{ route('student.tests.index') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    📊 Tests & Exams
                                </a>
                                <a href="{{ route('student.support.index') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    💬 Support & Doubts
                                </a>
                                <a href="{{ route('student.study-materials') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    📚 Study Materials
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Summary -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Performance</h3>
                            <div class="space-y-3">
                                <div>
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-gray-600">Attendance</span>
                                        <span class="font-medium">{{ $attendanceStats['percentage'] ?? 'N/A' }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="h-2 rounded-full {{ $attendanceStats['percentage'] >= 75 ? 'bg-green-500' : 'bg-red-500' }}" 
                                             style="width: {{ $attendanceStats['percentage'] ?? 0 }}%"></div>
                                    </div>
                                </div>
                                <div class="text-xs text-gray-500 pt-2 border-t">
                                    <p>Keep your attendance above 75% to be eligible for exams</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Events -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Upcoming Events</h3>
                            <div class="space-y-2">
                                @if($upcomingTests->count() > 0)
                                    @foreach($upcomingTests->take(3) as $test)
                                        <div class="text-sm">
                                            <p class="font-medium text-gray-900">{{ $test->title }}</p>
                                            <p class="text-gray-600">{{ $test->start_time->format('M d, h:i A') }}</p>
                                        </div>
                                    @endforeach
                                @else
                                    <p class="text-sm text-gray-500">No upcoming tests</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
