<div class="calendar-enhanced bg-white rounded-lg shadow-md" style="position: relative;">
    <!-- Top Bar with Filters and Create Button -->
    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between p-6 border-b border-gray-200 space-y-4 lg:space-y-0">
        <div class="flex items-center space-x-4">
            <h2 class="text-xl font-semibold text-gray-800">{{ $formattedMonth }}</h2>
            
            <!-- Event Filters -->
            <div class="flex items-center space-x-2">
                <span class="text-sm text-gray-600">Filter:</span>
                <div class="flex flex-wrap gap-1">
                    @foreach($availableFilters as $filterKey => $filterLabel)
                        <button 
                            wire:click="setEventFilter('{{ $filterKey }}')"
                            class="px-3 py-1 text-xs font-medium rounded-full transition-colors duration-200
                                   {{ $eventFilter === $filterKey 
                                      ? 'bg-blue-100 text-blue-800 border border-blue-200' 
                                      : 'bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-200' }}"
                        >
                            {{ $filterLabel }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
        
        <div class="flex items-center space-x-3">
            <!-- Navigation Controls -->
            <div class="flex items-center space-x-2">
                <button 
                    wire:click="previousMonth"
                    class="p-2 rounded-md hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    title="Previous Month"
                >
                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                </button>
                
                <button 
                    wire:click="goToCurrentMonth"
                    class="px-3 py-1 text-sm font-medium text-blue-600 hover:text-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md"
                    title="Go to Current Month"
                >
                    Today
                </button>
                
                <button 
                    wire:click="nextMonth"
                    class="p-2 rounded-md hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    title="Next Month"
                >
                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </button>
            </div>

            <!-- Create Event Button -->
            @if($canCreateEvents)
                <button 
                    type="button"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 shadow-sm"
                    onclick="window.location.href='{{ route('calendar.create') }}'"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Create Event
                </button>
            @endif
        </div>
    </div>

    <!-- Main Calendar Layout -->
    <div class="flex flex-col xl:flex-row">
        <!-- Calendar Grid Section -->
        <div class="flex-1 p-6">
            <!-- Color Legend -->
            <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                <h4 class="text-sm font-medium text-gray-700 mb-2">Event Types</h4>
                <div class="flex flex-wrap gap-3 text-xs">
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                        <span class="text-gray-600">Classes</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 rounded-full bg-red-500"></div>
                        <span class="text-gray-600">Exams</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                        <span class="text-gray-600">Assignments</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 rounded-full bg-green-500"></div>
                        <span class="text-gray-600">Events</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 rounded-full bg-purple-500"></div>
                        <span class="text-gray-600">Holidays</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <div class="w-3 h-3 rounded-full bg-indigo-500"></div>
                        <span class="text-gray-600">Meetings</span>
                    </div>
                </div>
            </div>

            <!-- Calendar Grid -->
            <div class="calendar-grid">
                <!-- Day Headers -->
                <div class="grid grid-cols-7 gap-1 mb-2">
                    @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day)
                        <div class="p-3 text-center text-sm font-medium text-gray-500 uppercase">
                            {{ $day }}
                        </div>
                    @endforeach
                </div>

                <!-- Calendar Days -->
                <div class="grid grid-cols-7 gap-1">
                    @foreach($calendarGrid as $week)
                        @foreach($week as $day)
                            <div 
                                class="calendar-day relative min-h-[100px] p-2 border border-gray-200 rounded-md cursor-pointer transition-all duration-200 hover:shadow-md
                                       {{ $day['is_current_month'] ? 'bg-white hover:bg-gray-50' : 'bg-gray-50 text-gray-400' }}
                                       {{ $day['is_today'] ? 'ring-2 ring-blue-500 bg-blue-50' : '' }}
                                       {{ $day['is_selected'] ? 'ring-2 ring-green-500 bg-green-50' : '' }}"
                                wire:click="selectDate('{{ $day['date']->format('Y-m-d') }}')"
                                style="transform: translateY(0); transition: transform 0.2s, box-shadow 0.2s;"
                                onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 8px rgba(0, 0, 0, 0.1)';"
                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='';"
                            >
                                <!-- Day Number -->
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-sm font-medium {{ $day['is_today'] ? 'text-blue-700' : ($day['is_current_month'] ? 'text-gray-900' : 'text-gray-400') }}">
                                        {{ $day['day'] }}
                                    </span>
                                    
                                    @if($day['has_events'])
                                        <span class="inline-flex items-center justify-center w-5 h-5 text-xs font-bold text-white bg-red-500 rounded-full">
                                            {{ $day['event_count'] }}
                                        </span>
                                    @endif
                                </div>

                                <!-- Event Chips -->
                                @if($day['has_events'])
                                    <div class="space-y-1">
                                        @foreach(array_slice($day['events'], 0, 3) as $event)
                                            <div class="flex items-center">
                                                <div class="w-2 h-2 rounded-full {{ $this->getEventTypeColor($event['event_type'] ?? 'event') }} mr-1 flex-shrink-0"></div>
                                                <span class="text-xs text-gray-700 truncate">
                                                    {{ Str::limit($event['title'] ?? 'Event', 12) }}
                                                </span>
                                            </div>
                                        @endforeach
                                        
                                        @if($day['event_count'] > 3)
                                            <div class="text-xs text-blue-600 font-medium">
                                                +{{ $day['event_count'] - 3 }} more
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="xl:w-80 border-t xl:border-t-0 xl:border-l border-gray-200 bg-gray-50">
            <!-- Selected Date Agenda -->
            @if($selectedDate)
                <div class="p-6 border-b border-gray-200 bg-white">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">
                        {{ \Carbon\Carbon::parse($selectedDate)->format('F j, Y') }}
                    </h3>
                    
                    @if(count($selectedDateEvents) > 0)
                        <div class="space-y-3 max-h-64 overflow-y-auto">
                            @foreach($selectedDateEvents as $event)
                                <div class="border border-gray-200 rounded-lg p-3 hover:bg-gray-50 transition-colors duration-200">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center mb-1">
                                                <div class="w-3 h-3 rounded-full {{ $this->getEventTypeColor($event['event_type'] ?? 'event') }} mr-2"></div>
                                                <h4 class="text-sm font-semibold text-gray-900">{{ $event['title'] ?? 'Untitled Event' }}</h4>
                                            </div>
                                            
                                            <div class="flex items-center text-xs text-gray-500">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                {{ \Carbon\Carbon::parse($event['start_date'])->format('g:i A') }}
                                                @if($event['start_date'] !== $event['end_date'])
                                                    - {{ \Carbon\Carbon::parse($event['end_date'])->format('g:i A') }}
                                                @endif
                                            </div>
                                            
                                            @if(!empty($event['location']))
                                                <div class="flex items-center text-xs text-gray-500 mt-1">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                    </svg>
                                                    {{ $event['location'] }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <p class="text-sm text-gray-500">No events scheduled</p>
                            @if($canCreateEvents)
                                <button 
                                    onclick="window.location.href='{{ route('calendar.create') }}'"
                                    class="mt-2 text-xs text-blue-600 hover:text-blue-800"
                                >
                                    Create an event
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <!-- Upcoming Events -->
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Upcoming Events</h3>
                
                @if($upcomingEvents->count() > 0)
                    <div class="space-y-3">
                        @foreach($upcomingEvents as $event)
                            <div class="border border-gray-200 rounded-lg p-3 hover:bg-white transition-colors duration-200">
                                <div class="flex items-start space-x-3">
                                    <div class="flex-shrink-0">
                                        <div class="w-3 h-3 rounded-full {{ $this->getEventTypeColor($event->event_type ?? 'event') }}"></div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-medium text-gray-900 truncate">{{ $event->title }}</h4>
                                        <div class="flex items-center text-xs text-gray-500 mt-1">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            {{ \Carbon\Carbon::parse($event->start_date)->format('M j, g:i A') }}
                                        </div>
                                        @if($event->location)
                                            <div class="flex items-center text-xs text-gray-500 mt-1">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                                </svg>
                                                {{ Str::limit($event->location, 20) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    
                    <div class="mt-4 text-center">
                        <a href="{{ route('calendar.index') }}" class="text-sm text-blue-600 hover:text-blue-800">
                            View all events →
                        </a>
                    </div>
                @else
                    <div class="text-center py-6">
                        <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <p class="text-sm text-gray-500 mb-2">No upcoming events</p>
                        @if($canCreateEvents)
                            <button 
                                onclick="window.location.href='{{ route('calendar.create') }}'"
                                class="text-xs text-blue-600 hover:text-blue-800"
                            >
                                Create your first event
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Loading State -->
    <div wire:loading class="absolute inset-0 bg-white bg-opacity-75 flex items-center justify-center rounded-lg">
        <div class="flex items-center space-x-2">
            <svg class="animate-spin h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-sm text-gray-600">Loading...</span>
        </div>
    </div>

    <!-- Mobile Responsive Styles -->
    <style>
        @media (max-width: 640px) {
            .calendar-day {
                min-height: 80px;
                font-size: 0.75rem;
                padding: 0.5rem;
            }
            
            .calendar-enhanced {
                margin: 0;
            }
            
            .xl\:w-80 {
                width: 100%;
            }
        }
        
        @media (max-width: 1024px) {
            .xl\:flex-row {
                flex-direction: column;
            }
            
            .xl\:border-l {
                border-left: none;
                border-top: 1px solid #e5e7eb;
            }
        }
    </style>
</div>