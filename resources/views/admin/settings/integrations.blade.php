<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Integrations') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Email Service</h3>
                        <p class="text-sm text-gray-600 mb-4">Configure email notifications</p>
                        <button class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Configure</button>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">SMS Service</h3>
                        <p class="text-sm text-gray-600 mb-4">Configure SMS notifications</p>
                        <button class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Configure</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
