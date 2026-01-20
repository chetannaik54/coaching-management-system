<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Working Hours') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form class="space-y-4">
                        @foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
                            <div class="flex items-center gap-4">
                                <label class="w-24 text-sm font-medium text-gray-700">{{ $day }}</label>
                                <input type="time" value="09:00" class="px-3 py-2 border border-gray-300 rounded-md">
                                <span class="text-gray-500">to</span>
                                <input type="time" value="18:00" class="px-3 py-2 border border-gray-300 rounded-md">
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" checked class="rounded">
                                    <span class="text-sm text-gray-600">Open</span>
                                </label>
                            </div>
                        @endforeach
                        <button type="submit" class="mt-6 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
