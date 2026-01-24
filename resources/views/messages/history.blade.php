<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Message History') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Message History</h1>
                    <p class="text-gray-600">View all messages sent to you</p>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Messages</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ $stats['total'] }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-yellow-100 rounded-lg">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Unread</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ $stats['unread'] }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Read</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ $stats['read'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="p-4 border-b border-gray-200">
                    <form method="GET" class="flex flex-wrap gap-4">
                        <div class="flex-1 min-w-64">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                   placeholder="Search messages..." 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <select name="type" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Types</option>
                                <option value="announcement" {{ request('type') === 'announcement' ? 'selected' : '' }}>Announcement</option>
                                <option value="fee_reminder" {{ request('type') === 'fee_reminder' ? 'selected' : '' }}>Fee Reminder</option>
                                <option value="schedule_change" {{ request('type') === 'schedule_change' ? 'selected' : '' }}>Schedule Change</option>
                                <option value="general" {{ request('type') === 'general' ? 'selected' : '' }}>General</option>
                            </select>
                        </div>
                        <div>
                            <select name="read_status" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Messages</option>
                                <option value="unread" {{ request('read_status') === 'unread' ? 'selected' : '' }}>Unread</option>
                                <option value="read" {{ request('read_status') === 'read' ? 'selected' : '' }}>Read</option>
                            </select>
                        </div>
                        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md">
                            Filter
                        </button>
                        @if(request()->hasAny(['search', 'type', 'read_status']))
                            <a href="{{ route('messages.history') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-md">
                                Clear
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <!-- Messages List -->
            <div class="bg-white rounded-lg shadow">
                @if($messages->count() > 0)
                    <div class="divide-y divide-gray-200">
                        @foreach($messages as $message)
                            @php
                                $recipient = $message->recipients->first();
                                $isRead = $recipient && $recipient->read_at;
                            @endphp
                            <div class="p-6 hover:bg-gray-50 cursor-pointer message-item {{ !$isRead ? 'bg-blue-50' : '' }}" 
                                 data-message-id="{{ $message->id }}"
                                 onclick="viewMessage({{ $message->id }})">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-3 mb-2">
                                            @if(!$isRead)
                                                <div class="w-2 h-2 bg-blue-600 rounded-full"></div>
                                            @endif
                                            <h3 class="text-lg font-medium text-gray-900 {{ !$isRead ? 'font-semibold' : '' }}">
                                                {{ $message->subject }}
                                            </h3>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($message->type === 'announcement') bg-blue-100 text-blue-800
                                                @elseif($message->type === 'fee_reminder') bg-yellow-100 text-yellow-800
                                                @elseif($message->type === 'schedule_change') bg-orange-100 text-orange-800
                                                @else bg-gray-100 text-gray-800 @endif">
                                                {{ ucfirst(str_replace('_', ' ', $message->type)) }}
                                            </span>
                                        </div>
                                        
                                        <p class="text-gray-600 mb-3 line-clamp-2">
                                            {{ Str::limit($message->content, 150) }}
                                        </p>
                                        
                                        <div class="flex items-center text-sm text-gray-500 space-x-4">
                                            <div class="flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                                </svg>
                                                From {{ $message->sender->name }}
                                            </div>
                                            <div class="flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                {{ $message->created_at->format('M j, Y g:i A') }}
                                            </div>
                                            @if($recipient && $recipient->delivered_at)
                                                <div class="flex items-center">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    Delivered {{ $recipient->delivered_at->format('M j, g:i A') }}
                                                </div>
                                            @endif
                                            @if($isRead)
                                                <div class="flex items-center text-green-600">
                                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                    Read {{ $recipient->read_at->format('M j, g:i A') }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    
                                    <div class="flex-shrink-0 ml-4">
                                        <div class="flex items-center space-x-2">
                                            @if($recipient)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                    @if($recipient->delivery_status === 'delivered' || $recipient->delivery_status === 'read') bg-green-100 text-green-800
                                                    @elseif($recipient->delivery_status === 'sent') bg-blue-100 text-blue-800
                                                    @elseif($recipient->delivery_status === 'pending') bg-yellow-100 text-yellow-800
                                                    @else bg-red-100 text-red-800 @endif">
                                                    {{ ucfirst($recipient->delivery_status) }}
                                                </span>
                                            @endif
                                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $messages->appends(request()->query())->links() }}
                    </div>
                @else
                    <div class="text-center py-12">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No messages</h3>
                        <p class="mt-1 text-sm text-gray-500">You haven't received any messages yet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
    function viewMessage(messageId) {
        // Mark as read
        fetch(`/messages/${messageId}/mark-read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
            },
        });

        // Find message data from the page
        const messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
        if (messageElement) {
            // Remove unread styling
            messageElement.classList.remove('bg-blue-50');
            const unreadDot = messageElement.querySelector('.w-2.h-2.bg-blue-600');
            if (unreadDot) {
                unreadDot.remove();
            }
            
            // Update unread count
            const unreadCount = document.querySelector('.text-2xl.font-semibold.text-gray-900');
            if (unreadCount) {
                const currentCount = parseInt(unreadCount.textContent);
                if (currentCount > 0) {
                    unreadCount.textContent = currentCount - 1;
                }
            }
        }
    }
    </script>

    <style>
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    </style>
</x-app-layout>