<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-4">Welcome to the Education Management System</h3>
                    <p class="mb-4">Your account is set up, but you may need additional permissions to access specific features.</p>
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4 mb-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-yellow-800">
                                    Account Setup Required
                                </h3>
                                <div class="mt-2 text-sm text-yellow-700">
                                    <p>Please contact your administrator to assign you the appropriate role and permissions.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <h4 class="font-medium text-gray-900">Account Information</h4>
                            <dl class="mt-2 text-sm text-gray-600">
                                <div class="flex justify-between py-1">
                                    <dt>Email:</dt>
                                    <dd>{{ Auth::user()->email }}</dd>
                                </div>
                                <div class="flex justify-between py-1">
                                    <dt>Status:</dt>
                                    <dd>
                                        <span class="px-2 py-1 text-xs rounded {{ Auth::user()->isActive() ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ Auth::user()->status }}
                                        </span>
                                    </dd>
                                </div>
                                <div class="flex justify-between py-1">
                                    <dt>Branch:</dt>
                                    <dd>{{ Auth::user()->branch->name ?? 'Not Assigned' }}</dd>
                                </div>
                                <div class="flex justify-between py-1">
                                    <dt>Member Since:</dt>
                                    <dd>{{ Auth::user()->created_at->format('M d, Y') }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="pt-4 border-t">
                            <h4 class="font-medium text-gray-900 mb-2">Available Actions</h4>
                            <div class="space-y-2">
                                <a href="{{ route('profile.edit') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>