<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Collections Report') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-12xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600">Total Collected</p>
                    <p class="text-3xl font-bold text-green-600 mt-2">₹{{ number_format(450000, 0) }}</p>
                    <p class="text-xs text-gray-500 mt-2">This month</p>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600">Pending</p>
                    <p class="text-3xl font-bold text-yellow-600 mt-2">₹{{ number_format(125000, 0) }}</p>
                    <p class="text-xs text-gray-500 mt-2">Awaiting payment</p>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600">Overdue</p>
                    <p class="text-3xl font-bold text-red-600 mt-2">₹{{ number_format(45000, 0) }}</p>
                    <p class="text-xs text-gray-500 mt-2">Past due date</p>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <p class="text-sm text-gray-600">Collection Rate</p>
                    <p class="text-3xl font-bold text-blue-600 mt-2">78%</p>
                    <p class="text-xs text-gray-500 mt-2">Of total fees</p>
                </div>
            </div>

            <!-- Collections Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Recent Collections</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Batch</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Method</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">Jan 15, 2026</td>
                                <td class="px-6 py-4 text-sm text-gray-600">John Doe</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Batch A1</td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">₹5,000</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Online</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Completed</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">Jan 14, 2026</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Jane Smith</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Batch B2</td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">₹4,500</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Cash</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Completed</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">Jan 13, 2026</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Mike Johnson</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Batch C3</td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">₹5,500</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Cheque</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Pending</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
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
