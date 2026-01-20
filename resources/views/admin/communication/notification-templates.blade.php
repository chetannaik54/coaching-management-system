<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Notification Templates') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Fee Reminder</h3>
                        <p class="text-sm text-gray-600 mb-4">Sent when fee is due</p>
                        <button class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Edit</button>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Attendance Alert</h3>
                        <p class="text-sm text-gray-600 mb-4">Sent for low attendance</p>
                        <button class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Edit</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
