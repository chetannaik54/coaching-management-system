<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Certificates') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Filter -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex gap-4">
                        <select class="px-3 py-2 border border-gray-300 rounded-md text-sm">
                            <option value="">All Certificates</option>
                            <option value="active">Active</option>
                            <option value="expired">Expired</option>
                        </select>
                        <input type="text" placeholder="Search certificates..." class="flex-1 px-3 py-2 border border-gray-300 rounded-md text-sm">
                    </div>
                </div>
            </div>

            <!-- Certificates Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="text-4xl">🏆</div>
                            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">Active</span>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Advanced Mathematics</h3>
                        <p class="text-sm text-gray-600 mb-4">Batch: Math 101 • Issued: Jan 10, 2026</p>
                        <div class="flex gap-2">
                            <button class="flex-1 px-3 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">Download</button>
                            <button class="flex-1 px-3 py-2 bg-gray-200 text-gray-800 text-sm rounded hover:bg-gray-300">Share</button>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="text-4xl">🎓</div>
                            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">Active</span>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">English Communication</h3>
                        <p class="text-sm text-gray-600 mb-4">Batch: English 201 • Issued: Dec 20, 2025</p>
                        <div class="flex gap-2">
                            <button class="flex-1 px-3 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">Download</button>
                            <button class="flex-1 px-3 py-2 bg-gray-200 text-gray-800 text-sm rounded hover:bg-gray-300">Share</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-12 text-center">
                    <h3 class="text-sm font-medium text-gray-900">No Certificates Yet</h3>
                    <p class="mt-1 text-sm text-gray-500">Complete your courses to earn certificates.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
