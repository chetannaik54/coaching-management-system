@extends('layouts.app')

@section('title', 'Message Tracking')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center">
            <a href="{{ route('messages.show', $message) }}" class="text-gray-600 hover:text-gray-900 mr-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Message Tracking</h1>
                <p class="text-gray-600">{{ $message->subject }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Delivery Timeline -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-6">Delivery Timeline</h2>
                    
                    <div class="flow-root">
                        <ul class="-mb-8">
                            @foreach($timeline as $index => $event)
                                <li>
                                    <div class="relative pb-8">
                                        @if($index < count($timeline) - 1)
                                            <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                                        @endif
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full flex items-center justify-center ring-8 ring-white
                                                    @if($event['color'] === 'blue') bg-blue-500
                                                    @elseif($event['color'] === 'green') bg-green-500
                                                    @elseif($event['color'] === 'purple') bg-purple-500
                                                    @else bg-gray-500 @endif">
                                                    @if($event['icon'] === 'create')
                                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                                        </svg>
                                                    @elseif($event['icon'] === 'send')
                                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                                                        </svg>
                                                    @elseif($event['icon'] === 'delivered')
                                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                        </svg>
                                                    @elseif($event['icon'] === 'read')
                                                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                                <div>
                                                    <p class="text-sm font-medium text-gray-900">{{ $event['event'] }}</p>
                                                    <p class="text-sm text-gray-500">{{ $event['description'] }}</p>
                                                </div>
                                                <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                                    <time datetime="{{ $event['timestamp']->toISOString() }}">
                                                        {{ $event['timestamp']->format('M j, Y') }}<br>
                                                        {{ $event['timestamp']->format('g:i A') }}
                                                    </time>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Detailed Recipient Status -->
            <div class="bg-white rounded-lg shadow mt-6">
                <div class="p-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Recipient Details</h2>
                    
                    <!-- Status Tabs -->
                    <div class="border-b border-gray-200 mb-4">
                        <nav class="-mb-px flex space-x-8">
                            <button onclick="showTab('all')" class="tab-button active border-blue-500 text-blue-600 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                All ({{ $trackingData['pending']->count() + $trackingData['sent']->count() + $trackingData['delivered']->count() + $trackingData['failed']->count() + $trackingData['read']->count() }})
                            </button>
                            @if($trackingData['pending']->count() > 0)
                                <button onclick="showTab('pending')" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                    Pending ({{ $trackingData['pending']->count() }})
                                </button>
                            @endif
                            @if($trackingData['sent']->count() > 0)
                                <button onclick="showTab('sent')" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                    Sent ({{ $trackingData['sent']->count() }})
                                </button>
                            @endif
                            @if($trackingData['delivered']->count() > 0)
                                <button onclick="showTab('delivered')" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                    Delivered ({{ $trackingData['delivered']->count() }})
                                </button>
                            @endif
                            @if($trackingData['read']->count() > 0)
                                <button onclick="showTab('read')" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                    Read ({{ $trackingData['read']->count() }})
                                </button>
                            @endif
                            @if($trackingData['failed']->count() > 0)
                                <button onclick="showTab('failed')" class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                    Failed ({{ $trackingData['failed']->count() }})
                                </button>
                            @endif
                        </nav>
                    </div>

                    <!-- Recipient Lists -->
                    @foreach(['all' => collect($trackingData)->flatten(), 'pending', 'sent', 'delivered', 'read', 'failed'] as $status => $recipients)
                        @if($status === 'all' || $trackingData[$status]->count() > 0)
                            <div id="tab-{{ $status }}" class="tab-content {{ $status !== 'all' ? 'hidden' : '' }}">
                                <div class="space-y-3">
                                    @foreach(($status === 'all' ? $recipients : $trackingData[$status]) as $recipient)
                                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                            <div class="flex items-center space-x-3">
                                                <div class="flex-shrink-0 h-8 w-8">
                                                    <div class="h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center">
                                                        <span class="text-sm font-medium text-gray-600">
                                                            {{ substr($recipient->user->name, 0, 1) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-medium text-gray-900">{{ $recipient->user->name }}</p>
                                                    <p class="text-xs text-gray-500">{{ $recipient->contact_address }} ({{ ucfirst($recipient->contact_method) }})</p>
                                                </div>
                                            </div>
                                            
                                            <div class="flex items-center space-x-3">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                    @if($recipient->delivery_status === 'delivered' || $recipient->delivery_status === 'read') bg-green-100 text-green-800
                                                    @elseif($recipient->delivery_status === 'sent') bg-blue-100 text-blue-800
                                                    @elseif($recipient->delivery_status === 'pending') bg-yellow-100 text-yellow-800
                                                    @else bg-red-100 text-red-800 @endif">
                                                    {{ ucfirst($recipient->delivery_status) }}
                                                </span>
                                                
                                                @if($recipient->delivered_at)
                                                    <span class="text-xs text-gray-500">
                                                        {{ $recipient->delivered_at->format('M j, g:i A') }}
                                                    </span>
                                                @endif
                                                
                                                @if($recipient->read_at)
                                                    <span class="text-xs text-green-600">
                                                        Read {{ $recipient->read_at->format('M j, g:i A') }}
                                                    </span>
                                                @endif
                                                
                                                @if($recipient->error_message)
                                                    <button onclick="showError('{{ addslashes($recipient->error_message) }}')" 
                                                            class="text-red-600 hover:text-red-800">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Sidebar Stats -->
        <div class="space-y-6">
            <!-- Overall Statistics -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Delivery Statistics</h3>
                    
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Total Recipients</span>
                            <span class="text-sm font-semibold text-gray-900">{{ $message->total_recipients }}</span>
                        </div>
                        
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Success Rate</span>
                            <span class="text-sm font-semibold text-green-600">{{ $message->delivery_success_rate }}%</span>
                        </div>
                        
                        <div class="border-t pt-4 space-y-2">
                            @if($trackingData['pending']->count() > 0)
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600">Pending</span>
                                    <span class="text-sm font-semibold text-yellow-600">{{ $trackingData['pending']->count() }}</span>
                                </div>
                            @endif
                            
                            @if($trackingData['sent']->count() > 0)
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600">Sent</span>
                                    <span class="text-sm font-semibold text-blue-600">{{ $trackingData['sent']->count() }}</span>
                                </div>
                            @endif
                            
                            @if($trackingData['delivered']->count() > 0)
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600">Delivered</span>
                                    <span class="text-sm font-semibold text-green-600">{{ $trackingData['delivered']->count() }}</span>
                                </div>
                            @endif
                            
                            @if($trackingData['read']->count() > 0)
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600">Read</span>
                                    <span class="text-sm font-semibold text-purple-600">{{ $trackingData['read']->count() }}</span>
                                </div>
                            @endif
                            
                            @if($trackingData['failed']->count() > 0)
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600">Failed</span>
                                    <span class="text-sm font-semibold text-red-600">{{ $trackingData['failed']->count() }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Message Info -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Message Details</h3>
                    
                    <div class="space-y-3">
                        <div>
                            <span class="text-sm text-gray-600">Type</span>
                            <p class="text-sm font-medium text-gray-900">{{ ucfirst(str_replace('_', ' ', $message->type)) }}</p>
                        </div>
                        
                        <div>
                            <span class="text-sm text-gray-600">Delivery Method</span>
                            <p class="text-sm font-medium text-gray-900">{{ ucfirst($message->delivery_method) }}</p>
                        </div>
                        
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Error Modal -->
<div id="errorModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Delivery Error</h3>
                <button onclick="closeErrorModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                <p class="text-sm text-red-800" id="errorMessage"></p>
            </div>
            
            <div class="flex justify-end">
                <button onclick="closeErrorModal()" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(status) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
    });
    
    // Show selected tab
    document.getElementById('tab-' + status).classList.remove('hidden');
    
    // Update tab buttons
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active', 'border-blue-500', 'text-blue-600');
        button.classList.add('border-transparent', 'text-gray-500');
    });
    
    event.target.classList.add('active', 'border-blue-500', 'text-blue-600');
    event.target.classList.remove('border-transparent', 'text-gray-500');
}

function showError(message) {
    document.getElementById('errorMessage').textContent = message;
    document.getElementById('errorModal').classList.remove('hidden');
}

function closeErrorModal() {
    document.getElementById('errorModal').classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('errorModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeErrorModal();
    }
});
</script>
@endsection