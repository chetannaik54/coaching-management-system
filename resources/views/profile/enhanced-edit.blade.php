<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My Profile') }}
            </h2>
            <div class="flex items-center space-x-4">
                <a 
                    href="{{ route('profile.edit', ['enhanced' => false]) }}" 
                    class="text-sm text-gray-600 hover:text-gray-900"
                >
                    {{ __('Use Simple Form') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <!-- Enhanced Profile Form Component -->
                    {!! $profileComponent->render() !!}
                </div>
            </div>

            <!-- Additional Profile Sections -->
            <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Password Update Section -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            {{ __('Update Password') }}
                        </h3>
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <!-- Account Deletion Section -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">
                            {{ __('Delete Account') }}
                        </h3>
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>

            <!-- Quick Actions Section -->
            @if($user->isStudent() || $user->isTeacher())
                <div class="mt-8">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                                {{ __('Quick Actions') }}
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                @if($user->isStudent())
                                    <a 
                                        href="{{ route('student.schedule') }}" 
                                        class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors"
                                    >
                                        <svg class="w-6 h-6 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <div>
                                            <div class="font-medium text-gray-900">{{ __('My Schedule') }}</div>
                                            <div class="text-sm text-gray-600">{{ __('View class timetable') }}</div>
                                        </div>
                                    </a>
                                    
                                    <a 
                                        href="{{ route('student.assignments') }}" 
                                        class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors"
                                    >
                                        <svg class="w-6 h-6 text-green-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <div>
                                            <div class="font-medium text-gray-900">{{ __('Assignments') }}</div>
                                            <div class="text-sm text-gray-600">{{ __('View assignments') }}</div>
                                        </div>
                                    </a>
                                @endif

                                @if($user->isTeacher())
                                    <a 
                                        href="{{ route('teacher.batches') }}" 
                                        class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors"
                                    >
                                        <svg class="w-6 h-6 text-purple-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                        </svg>
                                        <div>
                                            <div class="font-medium text-gray-900">{{ __('My Batches') }}</div>
                                            <div class="text-sm text-gray-600">{{ __('Manage student batches') }}</div>
                                        </div>
                                    </a>
                                    
                                    <a 
                                        href="{{ route('teacher.assignments') }}" 
                                        class="flex items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition-colors"
                                    >
                                        <svg class="w-6 h-6 text-yellow-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        <div>
                                            <div class="font-medium text-gray-900">{{ __('Grade Assignments') }}</div>
                                            <div class="text-sm text-gray-600">{{ __('Review and grade work') }}</div>
                                        </div>
                                    </a>
                                @endif

                                <a 
                                    href="{{ route('profile.emergency-contacts') }}" 
                                    class="flex items-center p-4 bg-red-50 rounded-lg hover:bg-red-100 transition-colors"
                                >
                                    <svg class="w-6 h-6 text-red-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                    </svg>
                                    <div>
                                        <div class="font-medium text-gray-900">{{ __('Emergency Contacts') }}</div>
                                        <div class="text-sm text-gray-600">{{ __('Manage emergency contacts') }}</div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @push('styles')
    <style>
        .profile-form-component {
            max-width: none;
        }
        
        .section-fields {
            background: #fafafa;
        }
        
        .field-group:last-child {
            margin-bottom: 0;
        }
        
        /* Custom styling for form sections */
        .profile-section {
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            overflow: hidden;
        }
        
        .profile-section .section-header {
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .profile-section .section-fields {
            background: white;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .profile-form-component .section-fields {
                padding: 1rem;
            }
            
            .profile-form-component .field-group {
                margin-bottom: 1rem;
            }
        }
    </style>
    @endpush
</x-app-layout>