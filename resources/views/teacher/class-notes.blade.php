<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Class Notes') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-12 text-center">
                    <h3 class="text-sm font-medium text-gray-900">Class Notes</h3>
                    <p class="mt-1 text-sm text-gray-500">Manage and organize your class notes.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>