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
                        @if($nextClassInfo['has_class'])
                            Your next class is <strong>{{ $nextClassInfo['class']['batch']->name }}</strong> 
                            {{ $nextClassInfo['class']['is_today'] ? 'today' : 'on ' . $nextClassInfo['class']['date']->format('M d') }} 
                            at {{ $nextClassInfo['class']['batch']->start_time }}
                        @else
                            No classes scheduled for the next 7 days
                        @endif
                    </p>
                </div>
            </div>

            <!-- Quick Updates Banner -->
            <div class="bg-white border-l-4 border-green-400 shadow-sm sm:rounded-lg">
                <div class="p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="text-2xl">📢</div>
                        </div>
                        <div class="ml-3 flex-1">
                            <p class="text-sm font-medium text-gray-900">
                                @if($announcements->count() > 0 && !$announcements->first()->is_placeholder)
                                    Latest: {{ $announcements->first()->title }}
                                @else
                                    Welcome to your learning dashboard! Start exploring your courses and track your progress.
                                @endif
                            </p>
                            <div class="mt-1 flex items-center space-x-4">
                                <a href="{{ route('student.study-materials') }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                                    Explore Courses →
                                </a>
                                @if($attendanceStats['status'] === 'not_started')
                                    <a href="{{ route('student.attendance') }}" class="text-xs text-green-600 hover:text-green-800 font-medium">
                                        View Schedule →
                                    </a>
                                @endif
                                @if($pendingAssignments->count() > 0)
                                    <a href="{{ route('student.assignments') }}" class="text-xs text-orange-600 hover:text-orange-800 font-medium">
                                        {{ $pendingAssignments->count() }} Pending →
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Pending Assignments with CTA -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border-l-4 {{ $pendingAssignments->count() > 0 ? 'border-yellow-400' : 'border-green-400' }} cursor-pointer hover:shadow-md transition-shadow" onclick="window.location.href='{{ route('student.assignments') }}'">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Pending Assignments</p>
                                <p class="text-3xl font-bold {{ $pendingAssignments->count() > 0 ? 'text-yellow-600' : 'text-green-600' }} mt-2">
                                    {{ $pendingAssignments->count() }}
                                </p>
                            </div>
                            <div class="text-4xl">
                                @if($pendingAssignments->count() > 0)
                                    ⚠️
                                @else
                                    ✅
                                @endif
                            </div>
                        </div>
                        <div class="mt-3">
                            @if($pendingAssignments->count() > 0)
                                <p class="text-xs text-red-600 mb-2">
                                    Due in {{ $pendingAssignments->first()->due_date->diffInDays() }} days
                                </p>
                                <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full">
                                    View Assignments →
                                </span>
                            @else
                                <p class="text-xs text-green-600 mb-2">All caught up!</p>
                                <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">
                                    Browse All →
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Enhanced Attendance with Better Logic -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border-l-4 {{ $attendanceStats['status'] === 'good' ? 'border-green-400' : ($attendanceStats['status'] === 'warning' ? 'border-yellow-400' : ($attendanceStats['status'] === 'not_started' ? 'border-blue-400' : 'border-red-400')) }} cursor-pointer hover:shadow-md transition-shadow" onclick="window.location.href='{{ route('student.attendance') }}'">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Attendance</p>
                                <p class="text-3xl font-bold {{ $attendanceStats['status'] === 'good' ? 'text-green-600' : ($attendanceStats['status'] === 'warning' ? 'text-yellow-600' : ($attendanceStats['status'] === 'not_started' ? 'text-blue-600' : 'text-red-600')) }} mt-2">
                                    {{ $attendanceStats['display_text'] }}
                                </p>
                            </div>
                            <div class="text-4xl">
                                @if($attendanceStats['status'] === 'good')
                                    ✅
                                @elseif($attendanceStats['status'] === 'not_started')
                                    🎯
                                @else
                                    ❌
                                @endif
                            </div>
                        </div>
                        <div class="mt-3">
                            @if($attendanceStats['status'] === 'good')
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    ✅ Eligible for Exams
                                </span>
                            @elseif($attendanceStats['status'] === 'not_started')
                                <p class="text-xs text-blue-600 mb-2">{{ $attendanceStats['message'] }}</p>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    {{ $attendanceStats['cta'] }} →
                                </span>
                            @else
                                <p class="text-xs text-red-600 mb-2">{{ $attendanceStats['message'] }}</p>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    ❌ Not Eligible
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Upcoming Deadlines (Combined) with Split Display -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border-l-4 {{ $upcomingDeadlines->count() > 0 ? 'border-blue-400' : 'border-gray-400' }} cursor-pointer hover:shadow-md transition-shadow" onclick="window.location.href='{{ route('student.assignments') }}'">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Upcoming Deadlines</p>
                                <div class="flex items-center space-x-3 mt-2">
                                    <div class="text-center">
                                        <p class="text-2xl font-bold {{ $pendingAssignments->count() > 0 ? 'text-yellow-600' : 'text-gray-600' }}">
                                            {{ $pendingAssignments->count() }}
                                        </p>
                                        <p class="text-xs text-gray-500">Assignments</p>
                                    </div>
                                    <div class="text-gray-400">+</div>
                                    <div class="text-center">
                                        <p class="text-2xl font-bold {{ $upcomingTests->count() > 0 ? 'text-blue-600' : 'text-gray-600' }}">
                                            {{ $upcomingTests->count() }}
                                        </p>
                                        <p class="text-xs text-gray-500">Tests</p>
                                    </div>
                                </div>
                            </div>
                            <div class="text-4xl">📅</div>
                        </div>
                        <div class="mt-3">
                            @if($upcomingDeadlines->count() > 0)
                                @php
                                    $nextDeadline = $upcomingDeadlines->first();
                                @endphp
                                <p class="text-xs text-blue-600 mb-2">
                                    Next: {{ $nextDeadline['title'] }} ({{ $nextDeadline['due_date']->diffForHumans() }})
                                </p>
                                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">
                                    View Deadlines →
                                </span>
                            @else
                                <p class="text-xs text-gray-600 mb-2">No upcoming deadlines</p>
                                <span class="text-xs bg-gray-100 text-gray-800 px-2 py-1 rounded-full">
                                    Browse Study Materials →
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Learning Streak with Better Logic -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border-l-4 border-orange-400 cursor-pointer hover:shadow-md transition-shadow" onclick="window.location.href='{{ route('student.study-materials') }}'">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 font-medium">Learning Streak</p>
                                <p class="text-3xl font-bold text-orange-600 mt-2">
                                    @if($learningStreak['status'] === 'start')
                                        0
                                    @else
                                        {{ $learningStreak['days'] }}
                                    @endif
                                </p>
                            </div>
                            <div class="text-4xl">
                                @if($learningStreak['status'] === 'start')
                                    🎯
                                @else
                                    🔥
                                @endif
                            </div>
                        </div>
                        <div class="mt-3">
                            <p class="text-xs text-orange-600 mb-2">{{ $learningStreak['message'] }}</p>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                {{ $learningStreak['cta'] }} →
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column (2/3 width) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Next Class Card (Big) / Recommended Course -->
                    @if($nextClassInfo['has_class'])
                        <div class="bg-gradient-to-r from-green-500 to-green-600 overflow-hidden shadow-sm sm:rounded-lg text-white">
                            <div class="p-8">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold mb-2">Next Class</h3>
                                        <p class="text-xl font-semibold">{{ $nextClassInfo['class']['batch']->name }}</p>
                                        <p class="text-green-100 mt-1">{{ $nextClassInfo['class']['batch']->subject }}</p>
                                        <p class="text-green-100">
                                            {{ $nextClassInfo['class']['is_today'] ? 'Today' : $nextClassInfo['class']['date']->format('M d') }} 
                                            at {{ $nextClassInfo['class']['batch']->start_time }}
                                        </p>
                                        @if($nextClassInfo['class']['time_until'] < 60)
                                            <p class="text-sm bg-white bg-opacity-20 inline-block px-3 py-1 rounded-full mt-2">
                                                Starting in {{ $nextClassInfo['class']['time_until'] }} minutes
                                            </p>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <div class="text-6xl mb-4">🎓</div>
                                        <button class="bg-white text-green-600 px-6 py-3 rounded-lg font-semibold hover:bg-green-50 transition">
                                            Join Class
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Recommended Course / Explore Classes -->
                        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 overflow-hidden shadow-sm sm:rounded-lg text-white">
                            <div class="p-8">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-2xl font-bold mb-2">Recommended for You</h3>
                                        <p class="text-xl font-semibold">Start Your Learning Journey</p>
                                        <p class="text-indigo-100 mt-1">Explore available courses and build your skills</p>
                                        <div class="mt-4 flex items-center space-x-4">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-indigo-200">📚</span>
                                                <span class="text-sm">Study Materials</span>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <span class="text-indigo-200">🎯</span>
                                                <span class="text-sm">Practice Tests</span>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <span class="text-indigo-200">💬</span>
                                                <span class="text-sm">Ask Doubts</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-6xl mb-4">🚀</div>
                                        <a href="{{ route('student.study-materials') }}" class="bg-white text-indigo-600 px-6 py-3 rounded-lg font-semibold hover:bg-indigo-50 transition inline-block">
                                            {{ $nextClassInfo['cta'] }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Today's Classes -->
                    @if($todaysClasses->count() > 0)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Today's Schedule</h3>
                                <div class="space-y-3">
                                    @foreach($todaysClasses as $batch)
                                        <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg border border-blue-200">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $batch->name }}</p>
                                                <p class="text-sm text-gray-600">{{ $batch->subject }} • {{ $batch->start_time }} - {{ $batch->end_time }}</p>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-sm font-medium text-blue-600">{{ $batch->teacher->name ?? 'TBA' }}</p>
                                                <button class="text-xs bg-blue-100 text-blue-800 px-3 py-1 rounded-full hover:bg-blue-200 transition mt-1">
                                                    Join Class
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Recent Activity / Announcements -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Activity</h3>
                            @if($announcements->count() > 0)
                                <div class="space-y-3">
                                    @foreach($announcements as $announcement)
                                        <div class="p-3 bg-purple-50 rounded-lg border border-purple-200">
                                            <p class="font-medium text-gray-900">{{ $announcement->title }}</p>
                                            <p class="text-sm text-gray-600 mt-1">{{ Str::limit($announcement->content, 100) }}</p>
                                            <div class="flex justify-between items-center mt-2">
                                                <p class="text-xs text-gray-500">{{ $announcement->created_at->diffForHumans() }}</p>
                                                @if(isset($announcement->is_placeholder) && $announcement->is_placeholder)
                                                    <a href="{{ route('student.study-materials') }}" class="text-xs bg-purple-100 text-purple-800 px-2 py-1 rounded-full hover:bg-purple-200 transition">
                                                        {{ $announcement->cta }} →
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-8">
                                    <div class="text-gray-400 mb-3">
                                        <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 19h6v-2H4v2zM4 15h8v-2H4v2zM4 11h8V9H4v2z"></path>
                                        </svg>
                                    </div>
                                    <p class="text-gray-500 mb-3">No recent activity</p>
                                    <a href="{{ route('student.study-materials') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700 transition">
                                        Start Learning →
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Right Column (1/3 width) -->
                <div class="space-y-6">
                    <!-- Quick Links -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                            <div class="space-y-2">
                                <a href="{{ route('student.assignments') }}" class="flex items-center justify-between p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    <span>📝 My Assignments</span>
                                    @if($pendingAssignments->count() > 0)
                                        <span class="bg-red-100 text-red-800 text-xs px-2 py-1 rounded-full">{{ $pendingAssignments->count() }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('student.tests.index') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    📊 Tests & Exams
                                </a>
                                <a href="{{ route('student.support.index') }}" class="flex items-center justify-between p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    <span>💬 Support & Doubts</span>
                                    @if($openDoubts['count'] > 0)
                                        <span class="bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded-full">{{ $openDoubts['count'] }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('student.study-materials') }}" class="block p-3 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                    📚 Study Materials
                                </a>
                                <div class="pt-2 border-t border-gray-200">
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <p class="text-sm font-medium text-gray-700">Today's Goal</p>
                                        <p class="text-xs text-gray-600">{{ $todaysGoal['message'] }}</p>
                                        <a href="{{ route('student.study-materials') }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                                            {{ $todaysGoal['cta'] }} →
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Trend -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Performance Trend</h3>
                            <div class="text-center">
                                @if($performanceTrend['trend'] === 'no_data')
                                    <div class="text-4xl mb-2">📊</div>
                                    <p class="text-sm text-gray-600 mb-3">{{ $performanceTrend['message'] }}</p>
                                    <a href="{{ route('student.tests.index') }}" class="inline-flex items-center px-3 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700 transition">
                                        {{ $performanceTrend['cta'] }} →
                                    </a>
                                @else
                                    <div class="text-4xl mb-2">
                                        @if($performanceTrend['trend'] === 'improving')
                                            📈
                                        @elseif($performanceTrend['trend'] === 'declining')
                                            📉
                                        @else
                                            📊
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-600 mb-2">{{ $performanceTrend['message'] }}</p>
                                    @if(isset($performanceTrend['percentage_change']))
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $performanceTrend['trend'] === 'improving' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $performanceTrend['percentage_change'] }}
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Calendar Widget -->
                    @livewire('dashboard-calendar-widget', ['size' => 'compact'])

                    <!-- Open Doubts Summary -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Support Status</h3>
                            @if($openDoubts['count'] > 0)
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm text-gray-600">Open Doubts</span>
                                        <span class="font-medium text-yellow-600">{{ $openDoubts['count'] }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm text-gray-600">Avg Response</span>
                                        <span class="font-medium text-gray-900">{{ $openDoubts['avg_response_time'] }}</span>
                                    </div>
                                    <a href="{{ route('student.support.index') }}" class="block text-center bg-yellow-50 text-yellow-800 py-2 rounded-lg text-sm font-medium hover:bg-yellow-100 transition">
                                        {{ $openDoubts['cta'] }}
                                    </a>
                                </div>
                            @else
                                <div class="text-center py-4">
                                    <div class="text-4xl mb-2">💬</div>
                                    <p class="text-sm text-gray-600 mb-3">{{ $openDoubts['message'] }}</p>
                                    <a href="{{ route('student.support.index') }}" class="inline-flex items-center px-3 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700 transition">
                                        {{ $openDoubts['cta'] }} →
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
