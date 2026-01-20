<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Branch Management') }}
            </h2>
            <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                Add Branch
            </button>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-12xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Branches Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                    <div class="flex justify-between items-start mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Main Branch</h3>
                        <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">Active</span>
                    </div>
                    <div class="space-y-2 text-sm text-gray-600 mb-4">
                        <p><span class="font-medium">Location:</span> Downtown</p>
                        <p><span class="font-medium">Students:</span> 150</p>
                        <p><span class="font-medium">Teachers:</span> 12</p>
                        <p><span class="font-medium">Batches:</span> 8</p>
                    </div>
                    <div class="flex gap-2">
                        <button class="flex-1 px-3 py-2 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition text-sm font-medium">
                            Edit
                        </button>
                        <button class="flex-1 px-3 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition text-sm font-medium">
                            View
                        </button>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                    <div class="flex justify-between items-start mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">North Branch</h3>
                        <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">Active</span>
                    </div>
                    <div class="space-y-2 text-sm text-gray-600 mb-4">
                        <p><span class="font-medium">Location:</span> North Area</p>
                        <p><span class="font-medium">Students:</span> 95</p>
                        <p><span class="font-medium">Teachers:</span> 8</p>
                        <p><span class="font-medium">Batches:</span> 5</p>
                    </div>
                    <div class="flex gap-2">
                        <button class="flex-1 px-3 py-2 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition text-sm font-medium">
                            Edit
                        </button>
                        <button class="flex-1 px-3 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition text-sm font-medium">
                            View
                        </button>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                    <div class="flex justify-between items-start mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">South Branch</h3>
                        <span class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs font-medium rounded">Inactive</span>
                    </div>
                    <div class="space-y-2 text-sm text-gray-600 mb-4">
                        <p><span class="font-medium">Location:</span> South Area</p>
                        <p><span class="font-medium">Students:</span> 0</p>
                        <p><span class="font-medium">Teachers:</span> 0</p>
                        <p><span class="font-medium">Batches:</span> 0</p>
                    </div>
                    <div class="flex gap-2">
                        <button class="flex-1 px-3 py-2 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition text-sm font-medium">
                            Edit
                        </button>
                        <button class="flex-1 px-3 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition text-sm font-medium">
                            View
                        </button>
                    </div>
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
