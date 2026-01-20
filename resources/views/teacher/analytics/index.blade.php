<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Analytics Dashboard') }}
            </h2>
            <div class="flex space-x-2">
                <select id="batchFilter" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                    <option value="">All Batches</option>
                    @foreach(Auth::user()->batches as $batch)
                        <option value="{{ $batch->id }}">{{ $batch->name }}</option>
                    @endforeach
                </select>
                <button onclick="refreshAnalytics()" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Refresh
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500">Total Assignments</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $stats['total_assignments'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500">Total Tests</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $stats['total_tests'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-yellow-500 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500">Pending Grading</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $stats['pending_grading'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-500">Total Students</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $stats['total_students'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Performance Trends Chart -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Performance Trends</h3>
                        <canvas id="performanceTrendsChart" width="400" height="200"></canvas>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Class Comparison</h3>
                        <canvas id="classComparisonChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Grade Distribution -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Assignment Performance</h3>
                        <div class="space-y-4">
                            @foreach($recentPerformance as $performance)
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $performance['title'] }}</p>
                                        <p class="text-sm text-gray-500">Due: {{ $performance['due_date'] }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-lg font-bold text-blue-600">{{ $performance['percentage'] }}%</p>
                                        <p class="text-xs text-gray-500">{{ $performance['submissions_count'] }} submissions</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Average Scores</h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-600">Assignment Average</span>
                                <div class="flex items-center">
                                    <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                        <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $stats['average_assignment_score'] ?? 0 }}%"></div>
                                    </div>
                                    <span class="text-sm font-medium">{{ round($stats['average_assignment_score'] ?? 0, 1) }}%</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-600">Test Average</span>
                                <div class="flex items-center">
                                    <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                        <div class="bg-green-600 h-2 rounded-full" style="width: {{ $stats['average_test_score'] ?? 0 }}%"></div>
                                    </div>
                                    <span class="text-sm font-medium">{{ round($stats['average_test_score'] ?? 0, 1) }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Performance Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Student Performance</h3>
                        <select id="batchSelect" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                            <option value="">Select Batch</option>
                            @foreach(Auth::user()->batches as $batch)
                                <option value="{{ $batch->id }}">{{ $batch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="studentPerformanceTable">
                        <p class="text-gray-500 text-center py-8">Select a batch to view student performance</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        let performanceTrendsChart;
        let classComparisonChart;

        // Initialize charts when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadPerformanceTrends();
            loadClassComparison();
        });

        // Load performance trends
        function loadPerformanceTrends() {
            const batchId = document.getElementById('batchFilter').value;
            
            fetch(`{{ route('teacher.analytics.performance-trends') }}?batch_id=${batchId}`)
                .then(response => response.json())
                .then(data => {
                    renderPerformanceTrendsChart(data);
                })
                .catch(error => console.error('Error:', error));
        }

        // Load class comparison
        function loadClassComparison() {
            fetch(`{{ route('teacher.analytics.class-comparison') }}`)
                .then(response => response.json())
                .then(data => {
                    renderClassComparisonChart(data);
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
        // Render class comparison chart
        function renderClassComparisonChart(data) {
            const ctx = document.getElementById('classComparisonChart').getContext('2d');
            
            if (classComparisonChart) {
                classComparisonChart.destroy();
            }
            
            classComparisonChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.map(item => item.batch_name),
                    datasets: [{
                        label: 'Assignment Average',
                        data: data.map(item => item.assignment_average),
                        backgroundColor: 'rgba(59, 130, 246, 0.8)'
                    }, {
                        label: 'Test Average',
                        data: data.map(item => item.test_average),
                        backgroundColor: 'rgba(16, 185, 129, 0.8)'
                    }, {
                        label: 'Attendance %',
                        data: data.map(item => item.attendance_average),
                        backgroundColor: 'rgba(245, 158, 11, 0.8)'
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

        // Load student performance for selected batch
        document.getElementById('batchSelect').addEventListener('change', function() {
            const batchId = this.value;
            if (!batchId) {
                document.getElementById('studentPerformanceTable').innerHTML = 
                    '<p class="text-gray-500 text-center py-8">Select a batch to view student performance</p>';
                return;
            }

            fetch(`{{ route('teacher.analytics.student-performance') }}?batch_id=${batchId}`)
                .then(response => response.json())
                .then(data => {
                    renderStudentPerformanceTable(data);
                })
                .catch(error => console.error('Error:', error));
        });

        // Render student performance table
        function renderStudentPerformanceTable(data) {
            let html = `
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assignment Avg</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Test Avg</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attendance %</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assignments</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tests</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
            `;

            data.forEach(student => {
                html += `
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${student.student_name}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${student.assignment_average.toFixed(1)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${student.test_average.toFixed(1)}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${student.attendance_percentage.toFixed(1)}%</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${student.total_assignments}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${student.total_tests}</td>
                    </tr>
                `;
            });

            html += `
                        </tbody>
                    </table>
                </div>
            `;

            document.getElementById('studentPerformanceTable').innerHTML = html;
        }

        // Refresh analytics
        function refreshAnalytics() {
            loadPerformanceTrends();
            loadClassComparison();
            
            // Refresh student performance if batch is selected
            const batchId = document.getElementById('batchSelect').value;
            if (batchId) {
                document.getElementById('batchSelect').dispatchEvent(new Event('change'));
            }
        }

        // Update charts when batch filter changes
        document.getElementById('batchFilter').addEventListener('change', function() {
            loadPerformanceTrends();
        });
    </script>
</x-app-layout>