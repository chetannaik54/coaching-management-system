<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Study Materials') }}</h2>
            <a href="#" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                Upload Material
            </a>
        </div>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Filters -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Batch</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <option value="">All Batches</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <option value="">All Types</option>
                                <option value="pdf">PDF</option>
                                <option value="video">Video</option>
                                <option value="link">Link</option>
                                <option value="image">Image</option>
                                <option value="document">Document</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <option value="">All</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">&nbsp;</label>
                            <button class="w-full px-4 py-2 bg-blue-600 text-white rounded-md text-sm font-medium hover:bg-blue-700">
                                Filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Study Materials Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="text-3xl">📄</div>
                            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">Active</span>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Sample Material Title</h3>
                        <p class="text-sm text-gray-600 mb-4">Chapter 1 • PDF</p>
                        <p class="text-sm text-gray-700 mb-4">Sample description of the study material.</p>
                        <div class="flex justify-between items-center text-sm text-gray-600">
                            <span>2.5 MB</span>
                            <a href="#" class="text-blue-600 hover:text-blue-900">Download</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-12 text-center">
                    <h3 class="text-sm font-medium text-gray-900">No Study Materials</h3>
                    <p class="mt-1 text-sm text-gray-500">Upload your first study material.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
