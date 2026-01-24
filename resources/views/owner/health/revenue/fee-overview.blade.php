<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Fee Overview
                </h2>
                <p class="text-sm text-gray-600 mt-1">Money clarity, not accounting noise</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('owner.revenue.defaulters') }}" 
                   class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                    View Defaulters
                </a>
                <a href="{{ route('owner.revenue.forecast') }}" 
                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                    Revenue Forecast
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Key Metrics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Total Billed -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Billed</p>
                            <p class="text-2xl font-bold text-gray-900 mt-2">
                                ₹{{ number_format($overview['total_billed']) }}
                            </p>
                        </div>
                        <div class="bg-blue-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4">
                        <span class="text-xs text-gray-500">This month</span>
                    </div>
                </div>

                <!-- Collected -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Collected</p>
                            <p class="text-2xl font-bold text-green-600 mt-2">
                                ₹{{ number_format($overview['collected']) }}
                            </p>
                        </div>
                        <div class="bg-green-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4">
                        <span class="text-xs text-green-600">
                            {{ $overview['total_billed'] > 0 ? round(($overview['collected'] / $overview['total_billed']) * 100, 1) : 0 }}% collection rate
                        </span>
                    </div>
                </div>

                <!-- Pending -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Pending</p>
                            <p class="text-2xl font-bold text-yellow-600 mt-2">
                                ₹{{ number_format($overview['pending']) }}
                            </p>
                        </div>
                        <div class="bg-yellow-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4">
                        <span class="text-xs text-gray-500">Awaiting payment</span>
                    </div>
                </div>

                <!-- Collection Efficiency -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Collection Efficiency</p>
                            <p class="text-2xl font-bold text-gray-900 mt-2">
                                {{ $overview['total_billed'] > 0 ? round(($overview['collected'] / $overview['total_billed']) * 100, 1) : 0 }}%
                            </p>
                        </div>
                        <div class="bg-purple-100 rounded-lg p-3">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4">
                        @if($overview['total_billed'] > 0 && ($overview['collected'] / $overview['total_billed']) * 100 >= 85)
                            <span class="text-xs text-green-600">Excellent</span>
                        @elseif($overview['total_billed'] > 0 && ($overview['collected'] / $overview['total_billed']) * 100 >= 70)
                            <span class="text-xs text-yellow-600">Good</span>
                        @else
                            <span class="text-xs text-red-600">Needs attention</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Overdue Buckets -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Overdue Analysis</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- 0-7 Days -->
                    <div class="text-center p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                        <div class="text-2xl font-bold text-yellow-700">
                            ₹{{ number_format($overview['overdue_buckets']['0_7_days']) }}
                        </div>
                        <div class="text-sm text-yellow-600 mt-1">0-7 Days Overdue</div>
                        <div class="text-xs text-gray-500 mt-2">Recent overdue - follow up now</div>
                    </div>

                    <!-- 8-30 Days -->
                    <div class="text-center p-4 bg-orange-50 rounded-lg border border-orange-200">
                        <div class="text-2xl font-bold text-orange-700">
                            ₹{{ number_format($overview['overdue_buckets']['8_30_days']) }}
                        </div>
                        <div class="text-sm text-orange-600 mt-1">8-30 Days Overdue</div>
                        <div class="text-xs text-gray-500 mt-2">Needs immediate attention</div>
                    </div>

                    <!-- 30+ Days -->
                    <div class="text-center p-4 bg-red-50 rounded-lg border border-red-200">
                        <div class="text-2xl font-bold text-red-700">
                            ₹{{ number_format($overview['overdue_buckets']['30_plus_days']) }}
                        </div>
                        <div class="text-sm text-red-600 mt-1">30+ Days Overdue</div>
                        <div class="text-xs text-gray-500 mt-2">Critical - escalate immediately</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <a href="{{ route('owner.revenue.defaulters') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-red-300 hover:bg-red-50 transition">
                        <svg class="w-8 h-8 text-red-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Fee Defaulters</span>
                        <span class="text-xs text-gray-500">Risk analysis</span>
                    </a>

                    <a href="{{ route('owner.revenue.forecast') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-blue-300 hover:bg-blue-50 transition">
                        <svg class="w-8 h-8 text-blue-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Revenue Forecast</span>
                        <span class="text-xs text-gray-500">30/60/90 days</span>
                    </a>

                    <a href="{{ route('owner.revenue.discounts-waivers') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-green-300 hover:bg-green-50 transition">
                        <svg class="w-8 h-8 text-green-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Discounts & Waivers</span>
                        <span class="text-xs text-gray-500">Revenue impact</span>
                    </a>

                    <a href="{{ route('owner.revenue.payment-modes') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-purple-300 hover:bg-purple-50 transition">
                        <svg class="w-8 h-8 text-purple-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Payment Modes</span>
                        <span class="text-xs text-gray-500">Split analysis</span>
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>