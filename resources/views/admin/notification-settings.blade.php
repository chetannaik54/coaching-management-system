@extends('layouts.app')

@section('title', 'Notification Settings')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Notification Settings</h1>
        <p class="text-gray-600 mt-2">Configure SMS, WhatsApp, and email notification channels</p>
    </div>

    <!-- Connection Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <!-- SMS Status -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">SMS</h3>
                <div class="flex items-center">
                    @if($smsStatus['success'])
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                            </svg>
                            Connected
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                            </svg>
                            Disconnected
                        </span>
                    @endif
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-4">Provider: {{ $smsProviders[$currentSMSProvider] ?? 'Unknown' }}</p>
            <p class="text-xs text-gray-500">{{ $smsStatus['message'] }}</p>
            <div class="mt-4 flex space-x-2">
                <button onclick="testConnection('sms')" class="px-3 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700">
                    Test Connection
                </button>
                <button onclick="showTestModal('sms')" class="px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700">
                    Send Test
                </button>
            </div>
        </div>

        <!-- WhatsApp Status -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">WhatsApp</h3>
                <div class="flex items-center">
                    @if($whatsappStatus['success'])
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                            </svg>
                            Connected
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                            </svg>
                            Disconnected
                        </span>
                    @endif
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-4">Provider: {{ $whatsappProviders[$currentWhatsAppProvider] ?? 'Unknown' }}</p>
            <p class="text-xs text-gray-500">{{ $whatsappStatus['message'] }}</p>
            <div class="mt-4 flex space-x-2">
                <button onclick="testConnection('whatsapp')" class="px-3 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700">
                    Test Connection
                </button>
                <button onclick="showTestModal('whatsapp')" class="px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700">
                    Send Test
                </button>
            </div>
        </div>

        <!-- Email Status -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Email</h3>
                <div class="flex items-center">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        Ready
                    </span>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-4">Mailer: {{ config('mail.default') }}</p>
            <p class="text-xs text-gray-500">Email notifications are configured</p>
            <div class="mt-4 flex space-x-2">
                <button onclick="showTestModal('email')" class="px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700">
                    Send Test
                </button>
            </div>
        </div>
    </div>

    <!-- Delivery Statistics -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Delivery Statistics (Last 30 Days)</h3>
        <div id="delivery-stats" class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <!-- Stats will be loaded via JavaScript -->
        </div>
    </div>

    <!-- Configuration Guide -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Configuration Guide</h3>
        
        <div class="space-y-6">
            <!-- SMS Configuration -->
            <div>
                <h4 class="font-medium text-gray-900 mb-2">SMS Configuration</h4>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-2">Add these environment variables to your .env file:</p>
                    <pre class="text-xs bg-gray-800 text-green-400 p-3 rounded overflow-x-auto"><code># For Twilio
SMS_PROVIDER=twilio
TWILIO_SID=your_account_sid
TWILIO_TOKEN=your_auth_token
TWILIO_FROM=+1234567890

# For TextLocal (India)
SMS_PROVIDER=textlocal
TEXTLOCAL_API_KEY=your_api_key
TEXTLOCAL_SENDER=TXTLCL

# For MSG91 (India)
SMS_PROVIDER=msg91
MSG91_AUTH_KEY=your_auth_key
MSG91_SENDER_ID=your_sender_id</code></pre>
                </div>
            </div>

            <!-- WhatsApp Configuration -->
            <div>
                <h4 class="font-medium text-gray-900 mb-2">WhatsApp Configuration</h4>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600 mb-2">Add these environment variables to your .env file:</p>
                    <pre class="text-xs bg-gray-800 text-green-400 p-3 rounded overflow-x-auto"><code># For Twilio WhatsApp
WHATSAPP_PROVIDER=twilio
TWILIO_WHATSAPP_FROM=+1234567890

# For WhatsApp Business API
WHATSAPP_PROVIDER=whatsapp_business
WHATSAPP_BUSINESS_ACCESS_TOKEN=your_access_token
WHATSAPP_BUSINESS_PHONE_NUMBER_ID=your_phone_number_id

# For Gupshup
WHATSAPP_PROVIDER=gupshup
GUPSHUP_API_KEY=your_api_key
GUPSHUP_APP_NAME=your_app_name</code></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Test Message Modal -->
<div id="testModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Send Test Message</h3>
        <form id="testForm">
            <input type="hidden" id="testChannel" name="channel">
            
            <div id="phoneField" class="mb-4 hidden">
                <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                <input type="tel" id="testPhone" name="phone" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="+91XXXXXXXXXX">
            </div>
            
            <div id="emailField" class="mb-4 hidden">
                <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                <input type="email" id="testEmail" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="test@example.com">
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="hideTestModal()" class="px-4 py-2 text-gray-600 border border-gray-300 rounded-md hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    Send Test
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Load delivery statistics
document.addEventListener('DOMContentLoaded', function() {
    loadDeliveryStats();
});

function loadDeliveryStats() {
    fetch('{{ route("admin.notification-settings.stats") }}')
        .then(response => response.json())
        .then(data => {
            const statsContainer = document.getElementById('delivery-stats');
            const stats = data.overall;
            
            statsContainer.innerHTML = `
                <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">${stats.total_sent}</div>
                    <div class="text-sm text-gray-600">Total Sent</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600">${stats.delivered}</div>
                    <div class="text-sm text-gray-600">Delivered</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-red-600">${stats.failed}</div>
                    <div class="text-sm text-gray-600">Failed</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600">${stats.success_rate}%</div>
                    <div class="text-sm text-gray-600">Success Rate</div>
                </div>
            `;
        })
        .catch(error => {
            console.error('Error loading stats:', error);
        });
}

function testConnection(channel) {
    const button = event.target;
    const originalText = button.textContent;
    button.textContent = 'Testing...';
    button.disabled = true;
    
    fetch('{{ route("admin.notification-settings.test") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ channel: channel })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Connection test successful: ' + data.message, 'success');
        } else {
            showNotification('Connection test failed: ' + data.message, 'error');
        }
        
        // Reload the page to update status
        setTimeout(() => {
            window.location.reload();
        }, 2000);
    })
    .catch(error => {
        showNotification('Connection test failed: ' + error.message, 'error');
    })
    .finally(() => {
        button.textContent = originalText;
        button.disabled = false;
    });
}

function showTestModal(channel) {
    document.getElementById('testChannel').value = channel;
    
    // Show/hide appropriate fields
    if (channel === 'email') {
        document.getElementById('emailField').classList.remove('hidden');
        document.getElementById('phoneField').classList.add('hidden');
    } else {
        document.getElementById('phoneField').classList.remove('hidden');
        document.getElementById('emailField').classList.add('hidden');
    }
    
    document.getElementById('testModal').classList.remove('hidden');
    document.getElementById('testModal').classList.add('flex');
}

function hideTestModal() {
    document.getElementById('testModal').classList.add('hidden');
    document.getElementById('testModal').classList.remove('flex');
    document.getElementById('testForm').reset();
}

document.getElementById('testForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('{{ route("admin.notification-settings.send-test") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            hideTestModal();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Failed to send test message: ' + error.message, 'error');
    });
});

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-md shadow-lg z-50 ${
        type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
    }`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}
</script>
@endpush