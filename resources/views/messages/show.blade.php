@extends('layouts.app')

@section('title', 'Message Details')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center">
            <a href="{{ route('messages.index') }}" class="text-gray-600 hover:text-gray-900 mr-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $message->subject }}</h1>
                <p class="text-gray-600">Message Details and Delivery Status</p>
            </div>
        </div>
        <div class="flex space-x-3">
            @if($message->isDraft())
                <a href="{{ route('messages.edit', $message) }}" 
                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                    Edit Message
                </a>
                <form method="POST" action="{{ route('messages.send', $message) }}" class="inline">
                    @csrf
                    <button type="submit" 
                            class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"
                            onclick="return confirm('Are you sure you want to send this message?')">
                        Send Now
                    </button>
                </form>
            @endif
            
            @if($message->isSent())
                <a href="{{ route('messages.tracking', $message) }}" 
                   class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg">
                    View Tracking
                </a>
            @endif
            
            @if($message->isSent() && $message->failed_count > 0)
                <form method="POST" action="{{ route('messages.retry', $message) }}" class="inline">
                    @csrf
                    <button type="submit" 
                            class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg"
                            onclick="return confirm('Retry failed deliveries?')">
                        Retry Failed
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Message Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Message Details Card -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Message Content</h2>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                            @if($message->status === 'sent') bg-green-100 text-green-800
                            @elseif($message->status === 'draft') bg-gray-100 text-gray-800
                            @elseif($message->status === 'scheduled') bg-yellow-100 text-yellow-800
                            @else bg-red-100 text-red-800 @endif">
                            {{ ucfirst($message->status) }}
                        </span>
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                            <p class="text-gray-900">{{ $message->subject }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Content</label>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <p class="text-gray-900 whitespace-pre-wrap">{{ $message->content }}</p>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @if($message->type === 'announcement') bg-blue-100 text-blue-800
                                    @elseif($message->type === 'fee_reminder') bg-yellow-100 text-yellow-800
                                    @elseif($message->type === 'schedule_change') bg-orange-100 text-orange-800
                                    @else bg-gray-100 text-gray-800 @endif">
                                    {{ ucfirst(str_replace('_', ' ', $message->type)) }}
                                </span>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Method</label>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    {{ ucfirst($message->delivery_method) }}
                                </span>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Target</label>
                            <p class="text-gray-900">{{ $message->target_description }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery History -->
            @if($message->isSent())
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Delivery History</h2>
                        
                        <!-- Delivery Timeline -->
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-900">Message Created</p>
                                    <p class="text-sm text-gray-500">{{ $message->created_at->format('M j, Y g:i A') }}</p>
                                </div>
                            </div>
                            
                            @if($message->sent_at)
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                            <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-900">Message Sent</p>
                                        <p class="text-sm text-gray-500">{{ $message->sent_at->format('M j, Y g:i A') }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- Recipients List -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Recipients</h2>
                        <div class="flex space-x-2">
                            <select id="statusFilter" class="text-sm border border-gray-300 rounded-md px-3 py-1">
                                <option value="">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="sent">Sent</option>
                                <option value="delivered">Delivered</option>
                                <option value="failed">Failed</option>
                                <option value="read">Read</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Recipient
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Contact
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Delivered At
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Read At
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200" id="recipientsTable">
                                @foreach($message->recipients as $recipient)
                                    <tr class="recipient-row" data-status="{{ $recipient->delivery_status }}">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="flex-shrink-0 h-8 w-8">
                                                    <div class="h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center">
                                                        <span class="text-sm font-medium text-gray-600">
                                                            {{ substr($recipient->user->name, 0, 1) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="ml-4">
                                                    <div class="text-sm font-medium text-gray-900">
                                                        {{ $recipient->user->name }}
                                                    </div>
                                                    <div class="text-sm text-gray-500">
                                                        {{ ucfirst($recipient->recipient_type) }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">{{ $recipient->contact_address }}</div>
                                            <div class="text-sm text-gray-500">{{ ucfirst($recipient->contact_method) }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($recipient->delivery_status === 'delivered' || $recipient->delivery_status === 'read') bg-green-100 text-green-800
                                                @elseif($recipient->delivery_status === 'sent') bg-blue-100 text-blue-800
                                                @elseif($recipient->delivery_status === 'pending') bg-yellow-100 text-yellow-800
                                                @else bg-red-100 text-red-800 @endif">
                                                {{ ucfirst($recipient->delivery_status) }}
                                            </span>
                                            @if($recipient->retry_count > 0)
                                                <div class="text-xs text-gray-500 mt-1">
                                                    Retries: {{ $recipient->retry_count }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $recipient->delivered_at ? $recipient->delivered_at->format('M j, g:i A') : '-' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $recipient->read_at ? $recipient->read_at->format('M j, g:i A') : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Delivery Statistics -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Delivery Statistics</h3>
                    
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Total Recipients</span>
                            <span class="text-sm font-semibold text-gray-900">{{ $deliveryStats['total'] }}</span>
                        </div>
                        
                        @if($message->isSent())
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Pending</span>
                                <span class="text-sm font-semibold text-yellow-600">{{ $deliveryStats['pending'] }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Sent</span>
                                <span class="text-sm font-semibold text-blue-600">{{ $deliveryStats['sent'] }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Delivered</span>
                                <span class="text-sm font-semibold text-green-600">{{ $deliveryStats['delivered'] }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Failed</span>
                                <span class="text-sm font-semibold text-red-600">{{ $deliveryStats['failed'] }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Read</span>
                                <span class="text-sm font-semibold text-purple-600">{{ $deliveryStats['read'] }}</span>
                            </div>
                            
                            <div class="border-t pt-4">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium text-gray-900">Success Rate</span>
                                    <span class="text-sm font-bold text-green-600">{{ $message->delivery_success_rate }}%</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Message Info -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Message Information</h3>
                    
                    <div class="space-y-3">
                        <div>
                            <span class="text-sm text-gray-600">Sender</span>
                            <p class="text-sm font-medium text-gray-900">{{ $message->sender->name }}</p>
                        </div>
                        
                        <div>
                            <span class="text-sm text-gray-600">Created</span>
                            <p class="text-sm font-medium text-gray-900">{{ $message->created_at->format('M j, Y g:i A') }}</p>
                        </div>
                        
                        @if($message->sent_at)
                            <div>
                                <span class="text-sm text-gray-600">Sent</span>
                                <p class="text-sm font-medium text-gray-900">{{ $message->sent_at->format('M j, Y g:i A') }}</p>
                            </div>
                        @endif
                        
                        @if($message->scheduled_at)
                            <div>
                                <span class="text-sm text-gray-600">Scheduled</span>
                                <p class="text-sm font-medium text-gray-900">{{ $message->scheduled_at->format('M j, Y g:i A') }}</p>
                            </div>
                        @endif
                        
                        <div>
                            <span class="text-sm text-gray-600">Last Updated</span>
                            <p class="text-sm font-medium text-gray-900">{{ $message->updated_at->format('M j, Y g:i A') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error Details -->
            @if($message->isFailed() && $message->delivery_errors)
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Error Details</h3>
                        
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                            <div class="text-sm text-red-800">
                                @foreach($message->delivery_errors as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const statusFilter = document.getElementById('statusFilter');
    const recipientRows = document.querySelectorAll('.recipient-row');
    
    statusFilter.addEventListener('change', function() {
        const selectedStatus = this.value;
        
        recipientRows.forEach(row => {
            if (selectedStatus === '' || row.dataset.status === selectedStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});
</script>
@endsection