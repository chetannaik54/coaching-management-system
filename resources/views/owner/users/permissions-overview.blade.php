<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Permissions Overview') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-12xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Role Permissions Matrix -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Role Permissions Matrix</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Permission</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-700 uppercase">Admin</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-700 uppercase">Teacher</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-700 uppercase">Student</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">View Students</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Manage Batches</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Mark Attendance</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Manage Fees</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">View Reports</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">System Settings</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded">✓</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded">✗</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Role Details -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Admin Role -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Admin Role</h3>
                    <div class="space-y-2 text-sm text-gray-600">
                        <p>✓ Full system access</p>
                        <p>✓ Manage users and roles</p>
                        <p>✓ View all reports</p>
                        <p>✓ Configure settings</p>
                        <p>✓ Manage batches and fees</p>
                    </div>
                </div>

                <!-- Teacher Role -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Teacher Role</h3>
                    <div class="space-y-2 text-sm text-gray-600">
                        <p>✓ Mark attendance</p>
                        <p>✓ Create assignments</p>
                        <p>✓ View student progress</p>
                        <p>✓ Manage tests</p>
                        <p>✗ Cannot manage fees</p>
                    </div>
                </div>

                <!-- Student Role -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Student Role</h3>
                    <div class="space-y-2 text-sm text-gray-600">
                        <p>✓ View schedule</p>
                        <p>✓ Submit assignments</p>
                        <p>✓ View attendance</p>
                        <p>✓ Check fees</p>
                        <p>✗ Cannot manage system</p>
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
