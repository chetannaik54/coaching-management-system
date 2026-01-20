<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Revenue Analytics') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-12xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Revenue Overview -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600">Total Revenue</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">₹{{ number_format($revenueData['total_revenue'] ?? 0, 0) }}</p>
                    <p class="text-xs text-green-600 mt-2">↑ 12% from last month</p>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600">This Month</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">₹{{ number_format($revenueData['monthly_revenue'] ?? 0, 0) }}</p>
                    <p class="text-xs text-gray-500 mt-2">Current month</p>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600">Average per Batch</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">₹{{ number_format($revenueData['avg_per_batch'] ?? 0, 0) }}</p>
                    <p class="text-xs text-gray-500 mt-2">Across all batches</p>
                </div>
            </div>

            <!-- Revenue Breakdown -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Revenue by Source</h3>
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Batch Fees</span>
                        <div class="flex items-center space-x-2">
                            <div class="w-32 bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-500 h-2 rounded-full" style="width: 65%"></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900">65%</span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Additional Services</span>
                        <div class="flex items-center space-x-2">
                            <div class="w-32 bg-gray-200 rounded-full h-2">
                                <div class="bg-green-500 h-2 rounded-full" style="width: 25%"></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900">25%</span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Other</span>
                        <div class="flex items-center space-x-2">
                            <div class="w-32 bg-gray-200 rounded-full h-2">
                                <div class="bg-purple-500 h-2 rounded-full" style="width: 10%"></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900">10%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Collection Summary -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Collection Status</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Collected</span>
                            <span class="text-lg font-semibold text-green-600">₹{{ number_format($collectionSummary['collected'] ?? 0, 0) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Pending</span>
                            <span class="text-lg font-semibold text-yellow-600">₹{{ number_format($collectionSummary['pending'] ?? 0, 0) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Overdue</span>
                            <span class="text-lg font-semibold text-red-600">₹{{ number_format($collectionSummary['overdue'] ?? 0, 0) }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Collection Rate</h3>
                    <div class="text-center">
                        <div class="text-4xl font-bold text-blue-600">{{ $collectionSummary['collection_rate'] ?? 0 }}%</div>
                        <p class="text-sm text-gray-600 mt-2">of total fees collected</p>
                    </div>
                </div>
            </div>

            <!-- Back Button -->
            <div>
                <a href="{{ route('owner.dashboard') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition font-medium">
                    ← Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
