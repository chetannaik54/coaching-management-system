<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Referral & Offers') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Referral Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm opacity-90">Your Referral Code</p>
                        <p class="text-2xl font-bold font-mono">REF-ABC123</p>
                        <button class="mt-2 text-sm bg-white bg-opacity-20 px-3 py-1 rounded hover:bg-opacity-30">Copy</button>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm opacity-90">Successful Referrals</p>
                        <p class="text-3xl font-bold">5</p>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm opacity-90">Referral Bonus Earned</p>
                        <p class="text-3xl font-bold">₹2,500</p>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="border-b border-gray-200">
                    <div class="flex">
                        <button class="px-6 py-3 text-sm font-medium text-blue-600 border-b-2 border-blue-600">Referrals</button>
                        <button class="px-6 py-3 text-sm font-medium text-gray-600 hover:text-gray-900">Active Offers</button>
                    </div>
                </div>

                <!-- Referrals Tab -->
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">My Referrals</h3>
                    <div class="space-y-4">
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-semibold text-gray-900">John Doe</h4>
                                    <p class="text-sm text-gray-600">john@example.com</p>
                                </div>
                                <span class="px-3 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full">Converted</span>
                            </div>
                            <div class="mt-2 text-sm text-gray-600">
                                <p>Bonus Earned: <span class="font-semibold text-green-600">₹500</span></p>
                                <p>Referred: Jan 15, 2026</p>
                            </div>
                        </div>

                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-semibold text-gray-900">Jane Smith</h4>
                                    <p class="text-sm text-gray-600">jane@example.com</p>
                                </div>
                                <span class="px-3 py-1 bg-yellow-100 text-yellow-800 text-xs font-medium rounded-full">Pending</span>
                            </div>
                            <div class="mt-2 text-sm text-gray-600">
                                <p>Expires: Feb 15, 2026</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active Offers -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Active Offers</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="border-2 border-blue-200 rounded-lg p-6 bg-blue-50">
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="font-semibold text-gray-900">20% Discount</h4>
                                <span class="text-2xl">🎉</span>
                            </div>
                            <p class="text-sm text-gray-600 mb-4">Get 20% off on any course enrollment</p>
                            <div class="bg-white p-3 rounded mb-4 font-mono text-sm text-center">SAVE20</div>
                            <div class="text-xs text-gray-600 mb-3">Valid until: Feb 28, 2026</div>
                            <button class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">Copy Code</button>
                        </div>

                        <div class="border-2 border-green-200 rounded-lg p-6 bg-green-50">
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="font-semibold text-gray-900">₹500 Cashback</h4>
                                <span class="text-2xl">💰</span>
                            </div>
                            <p class="text-sm text-gray-600 mb-4">Cashback on your next purchase</p>
                            <div class="bg-white p-3 rounded mb-4 font-mono text-sm text-center">CASH500</div>
                            <div class="text-xs text-gray-600 mb-3">Valid until: Jan 31, 2026</div>
                            <button class="w-full px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 text-sm">Copy Code</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
