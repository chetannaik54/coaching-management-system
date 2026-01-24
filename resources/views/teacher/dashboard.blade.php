<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Teacher Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Welcome Card -->
            <div class="bg-gradient-to-r from-green-500 to-green-600 overflow-hidden shadow-sm sm:rounded-lg text-white">
                <div class="p-6">
                    <h3 class="text-2xl font-bold mb-2">Welcome back, {{ Auth::user()->name }}! 👋</h3>
                    <p class="text-green-100">
                        You have {{ $pendingGrading }} assignments pending for grading
                    </p>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Total Batches -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Total Batches</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $totalBatches }}</p>
                            </div>
                            <div class="text-4xl">🎓</div>
                        </div>
                    </div>
                </div>

                <!-- Total Students -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Total Students</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $totalStudents }}</p>
                            </div>
                            <div class="text-4xl">👥</div>
                        </div>
                    </div>
                </div>

                <!-- Pending Grading -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Pending Grading</p>
                                <p class="text-3xl font-bold {{ $pendingGrading > 0 ? 'text-red-600' : 'text-green-600' }} mt-2">
                                    {{ $pendingGrading }}
                                </p>
                            </div>
                            <div class="text-4xl">📝</div>
                        </div>
                    </div>
                </div>

                <!-- Unanswered Doubts -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Unanswered Doubts</p>
                                <p class="text-3xl font-bold {{ $unansweredDoubts > 0 ? 'text-orange-600' : 'text-green-600' }} mt-2">
                                    {{ $unansweredDoubts }}
                                </p>
                            </div>
                            <div class="text-4xl">❓</div>
                        </div>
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
                                        <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg border border-blue-200">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $batch->name }}</p>
                                                <p class="text-sm text-gray-600">{{ $batch->subject }} • {{ $batch->start_time }} - {{ $batch->end_time }}</p>
                                                <p class="text-xs text-gray-500 mt-1">{{ $batch->students()->count() }} students enrolled</p>
                                            </div>
                                            <div class="text-right">
                                                <a href="{{ route('teacher.attendance.mark', $batch) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                    Mark Attendance
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Pending Assignments for Grading -->
                    @if($pendingGrading > 0)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-center mb-4">
                                    <h3 class="text-lg font-medium text-gray-900">Pending Grading</h3>
                                    <a href="{{ route('teacher.assignments.index') }}" class="text-blue-600 hover:text-blue-800 text-sm">View All</a>
                                </div>
                                <div class="space-y-3">
                                    @foreach($assignmentsWithPending as $assignment)
                                        @php
                                            $pendingCount = $assignment->submissions()->where('status', 'submitted')->count();
                                        @endphp
                                        @if($pendingCount > 0)
                                            <div class="flex items-center justify-between p-4 bg-red-50 rounded-lg border border-red-200">
                                                <div class="flex-1">
                                                    <p class="font-medium text-gray-900">{{ $assignment->title }}</p>
                                                    <p class="text-sm text-gray-600">{{ $assignment->batch->name }}</p>
                                                </div>
                                                <div class="text-right">
                                                    <p class="text-sm font-bold text-red-600">{{ $pendingCount }} pending</p>
                                                    <a href="{{ route('teacher.assignments.submissions', $assignment) }}" class="text-blue-600 hover:text-blue-800 text-xs">Grade Now</a>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Recent Doubts -->
                    @if($recentDoubts->count() > 0)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Doubts</h3>
                                <div class="space-y-3">
                                    @foreach($recentDoubts->take(5) as $doubt)
                                        <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                                            <div class="flex justify-between items-start mb-2">
                                                <div>
                                                    <p class="font-medium text-gray-900">{{ $doubt->subject }}</p>
                                                    <p class="text-sm text-gray-600">{{ $doubt->student->name }} • {{ $doubt->batch->name }}</p>
                                                </div>
                                                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $doubt->status === 'answered' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                                    {{ ucfirst($doubt->status) }}
                                                </span>
                                            </div>
                                            <p class="text-sm text-gray-700 mb-2">{{ Str::limit($doubt->question, 100) }}</p>
                                            @if($doubt->status === 'pending')
                                                <a href="#" class="text-blue-600 hover:text-blue-800 text-xs font-medium">Answer Now</a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Calendar Widget -->
                    @livewire('dashboard-calendar-widget', ['size' => 'compact'])

                    <!-- Quick Actions -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                            <div class="space-y-2">
                                <a href="{{ route('teacher.assignments.index') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition font-medium">
                                    📝 View Assignments
                                </a>
                                <a href="{{ route('teacher.attendance.todays-classes') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition font-medium">
                                    ✓ Mark Attendance
                                </a>
                                <a href="{{ route('teacher.tests.index') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition font-medium">
                                    📊 Create Test
                                </a>
                                <a href="{{ route('teacher.announcements') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition font-medium">
                                    📢 Make Announcement
                                </a>
                                <a href="{{ route('teacher.study-materials') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition font-medium">
                                    📚 Upload Materials
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Class Summary -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Class Summary</h3>
                            <div class="space-y-3">
                                @foreach($batches->take(3) as $batch)
                                    <div class="pb-3 border-b last:border-b-0">
                                        <p class="font-medium text-gray-900">{{ $batch->name }}</p>
                                        <p class="text-sm text-gray-600">{{ $batch->students()->count() }} students</p>
                                        <div class="mt-2 flex gap-2">
                                            <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">
                                                {{ $batch->subject }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Performance Metrics -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Performance Metrics</h3>
                            <div class="space-y-3">
                                <div>
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-gray-600">Grading Progress</span>
                                        <span class="font-medium">{{ $gradedCount }}/{{ $totalSubmissions }}</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="h-2 rounded-full bg-green-500" 
                                             style="width: {{ $totalSubmissions > 0 ? round(($gradedCount / $totalSubmissions) * 100) : 0 }}%"></div>
                                    </div>
                                </div>
                                <div class="text-xs text-gray-500 pt-2 border-t">
                                    <p>Keep your grading up to date to help students track their progress</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
