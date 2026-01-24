<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Real-time Dashboard Component -->
            @if(Auth::user()->hasRole(['admin', 'owner', 'teacher']))
                <x-real-time-dashboard :user="Auth::user()" :dashboard-data="$dashboardData ?? []" />
            @endif

            <!-- Welcome Message -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-2">Welcome, {{ Auth::user()->name }}!</h3>
                    <p class="text-gray-600">
                        You're logged in as: 
                        <span class="font-medium">{{ Auth::user()->getRoleNames()->first() ?? 'User' }}</span>
                    </p>
                </div>
            </div>

            <!-- Role-specific Dashboard Content -->
            @if(Auth::user()->hasRole('student'))
                <!-- Student Dashboard -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- My Profile -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-3">My Profile</h4>
                            <p class="text-gray-600 mb-4">View and update your personal information</p>
                            <a href="{{ route('profile.edit') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                View Profile
                            </a>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-3">Quick Actions</h4>
                            <div class="space-y-2">
                                @can('students.view')
                                    <a href="{{ route('students.index') }}" class="block text-blue-600 hover:text-blue-800">
                                        View All Students
                                    </a>
                                @endcan
                                <a href="#" class="block text-gray-400">
                                    My Attendance (Coming Soon)
                                </a>
                                <a href="#" class="block text-gray-400">
                                    My Fees (Coming Soon)
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- System Info -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-3">System Information</h4>
                            <div class="text-sm text-gray-600 space-y-1">
                                <p><strong>Branch:</strong> {{ Auth::user()->branch->name ?? 'Not Assigned' }}</p>
                                <p><strong>Status:</strong> 
                                    <span class="px-2 py-1 text-xs rounded {{ Auth::user()->isActive() ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ Auth::user()->status }}
                                    </span>
                                </p>
                                <p><strong>Member Since:</strong> {{ Auth::user()->created_at->format('M Y') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

            @elseif(Auth::user()->hasRole(['admin', 'owner', 'teacher']))
                <!-- Admin/Teacher Dashboard -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Students Card -->
                    @can('students.view')
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                        <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <h4 class="text-lg font-semibold">Students</h4>
                                    <p class="text-gray-600">Manage student records</p>
                                </div>
                            </div>
                            <div class="mt-4">
                                <a href="{{ route('students.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">
                                    View Students →
                                </a>
                            </div>
                        </div>
                    </div>
                    @endcan

                    <!-- Quick Stats -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-3">Quick Stats</h4>
                            <div class="space-y-2 text-sm">
                                <p>Total Students: <span class="font-medium">{{ \App\Models\Student::count() }}</span></p>
                                <p>Active Batches: <span class="font-medium">{{ \App\Models\Batch::where('status', 'active')->count() }}</span></p>
                                <p>Total Users: <span class="font-medium">{{ \App\Models\User::count() }}</span></p>
                            </div>
                        </div>
                    </div>

                    <!-- System Status -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-3">System Status</h4>
                            <div class="space-y-2 text-sm">
                                <p>Environment: <span class="font-medium">{{ config('app.env') }}</span></p>
                                <p>Debug Mode: <span class="font-medium">{{ config('app.debug') ? 'On' : 'Off' }}</span></p>
                                <p>Your Role: <span class="font-medium">{{ Auth::user()->getRoleNames()->first() }}</span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h4 class="text-lg font-semibold mb-3">Quick Actions</h4>
                            <div class="space-y-2">
                                @can('students.create')
                                    <a href="{{ route('students.create') }}" class="block text-green-600 hover:text-green-800">
                                        Add New Student
                                    </a>
                                @endcan
                                <a href="{{ route('profile.edit') }}" class="block text-blue-600 hover:text-blue-800">
                                    Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            @else
                <!-- Default Dashboard -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-semibold mb-4">Getting Started</h3>
                        <p class="mb-4">Welcome to the Education Management System. Contact your administrator to get proper permissions assigned.</p>
                        <div class="space-y-2">
                            <p><strong>Your Email:</strong> {{ Auth::user()->email }}</p>
                            <p><strong>Account Status:</strong> {{ Auth::user()->status }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
