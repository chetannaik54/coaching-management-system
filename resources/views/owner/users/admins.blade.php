<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Admin Management') }}
            </h2>
            <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                Add Admin
            </button>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-12xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Admins Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Branch</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Admin User 1</td>
                                <td class="px-6 py-4 text-sm text-gray-600">admin1@example.com</td>
                                <td class="px-6 py-4 text-sm text-gray-600">Main Branch</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>
                                </td>
                                <td class="px-6 py-4 text-sm space-x-2">
                                    <button class="text-blue-600 hover:text-blue-800 font-medium">Edit</button>
                                    <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Admin User 2</td>
                                <td class="px-6 py-4 text-sm text-gray-600">admin2@example.com</td>
                                <td class="px-6 py-4 text-sm text-gray-600">North Branch</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>
                                </td>
                                <td class="px-6 py-4 text-sm space-x-2">
                                    <button class="text-blue-600 hover:text-blue-800 font-medium">Edit</button>
                                    <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Admin User 3</td>
                                <td class="px-6 py-4 text-sm text-gray-600">admin3@example.com</td>
                                <td class="px-6 py-4 text-sm text-gray-600">South Branch</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Inactive</span>
                                </td>
                                <td class="px-6 py-4 text-sm space-x-2">
                                    <button class="text-blue-600 hover:text-blue-800 font-medium">Edit</button>
                                    <button class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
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
