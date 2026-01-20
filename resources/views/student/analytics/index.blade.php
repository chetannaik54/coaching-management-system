<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My Performance Analytics') }}
            </h2>
            <div class="flex items-center space-x-2">
                <span class="text-sm text-gray-600">Overall Grade:</span>
                <span class="px-3 py-1 rounded-full text-sm font-bold 
                    @if($stats['overall_grade'] === 'A') bg-green-100 text-green-800
                    @elseif($stats['overall_grade'] === 'B') bg-blue-100 text-blue-800
                    @elseif($stats['overall_grade'] === 'C') bg-yellow-100 text-yellow-800
                    @elseif($stats['overall_grade'] === 'D') bg-orange-100 text-orange-800
                    @else bg-red-100 text-red-800
                    @endif">
                    {{ $stats['overall_grade'] }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Performance Overview -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500">Assignment Average</p>
                                <p class="text-3xl font-bold text-gray-900">{{ $stats['assignment_average'] }}%</p>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $stats['assignment_average'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-green-500 rounded-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500">Test Average</p>
                                <p class="text-3xl font-bold text-gray-900">{{ $stats['test_average'] }}%</p>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                                    <div class="bg-green-600 h-2 rounded-full" style="width: {{ $stats['test_average'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-purple-500 rounded-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500">Attendance</p>
                                <p class="text-3xl font-bold text-gray-900">{{ $stats['attendance_percentage'] }}%</p>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                                    <div class="bg-purple-600 h-2 rounded-full" style="width: {{ $stats['attendance_percentage'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Performance Charts -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Performance Trends</h3>
                        <canvas id="performanceTrendsChart" width="400" height="200"></canvas>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Subject-wise Performance</h3>
                        <canvas id="subjectPerformanceChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Goals and Suggestions -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Academic Goals</h3>
                        <div id="goalsContainer" class="space-y-4">
                            <!-- Goals will be loaded here -->
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Improvement Suggestions</h3>
                        <div id="suggestionsContainer" class="space-y-3">
                            <!-- Suggestions will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Summary -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Activity</h3>
                        <div class="space-y-3">
                            @foreach($recentActivity as $activity)
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center mr-3
                                            @if($activity['type'] === 'assignment') bg-blue-100 text-blue-600
                                            @else bg-green-100 text-green-600
                                            @endif">
                                            @if($activity['type'] === 'assignment')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                                </svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $activity['title'] }}</p>
                                            <p class="text-sm text-gray-500">{{ $activity['date'] }}</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        @if($activity['status'] === 'graded' || $activity['status'] === 'submitted')
                                            <p class="text-lg font-bold text-blue-600">
                                                {{ $activity['score'] }}/{{ $activity['max_score'] }}
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                {{ round(($activity['score'] / $activity['max_score']) * 100, 1) }}%
                                            </p>
                                        @else
                                            <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                                {{ ucfirst($activity['status']) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Attendance Analytics</h3>
                        <canvas id="attendanceChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 text-center">
                        <p class="text-2xl font-bold text-blue-600">{{ $stats['total_assignments'] }}</p>
                        <p class="text-sm text-gray-500">Total Assignments</p>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 text-center">
                        <p class="text-2xl font-bold text-green-600">{{ $stats['total_tests'] }}</p>
                        <p class="text-sm text-gray-500">Total Tests</p>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 text-center">
                        <p class="text-2xl font-bold text-yellow-600">{{ $stats['pending_assignments'] }}</p>
                        <p class="text-sm text-gray-500">Pending Assignments</p>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 text-center">
                        <p class="text-2xl font-bold text-purple-600">{{ $stats['upcoming_tests'] }}</p>
                        <p class="text-sm text-gray-500">Upcoming Tests</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        let performanceTrendsChart;
        let subjectPerformanceChart;
        let attendanceChart;

        // Initialize charts when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadPerformanceTrends();
            loadSubjectPerformance();
            loadAttendanceAnalytics();
            loadGoals();
            loadSuggestions();
        });

        // Load performance trends
        function loadPerformanceTrends() {
            fetch(`{{ route('student.analytics.performance-trends') }}`)
                .then(response => response.json())
                .then(data => {
                    renderPerformanceTrendsChart(data);
                })
                .catch(error => console.error('Error:', error));
        }

        // Load subject performance
        function loadSubjectPerformance() {
            fetch(`{{ route('student.analytics.subject-performance') }}`)
                .then(response => response.json())
                .then(data => {
                    renderSubjectPerformanceChart(data);
                })
                .catch(error => console.error('Error:', error));
        }

        // Load attendance analytics
        function loadAttendanceAnalytics() {
            fetch(`{{ route('student.analytics.attendance-analytics') }}`)
                .then(response => response.json())
                .then(data => {
                    renderAttendanceChart(data);
                })
                .catch(error => console.error('Error:', error));
        }

        // Load goals
        function loadGoals() {
            fetch(`{{ route('student.analytics.goal-tracking') }}`)
                .then(response => response.json())
                .then(data => {
                    renderGoals(data);
                })
                .catch(error => console.error('Error:', error));
        }

        // Load suggestions
        function loadSuggestions() {
            fetch(`{{ route('student.analytics.improvement-suggestions') }}`)
                .then(response => response.json())
                .then(data => {
                    renderSuggestions(data);
                })
                .catch(error => console.error('Error:', error));
        }

        // Render performance trends chart
        function renderPerformanceTrendsChart(data) {
            const ctx = document.getElementById('performanceTrendsChart').getContext('2d');
            
            if (performanceTrendsChart) {
                performanceTrendsChart.destroy();
            }
            
            performanceTrendsChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.assignments.map(item => item.date),
                    datasets: [{
                        label: 'Assignment Scores',
                        data: data.assignments.map(item => item.percentage),
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.1
                    }, {
                        label: 'Test Scores',
                        data: data.tests.map(item => item.percentage),
                        borderColor: 'rgb(16, 185, 129)',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }

        // Render subject performance chart
        function renderSubjectPerformanceChart(data) {
            const ctx = document.getElementById('subjectPerformanceChart').getContext('2d');
            
            if (subjectPerformanceChart) {
                subjectPerformanceChart.destroy();
            }
            
            subjectPerformanceChart = new Chart(ctx, {
                type: 'radar',
                data: {
                    labels: data.map(item => item.subject),
                    datasets: [{
                        label: 'Assignment Average',
                        data: data.map(item => item.assignment_average),
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.2)'
                    }, {
                        label: 'Test Average',
                        data: data.map(item => item.test_average),
                        borderColor: 'rgb(16, 185, 129)',
                        backgroundColor: 'rgba(16, 185, 129, 0.2)'
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        r: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }
        // Render attendance chart
        function renderAttendanceChart(data) {
            const ctx = document.getElementById('attendanceChart').getContext('2d');
            
            if (attendanceChart) {
                attendanceChart.destroy();
            }
            
            attendanceChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.map(item => item.month),
                    datasets: [{
                        label: 'Attendance %',
                        data: data.map(item => item.percentage),
                        backgroundColor: 'rgba(147, 51, 234, 0.8)',
                        borderColor: 'rgb(147, 51, 234)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }

        // Render goals
        function renderGoals(data) {
            let html = '';
            
            data.forEach(goal => {
                const progressColor = goal.progress >= 80 ? 'bg-green-600' : 
                                    goal.progress >= 60 ? 'bg-yellow-600' : 'bg-red-600';
                
                html += `
                    <div class="p-4 border rounded-lg">
                        <div class="flex justify-between items-center mb-2">
                            <h4 class="font-medium text-gray-900">${goal.title}</h4>
                            <span class="text-sm text-gray-500">${goal.current}/${goal.target}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="${progressColor} h-2 rounded-full" style="width: ${goal.progress}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">${goal.progress.toFixed(1)}% complete</p>
                    </div>
                `;
            });
            
            document.getElementById('goalsContainer').innerHTML = html;
        }

        // Render suggestions
        function renderSuggestions(data) {
            let html = '';
            
            if (data.length === 0) {
                html = '<p class="text-green-600 text-center py-4">🎉 Great job! You\'re doing well in all areas!</p>';
            } else {
                data.forEach(suggestion => {
                    const priorityColor = suggestion.priority === 'high' ? 'border-red-200 bg-red-50' : 
                                        suggestion.priority === 'medium' ? 'border-yellow-200 bg-yellow-50' : 
                                        'border-blue-200 bg-blue-50';
                    
                    const priorityIcon = suggestion.priority === 'high' ? '⚠️' : 
                                       suggestion.priority === 'medium' ? '💡' : 'ℹ️';
                    
                    html += `
                        <div class="p-3 border rounded-lg ${priorityColor}">
                            <div class="flex items-start">
                                <span class="text-lg mr-2">${priorityIcon}</span>
                                <p class="text-sm text-gray-700">${suggestion.message}</p>
                            </div>
                        </div>
                    `;
                });
            }
            
            document.getElementById('suggestionsContainer').innerHTML = html;
        }
    </script>
</x-app-layout>