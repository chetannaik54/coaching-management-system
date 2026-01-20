<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Support / Helpdesk') }}</h2>
            <a href="#" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                Create Ticket
            </a>
        </div>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600">Open Tickets</p>
                        <p class="text-2xl font-bold text-blue-600">3</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600">In Progress</p>
                        <p class="text-2xl font-bold text-yellow-600">1</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600">Resolved</p>
                        <p class="text-2xl font-bold text-green-600">12</p>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm text-gray-600">Avg Response Time</p>
                        <p class="text-2xl font-bold text-purple-600">2h</p>
                    </div>
                </div>
            </div>

            <!-- Tickets List -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-4 flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-900">My Tickets</h3>
                        <select class="px-3 py-2 border border-gray-300 rounded-md text-sm">
                            <option value="">All Status</option>
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                        </select>
                    </div>

                    <div class="space-y-4">
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <h4 class="font-semibold text-gray-900">TKT-001</h4>
                                    <p class="text-sm text-gray-600">Cannot access course materials</p>
                                </div>
                                <span class="px-3 py-1 bg-red-100 text-red-800 text-xs font-medium rounded-full">Urgent</span>
                            </div>
                            <div class="flex justify-between items-center text-sm text-gray-600">
                                <span>Technical • Created 2 hours ago</span>
                                <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded">In Progress</span>
                            </div>
                        </div>

                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <h4 class="font-semibold text-gray-900">TKT-002</h4>
                                    <p class="text-sm text-gray-600">Question about assignment deadline</p>
                                </div>
                                <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded-full">Medium</span>
                            </div>
                            <div class="flex justify-between items-center text-sm text-gray-600">
                                <span>Academic • Created 1 day ago</span>
                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded">Resolved</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
