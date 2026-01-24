<div class="dashboard-calendar-widget bg-white rounded-lg shadow-sm border border-gray-200" style="min-height: 200px;">
    @if($size === 'compact')
        <!-- Compact Calendar Widget -->
        <div class="p-4">
            <!-- Header -->
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Calendar</h3>
                <div class="flex items-center space-x-1">
                    <button wire:click="previousMonth" class="p-1 hover:bg-gray-100 rounded">
                        <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                    </button>
                    <button wire:click="goToCurrentMonth" class="px-2 py-1 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded">
                        {{ $formattedMonth }}
                    </button>
                    <button wire:click="nextMonth" class="p-1 hover:bg-gray-100 rounded">
                        <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mini Calendar Grid -->
            <div class="mb-4">
                <!-- Day Headers -->
                <div class="grid grid-cols-7 gap-1 mb-2">
                    @foreach(['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $day)
                        <div class="text-xs font-medium text-gray-500 text-center py-1">{{ $day }}</div>
                    @endforeach
                </div>

                <!-- Calendar Days -->
                <div class="grid grid-cols-7 gap-1">
                    @foreach($miniCalendarGrid as $week)
                        @foreach($week as $day)
                            <div class="relative text-center py-1 text-xs
                                {{ $day['is_current_month'] ? 'text-gray-900' : 'text-gray-400' }}
                                {{ $day['is_today'] ? 'bg-blue-100 text-blue-900 font-semibold rounded' : '' }}">
                                {{ $day['day'] }}
                                @if($day['has_events'])
                                    <div class="absolute bottom-0 left-1/2 transform -translate-x-1/2 w-1 h-1 bg-blue-500 rounded-full"></div>
                                @endif
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>

            <!-- Today's Events -->
            @if(count($todayEvents) > 0)
                <div class="mb-4">
                    <h4 class="text-sm font-medium text-gray-700 mb-2">Today's Events</h4>
                    <div class="space-y-2">
                        @foreach($todayEvents as $event)
                            <div class="flex items-center space-x-2 p-2 bg-gray-50 rounded-md">
                                <span class="text-sm">{{ $this->getEventTypeIcon($event['event_type']) }}</span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $event['title'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $this->formatEventTime($event) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Upcoming Events -->
            @if(count($upcomingEvents) > 0)
                <div>
                    <h4 class="text-sm font-medium text-gray-700 mb-2">Upcoming Events</h4>
                    <div class="space-y-2">
                        @foreach($upcomingEvents as $event)
                            <div class="flex items-center space-x-2 p-2 hover:bg-gray-50 rounded-md transition-colors">
                                <span class="text-sm">{{ $this->getEventTypeIcon($event['event_type']) }}</span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $event['title'] }}</p>
                                    <p class="text-xs text-gray-500">
                                        @if(isset($event['date']))
                                            {{ $event['date']->format('M j') }} • {{ $this->formatEventTime($event) }}
                                        @else
                                            {{ $this->formatEventTime($event) }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(count($todayEvents) === 0 && count($upcomingEvents) === 0)
                <div class="text-center py-4">
                    <div class="text-gray-400 mb-2">
                        <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <p class="text-sm text-gray-500">No upcoming events</p>
                </div>
            @endif

            <!-- Footer -->
            <div class="mt-4 pt-3 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <a href="{{ route('calendar.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                        View Full Calendar
                    </a>
                    @if($canCreateEvents)
                        <a href="{{ route('calendar.create') }}" class="text-sm text-green-600 hover:text-green-800 font-medium">
                            + Add Event
                        </a>
                    @endif
                </div>
            </div>
        </div>

    @elseif($size === 'medium')
        <!-- Medium Calendar Widget -->
        <div class="p-6">
            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-900">Calendar</h3>
                <div class="flex items-center space-x-2">
                    <button wire:click="previousMonth" class="p-2 hover:bg-gray-100 rounded-md">
                        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                    </button>
                    <button wire:click="goToCurrentMonth" class="px-3 py-2 text-lg font-medium text-gray-700 hover:bg-gray-100 rounded-md">
                        {{ $formattedMonth }}
                    </button>
                    <button wire:click="nextMonth" class="p-2 hover:bg-gray-100 rounded-md">
                        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Mini Calendar -->
                <div>
                    <!-- Day Headers -->
                    <div class="grid grid-cols-7 gap-1 mb-2">
                        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day)
                            <div class="text-sm font-medium text-gray-500 text-center py-2">{{ $day }}</div>
                        @endforeach
                    </div>

                    <!-- Calendar Days -->
                    <div class="grid grid-cols-7 gap-1">
                        @foreach($miniCalendarGrid as $week)
                            @foreach($week as $day)
                                <div class="relative text-center py-2 text-sm border border-gray-100 rounded
                                    {{ $day['is_current_month'] ? 'text-gray-900 hover:bg-gray-50' : 'text-gray-400 bg-gray-50' }}
                                    {{ $day['is_today'] ? 'bg-blue-100 text-blue-900 font-semibold border-blue-300' : '' }}">
                                    {{ $day['day'] }}
                                    @if($day['has_events'])
                                        <div class="absolute bottom-1 left-1/2 transform -translate-x-1/2">
                                            <div class="flex space-x-0.5">
                                                @for($i = 0; $i < min($day['event_count'], 3); $i++)
                                                    <div class="w-1.5 h-1.5 bg-blue-500 rounded-full"></div>
                                                @endfor
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <!-- Events List -->
                <div>
                    <!-- Today's Events -->
                    @if(count($todayEvents) > 0)
                        <div class="mb-6">
                            <h4 class="text-lg font-medium text-gray-900 mb-3">Today's Events</h4>
                            <div class="space-y-3">
                                @foreach($todayEvents as $event)
                                    <div class="flex items-start space-x-3 p-3 bg-blue-50 rounded-lg border border-blue-200">
                                        <span class="text-lg">{{ $this->getEventTypeIcon($event['event_type']) }}</span>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-medium text-gray-900">{{ $event['title'] }}</p>
                                            <p class="text-sm text-gray-600">{{ $this->formatEventTime($event) }}</p>
                                            @if($event['location'])
                                                <p class="text-sm text-gray-500">📍 {{ $event['location'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Upcoming Events -->
                    @if(count($upcomingEvents) > 0)
                        <div>
                            <h4 class="text-lg font-medium text-gray-900 mb-3">Upcoming Events</h4>
                            <div class="space-y-3">
                                @foreach($upcomingEvents as $event)
                                    <div class="flex items-start space-x-3 p-3 hover:bg-gray-50 rounded-lg border border-gray-200 transition-colors">
                                        <span class="text-lg">{{ $this->getEventTypeIcon($event['event_type']) }}</span>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-medium text-gray-900">{{ $event['title'] }}</p>
                                            <p class="text-sm text-gray-600">
                                                @if(isset($event['date']))
                                                    {{ $event['date']->format('M j') }} • {{ $this->formatEventTime($event) }}
                                                @else
                                                    {{ $this->formatEventTime($event) }}
                                                @endif
                                            </p>
                                            @if($event['location'])
                                                <p class="text-sm text-gray-500">📍 {{ $event['location'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(count($todayEvents) === 0 && count($upcomingEvents) === 0)
                        <div class="text-center py-8">
                            <div class="text-gray-400 mb-3">
                                <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <p class="text-gray-500">No upcoming events</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-6 pt-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <a href="{{ route('calendar.index') }}" class="inline-flex items-center text-blue-600 hover:text-blue-800 font-medium">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        View Full Calendar
                    </a>
                    @if($canCreateEvents)
                        <a href="{{ route('calendar.create') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700 transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            Add Event
                        </a>
                    @endif
                </div>
            </div>
        </div>

    @else
        <!-- Upcoming Events Only (List View) -->
        <div class="p-4">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Upcoming Events</h3>
                @if($canCreateEvents)
                    <a href="{{ route('calendar.create') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                        + Add Event
                    </a>
                @endif
            </div>

            @if(count($upcomingEvents) > 0)
                <div class="space-y-3">
                    @foreach($upcomingEvents as $event)
                        <div class="flex items-center space-x-3 p-3 hover:bg-gray-50 rounded-lg border border-gray-200 transition-colors">
                            <div class="flex-shrink-0">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $this->getEventTypeColor($event['event_type']) }}">
                                    {{ $this->getEventTypeIcon($event['event_type']) }}
                                </span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-gray-900 truncate">{{ $event['title'] }}</p>
                                <p class="text-sm text-gray-600">{{ $this->formatEventTime($event) }}</p>
                                @if($event['location'])
                                    <p class="text-sm text-gray-500">📍 {{ $event['location'] }}</p>
                                @endif
                            </div>
                            <div class="flex-shrink-0">
                                <span class="text-xs font-medium px-2 py-1 rounded-full {{ $this->getEventTypeColor($event['event_type']) }}">
                                    {{ ucfirst(str_replace('_', ' ', $event['event_type'])) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-6">
                    <div class="text-gray-400 mb-2">
                        <svg class="w-8 h-8 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <p class="text-sm text-gray-500">No upcoming events</p>
                </div>
            @endif

            <div class="mt-4 pt-3 border-t border-gray-200">
                <a href="{{ route('calendar.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                    View Full Calendar →
                </a>
            </div>
        </div>
    @endif
</div>