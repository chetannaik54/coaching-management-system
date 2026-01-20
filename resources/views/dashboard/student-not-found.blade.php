<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Student Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="bg-red-50 border border-red-200 rounded-md p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800">
                                    Student Record Not Found
                                </h3>
                                <div class="mt-2 text-sm text-red-700">
                                    <p>We couldn't find a student record associated with your account email ({{ Auth::user()->email }}).</p>
                                    <p class="mt-2">Please contact your administrator to:</p>
                                    <ul class="list-disc list-inside mt-1">
                                        <li>Create your student record</li>
                                        <li>Ensure your email matches your student record</li>
                                        <li>Verify your account permissions</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6">
                        <h4 class="font-medium text-gray-900 mb-2">Account Information</h4>
                        <dl class="text-sm text-gray-600">
                            <div class="flex justify-between py-1">
                                <dt>Email:</dt>
                                <dd>{{ Auth::user()->email }}</dd>
                            </div>
                            <div class="flex justify-between py-1">
                                <dt>Role:</dt>
                                <dd>{{ Auth::user()->getRoleNames()->first() ?? 'No Role' }}</dd>
                            </div>
                            <div class="flex justify-between py-1">
                                <dt>Branch:</dt>
                                <dd>{{ Auth::user()->branch->name ?? 'Not Assigned' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-6 pt-4 border-t">
                        <a href="{{ route('profile.edit') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Edit Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>