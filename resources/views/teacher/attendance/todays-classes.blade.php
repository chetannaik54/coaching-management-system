<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Mark Attendance') }}
                </h2>
                <p class="text-sm text-gray-600 mt-1">
                    Today's Classes - {{ $today->format('l, M d, Y') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-12xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            @if($todaysClasses->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($todaysClasses as $class)
                        <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-4 text-white">
                                <h3 class="text-lg font-semibold">{{ $class->name }}</h3>
                                <p class="text-sm text-blue-100">{{ $class->subject }}</p>
                            </div>
                            
                            <div class="p-6 space-y-4">
                                <!-- Time -->
                                <div class="flex items-center space-x-3">
                                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-sm text-gray-600">Time</p>
                                        <p class="font-medium text-gray-900">{{ $class->start_time->format('H:i') }} - {{ $class->end_time->format('H:i') }}</p>
                                    </div>
                                </div>

                                <!-- Room -->
                                @if($class->room)
                                    <div class="flex items-center space-x-3">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                        <div>
                                            <p class="text-sm text-gray-600">Room</p>
                                            <p class="font-medium text-gray-900">{{ $class->room }}</p>
                                        </div>
                                    </div>
                                @endif

                                <!-- Students -->
                                <div class="flex items-center space-x-3">
                                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                    </svg>
                                    <div>
                                        <p class="text-sm text-gray-600">Students</p>
                                        <p class="font-medium text-gray-900">{{ $class->activeStudents()->count() }} enrolled</p>
                                    </div>
                                </div>

                                <!-- Attendance Status -->
                                <div class="pt-2 border-t border-gray-200">
                                    @if($class->attendances->count() > 0)
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                            ✓ Marked Today
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                            ⚠ Not Marked
                                        </span>
                                    @endif
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex gap-2 pt-4">
                                    <a href="{{ route('teacher.attendance.mark', $class->id) }}" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-center font-medium">
                                        {{ $class->attendances->count() > 0 ? 'Edit' : 'Mark' }} Attendance
                                    </a>
                                    <a href="{{ route('teacher.attendance.history', $class->id) }}" class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-center font-medium">
                                        History
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white rounded-lg shadow p-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No classes today</h3>
                    <p class="mt-1 text-sm text-gray-500">You don't have any scheduled classes for today.</p>
                    <div class="mt-6">
                        <a href="{{ route('teacher.schedule') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                            View Schedule
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
