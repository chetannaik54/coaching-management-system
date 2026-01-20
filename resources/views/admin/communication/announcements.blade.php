<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Announcements') }}</h2>
            <a href="#" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                Create Announcement
            </a>
        </div>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="space-y-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Sample Announcement</h3>
                        <p class="text-sm text-gray-600 mb-4">General • Active</p>
                        <p class="text-gray-700 mb-4">This is a sample announcement content.</p>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Created: Jan 17, 2026</span>
                            <a href="#" class="text-blue-600 hover:text-blue-900">Edit</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
