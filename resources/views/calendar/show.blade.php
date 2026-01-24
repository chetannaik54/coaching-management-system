<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $event->title }}
            </h2>
            @if($canModify)
                <div class="flex space-x-2">
                    <a href="{{ route('calendar.edit', $event->id) }}" 
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Edit
                    </a>
                    <form method="POST" action="{{ route('calendar.destroy', $event->id) }}" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                            onclick="return confirm('Are you sure you want to delete this event?')"
                            class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:bg-red-700 active:bg-red-900 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Delete
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <!-- Event Details -->
                        <div class="space-y-6">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Event Details</h3>
                                
                                @if($event->description)
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Description</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $event->description }}</p>
                                </div>
                                @endif

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Date & Time</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        @if($event->is_all_day)
                                            {{ $event->start_date->format('F j, Y') }} (All Day)
                                        @else
                                            {{ $event->start_date->format('F j, Y g:i A') }} - 
                                            {{ $event->end_date->format('F j, Y g:i A') }}
                                        @endif
                                    </p>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Event Type</label>
                                    <span class="mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        {{ ucfirst(str_replace('_', ' ', $event->event_type)) }}
                                    </span>
                                </div>

                                @if($event->location)
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Location</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $event->location }}</p>
                                </div>
                                @endif

                                @if($event->batch)
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Batch</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $event->batch->name }}</p>
                                </div>
                                @endif

                                @if($event->color)
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Color</label>
                                    <div class="mt-1 flex items-center">
                                        <div class="w-6 h-6 rounded border border-gray-300" style="background-color: {{ $event->color }}"></div>
                                        <span class="ml-2 text-sm text-gray-900">{{ $event->color }}</span>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Event Meta -->
                        <div class="space-y-6">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Event Information</h3>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Created By</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $event->user->name ?? 'Unknown' }}</p>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Created At</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $event->created_at->format('F j, Y g:i A') }}</p>
                                </div>

                                @if($event->updated_at && $event->updated_at != $event->created_at)
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Last Updated</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $event->updated_at->format('F j, Y g:i A') }}</p>
                                </div>
                                @endif

                                <!-- Event Status -->
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700">Status</label>
                                    <span class="mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                        @if($event->isPast()) bg-gray-100 text-gray-800
                                        @elseif($event->isToday()) bg-green-100 text-green-800
                                        @else bg-blue-100 text-blue-800
                                        @endif">
                                        @if($event->isPast())
                                            Past Event
                                        @elseif($event->isToday())
                                            Today
                                        @else
                                            Upcoming
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <div class="flex justify-between items-center">
                            <a href="{{ route('calendar.index') }}" 
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 focus:bg-gray-400 active:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                ← Back to Calendar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>