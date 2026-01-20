<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Attendance Corrections') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Student</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                <option>Select Student</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                            <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Current Status</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                <option>Present</option>
                                <option>Absent</option>
                                <option>Late</option>
                                <option>Excused</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Corrected Status</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                <option>Present</option>
                                <option>Absent</option>
                                <option>Late</option>
                                <option>Excused</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Reason</label>
                            <textarea rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md"></textarea>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Submit Correction</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
