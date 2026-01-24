@extends('layouts.app')

@section('title', 'System Setup Wizard')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 py-8">
    <div class="container mx-auto px-4">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-900 mb-2">Welcome to Education Management System</h1>
            <p class="text-xl text-gray-600">Let's get your system set up in just a few steps</p>
        </div>

        <!-- Progress Indicator -->
        <div class="max-w-4xl mx-auto mb-8">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $onboardingStatus['step1_complete'] ? 'bg-green-500 text-white' : 'bg-blue-500 text-white' }}">
                        @if($onboardingStatus['step1_complete'])
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        @else
                            1
                        @endif
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-700">Branch Setup</span>
                </div>
                
                <div class="flex-1 h-1 mx-4 {{ $onboardingStatus['step1_complete'] ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $onboardingStatus['step2_complete'] ? 'bg-green-500 text-white' : ($onboardingStatus['step1_complete'] ? 'bg-blue-500 text-white' : 'bg-gray-300 text-gray-600') }}">
                        @if($onboardingStatus['step2_complete'])
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        @else
                            2
                        @endif
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-700">User Setup</span>
                </div>
                
                <div class="flex-1 h-1 mx-4 {{ $onboardingStatus['step2_complete'] ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $onboardingStatus['step3_complete'] ? 'bg-green-500 text-white' : ($onboardingStatus['step2_complete'] ? 'bg-blue-500 text-white' : 'bg-gray-300 text-gray-600') }}">
                        @if($onboardingStatus['step3_complete'])
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        @else
                            3
                        @endif
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-700">Data Import</span>
                </div>
                
                <div class="flex-1 h-1 mx-4 {{ $onboardingStatus['step3_complete'] ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $onboardingStatus['step4_complete'] ? 'bg-green-500 text-white' : ($onboardingStatus['step3_complete'] ? 'bg-blue-500 text-white' : 'bg-gray-300 text-gray-600') }}">
                        @if($onboardingStatus['step4_complete'])
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        @else
                            4
                        @endif
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-700">Complete</span>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-8">
                @if($onboardingStatus['step4_complete'])
                    <!-- Already completed -->
                    <div class="text-center">
                        <div class="w-16 h-16 mx-auto mb-4 bg-green-100 rounded-full flex items-center justify-center">
                            <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900 mb-2">Setup Complete!</h2>
                        <p class="text-gray-600 mb-6">Your system is ready to use. You can access all features from the dashboard.</p>
                        <a href="{{ route('dashboard') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition-colors">
                            Go to Dashboard
                        </a>
                    </div>
                @else
                    <!-- Setup needed -->
                    <div class="text-center mb-8">
                        <div class="w-16 h-16 mx-auto mb-4 bg-blue-100 rounded-full flex items-center justify-center">
                            <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900 mb-2">Let's Set Up Your System</h2>
                        <p class="text-gray-600">We'll guide you through the essential setup steps to get your education management system ready.</p>
                    </div>

                    <!-- Setup Options -->
                    <div class="space-y-4">
                        @if(!$onboardingStatus['step1_complete'])
                            <div class="border border-blue-200 rounded-lg p-4 bg-blue-50">
                                <h3 class="font-semibold text-blue-900 mb-2">Step 1: Branch Configuration</h3>
                                <p class="text-blue-800 text-sm mb-3">Set up your branch information and basic configuration.</p>
                                <a href="{{ route('onboarding.step1') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition-colors">
                                    Start Setup
                                </a>
                            </div>
                        @elseif(!$onboardingStatus['step2_complete'])
                            <div class="border border-blue-200 rounded-lg p-4 bg-blue-50">
                                <h3 class="font-semibold text-blue-900 mb-2">Step 2: User Setup</h3>
                                <p class="text-blue-800 text-sm mb-3">Add teachers and administrators to your system.</p>
                                <a href="{{ route('onboarding.step2') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition-colors">
                                    Continue Setup
                                </a>
                            </div>
                        @elseif(!$onboardingStatus['step3_complete'])
                            <div class="border border-blue-200 rounded-lg p-4 bg-blue-50">
                                <h3 class="font-semibold text-blue-900 mb-2">Step 3: Data Import</h3>
                                <p class="text-blue-800 text-sm mb-3">Import your existing data or set up manually.</p>
                                <a href="{{ route('onboarding.step3') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition-colors">
                                    Continue Setup
                                </a>
                            </div>
                        @else
                            <div class="border border-blue-200 rounded-lg p-4 bg-blue-50">
                                <h3 class="font-semibold text-blue-900 mb-2">Step 4: Final Configuration</h3>
                                <p class="text-blue-800 text-sm mb-3">Complete your setup and configure final preferences.</p>
                                <a href="{{ route('onboarding.step4') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition-colors">
                                    Complete Setup
                                </a>
                            </div>
                        @endif

                        <!-- Quick Actions -->
                        <div class="border-t pt-4 mt-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h4 class="font-medium text-gray-900">Need help?</h4>
                                    <p class="text-sm text-gray-600">Check our documentation or contact support</p>
                                </div>
                                <div class="space-x-2">
                                    <a href="#" class="text-blue-600 hover:text-blue-700 text-sm">Documentation</a>
                                    <span class="text-gray-300">|</span>
                                    <a href="{{ route('onboarding.skip') }}" class="text-gray-600 hover:text-gray-700 text-sm">Skip Setup</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection