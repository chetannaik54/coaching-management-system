<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Academic Year Setup') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Current Academic Year -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Current Academic Year</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Academic Year</label>
                        <input type="text" value="2025-2026" disabled class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-600">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
                        <input type="date" value="2025-04-01" disabled class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-600">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                        <input type="date" value="2026-03-31" disabled class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-600">
                    </div>
                </div>
            </div>

            <!-- Academic Periods -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Academic Periods</h3>
                    <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium text-sm">
                        Add Period
                    </button>
                </div>
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div>
                            <p class="font-medium text-gray-900">Term 1</p>
                            <p class="text-sm text-gray-600">Apr 1, 2025 - Jul 31, 2025</p>
                        </div>
                        <div class="flex gap-2">
                            <button class="px-3 py-1 text-sm text-blue-600 hover:text-blue-800 font-medium">Edit</button>
                            <button class="px-3 py-1 text-sm text-red-600 hover:text-red-800 font-medium">Delete</button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div>
                            <p class="font-medium text-gray-900">Term 2</p>
                            <p class="text-sm text-gray-600">Aug 1, 2025 - Nov 30, 2025</p>
                        </div>
                        <div class="flex gap-2">
                            <button class="px-3 py-1 text-sm text-blue-600 hover:text-blue-800 font-medium">Edit</button>
                            <button class="px-3 py-1 text-sm text-red-600 hover:text-red-800 font-medium">Delete</button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div>
                            <p class="font-medium text-gray-900">Term 3</p>
                            <p class="text-sm text-gray-600">Dec 1, 2025 - Mar 31, 2026</p>
                        </div>
                        <div class="flex gap-2">
                            <button class="px-3 py-1 text-sm text-blue-600 hover:text-blue-800 font-medium">Edit</button>
                            <button class="px-3 py-1 text-sm text-red-600 hover:text-red-800 font-medium">Delete</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Holidays -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Holidays</h3>
                    <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium text-sm">
                        Add Holiday
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Holiday Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Republic Day</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Jan 26, 2026</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded">National</span>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Summer Break</td>
                                <td class="px-6 py-4 text-sm text-gray-600">May 1 - May 31, 2026</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">School</span>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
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
