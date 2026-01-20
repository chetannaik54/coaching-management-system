<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Owner Dashboard') }}
            </h2>
            <p class="text-sm text-gray-600 mt-1">High-level business insights and strategic metrics</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Key Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Total Students -->
                <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium">Total Students</p>
                            <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['total_students'] }}</p>
                        </div>
                        <div class="bg-blue-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Active Batches -->
                <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium">Active Batches</p>
                            <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['active_batches'] }}</p>
                        </div>
                        <div class="bg-green-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Monthly Revenue -->
                <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium">Monthly Revenue</p>
                            <p class="text-3xl font-bold text-gray-900 mt-2">₹{{ number_format($stats['monthly_revenue'], 0) }}</p>
                        </div>
                        <div class="bg-purple-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Pending Fees -->
                <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium">Pending Fees</p>
                            <p class="text-3xl font-bold text-gray-900 mt-2">₹{{ number_format($stats['pending_fees'], 0) }}</p>
                        </div>
                        <div class="bg-red-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4v2m0 0v2m0-6v-2m0 0V7a2 2 0 012-2h2.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2m0 0h-5a2 2 0 01-2-2v-2m0 0V9a2 2 0 012-2h5"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admissions & Attendance Trends -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- New Admissions -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">New Admissions</h3>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">This Week</span>
                            <span class="text-2xl font-bold text-blue-600">{{ $stats['new_admissions_week'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">This Month</span>
                            <span class="text-2xl font-bold text-green-600">{{ $stats['new_admissions_month'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Attendance Trend (Last 7 Days) -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Attendance Trend (Last 7 Days)</h3>
                    <div class="space-y-2">
                        @foreach($stats['attendance_trend'] as $day)
                            <div class="flex items-center justify-between">
                                <span class="text-gray-600 text-sm">{{ \Carbon\Carbon::parse($day['date'])->format('M d') }}</span>
                                <div class="flex items-center space-x-2">
                                    <div class="w-32 bg-gray-200 rounded-full h-2">
                                        <div class="bg-green-500 h-2 rounded-full" style="width: {{ $day['percentage'] }}%"></div>
                                    </div>
                                    <span class="text-sm font-medium text-gray-900">{{ $day['percentage'] }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Top Performers -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Batches -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Performing Batches</h3>
                    <div class="space-y-3">
                        @forelse($topBatches as $batch)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $batch->name }}</p>
                                    <p class="text-sm text-gray-600">{{ $batch->students->count() }} students</p>
                                </div>
                                <span class="text-sm font-semibold text-blue-600">{{ $batch->students->count() }}</span>
                            </div>
                        @empty
                            <p class="text-gray-500 text-center py-4">No batches available</p>
                        @endforelse
                    </div>
                </div>

                <!-- Top Teachers -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Teachers</h3>
                    <div class="space-y-3">
                        @forelse($topTeachers as $teacher)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $teacher->name }}</p>
                                    <p class="text-sm text-gray-600">{{ $teacher->teachingBatches->count() }} batches</p>
                                </div>
                                <span class="text-sm font-semibold text-green-600">{{ $teacher->teachingBatches->count() }}</span>
                            </div>
                        @empty
                            <p class="text-gray-500 text-center py-4">No teachers available</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Alerts -->
            @if(count($alerts) > 0)
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Alerts & Notifications</h3>
                    <div class="space-y-3">
                        @foreach($alerts as $alert)
                            <div class="flex items-start p-4 rounded-lg border-l-4 @if($alert['type'] === 'warning') border-yellow-500 bg-yellow-50 @elseif($alert['type'] === 'error') border-red-500 bg-red-50 @else border-blue-500 bg-blue-50 @endif">
                                <div class="flex-1">
                                    <p class="font-medium @if($alert['type'] === 'warning') text-yellow-900 @elseif($alert['type'] === 'error') text-red-900 @else text-blue-900 @endif">{{ $alert['message'] }}</p>
                                </div>
                                <a href="{{ route($alert['route']) }}" class="ml-4 text-sm font-semibold @if($alert['type'] === 'warning') text-yellow-600 hover:text-yellow-800 @elseif($alert['type'] === 'error') text-red-600 hover:text-red-800 @else text-blue-600 hover:text-blue-800 @endif">
                                    {{ $alert['action'] }} →
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <a href="{{ route('owner.business.revenue-analytics') }}" class="p-4 text-center border border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition">
                        <svg class="w-6 h-6 mx-auto mb-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <p class="text-sm font-medium text-gray-900">Revenue Analytics</p>
                    </a>

                    <a href="{{ route('owner.fees.pending-dues') }}" class="p-4 text-center border border-gray-200 rounded-lg hover:border-red-500 hover:bg-red-50 transition">
                        <svg class="w-6 h-6 mx-auto mb-2 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <p class="text-sm font-medium text-gray-900">Pending Dues</p>
                    </a>

                    <a href="{{ route('owner.academic.batch-performance') }}" class="p-4 text-center border border-gray-200 rounded-lg hover:border-green-500 hover:bg-green-50 transition">
                        <svg class="w-6 h-6 mx-auto mb-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C6.228 6.228 2 10.228 2 15s4.228 8.772 10 8.772c5.772 0 10-3.94 10-8.772 0-4.772-4.228-8.747-10-8.747z"></path>
                        </svg>
                        <p class="text-sm font-medium text-gray-900">Batch Performance</p>
                    </a>

                    <a href="{{ route('owner.reports.export') }}" class="p-4 text-center border border-gray-200 rounded-lg hover:border-purple-500 hover:bg-purple-50 transition">
                        <svg class="w-6 h-6 mx-auto mb-2 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <p class="text-sm font-medium text-gray-900">Export Reports</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
