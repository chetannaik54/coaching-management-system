<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Leaderboard & Gamification') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Your Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm opacity-90">Your Rank</p>
                        <p class="text-3xl font-bold">#5</p>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm opacity-90">Total Points</p>
                        <p class="text-3xl font-bold">2,450</p>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm opacity-90">Avg Score</p>
                        <p class="text-3xl font-bold">87%</p>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <p class="text-sm opacity-90">Attendance</p>
                        <p class="text-3xl font-bold">95%</p>
                    </div>
                </div>
            </div>

            <!-- Batch Selection -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Batch</label>
                    <select class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option>All Batches</option>
                        <option>Math 101</option>
                        <option>English 201</option>
                    </select>
                </div>
            </div>

            <!-- Leaderboard Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Top Performers</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rank</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Points</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Avg Score</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Assignments</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tests</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr class="bg-blue-50">
                                    <td class="px-6 py-4 text-sm font-bold text-blue-600">#1</td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">Alice Johnson 👑</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">3,200</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">92%</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">15/15</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">8/8</td>
                                </tr>
                                <tr>
                                    <td class="px-6 py-4 text-sm font-bold text-gray-600">#2</td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">Bob Smith 🥈</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">2,950</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">89%</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">14/15</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">8/8</td>
                                </tr>
                                <tr>
                                    <td class="px-6 py-4 text-sm font-bold text-gray-600">#3</td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">Carol White 🥉</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">2,750</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">88%</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">14/15</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">7/8</td>
                                </tr>
                                <tr class="bg-yellow-50">
                                    <td class="px-6 py-4 text-sm font-bold text-yellow-600">#5</td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">You</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">2,450</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">87%</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">13/15</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">7/8</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Achievements -->
            <div class="mt-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Achievements</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 text-center">
                        <div class="text-3xl mb-2">🎯</div>
                        <p class="text-xs font-medium text-gray-900">Perfect Score</p>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 text-center">
                        <div class="text-3xl mb-2">🔥</div>
                        <p class="text-xs font-medium text-gray-900">7-Day Streak</p>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 text-center opacity-50">
                        <div class="text-3xl mb-2">⭐</div>
                        <p class="text-xs font-medium text-gray-900">Top 10</p>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4 text-center opacity-50">
                        <div class="text-3xl mb-2">🏅</div>
                        <p class="text-xs font-medium text-gray-900">100% Attendance</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
