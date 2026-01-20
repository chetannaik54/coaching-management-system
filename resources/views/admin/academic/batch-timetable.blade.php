<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Batch Timetable') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Batch</label>
                    <select class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option>All Batches</option>
                    </select>
                </div>
            </div>
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Monday</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tuesday</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Wednesday</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Thursday</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Friday</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900">09:00 - 10:00</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">Math</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">English</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">Science</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">Math</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">English</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
