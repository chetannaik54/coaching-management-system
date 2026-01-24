@php
    $sizeClasses = $getSizeClasses();
    $sortedAlerts = $getSortedAlerts();
@endphp

<div class="attendance-alert-component {{ $sizeClasses['container'] }}">
    @if($showHeader && ($sortedAlerts->isNotEmpty() || $showActions))
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center">
                <svg class="w-5 h-5 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                </svg>
                <h3 class="{{ $sizeClasses['header'] }} text-gray-900">
                    Attendance Alerts
                    @if($sortedAlerts->isNotEmpty())
                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            {{ $sortedAlerts->count() }}
                        </span>
                    @endif
                </h3>
            </div>
            
            @if($showActions && auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isOwner()))
                <div class="flex items-center space-x-2">
                    <button 
                        onclick="refreshAttendanceAlerts()"
                        class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        title="Refresh alerts"
                    >
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Refresh
                    </button>
                    
                    @if(auth()->user()->isAdmin() || auth()->user()->isOwner())
                        <a 
                            href="{{ route('admin.attendance.student') }}"
                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        >
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            View All
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif

    @if($sortedAlerts->isEmpty())
        <div class="text-center py-8 bg-green-50 rounded-lg border border-green-200">
            <svg class="mx-auto h-12 w-12 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-green-900">No Attendance Alerts</h3>
            <p class="mt-1 text-sm text-green-600">All students are within attendance thresholds.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($sortedAlerts as $alert)
                <div class="attendance-alert-item border rounded-lg {{ $getSeverityColor($alert) }} {{ $sizeClasses['alert'] }} transition-all duration-200 hover:shadow-md">
                    <div class="flex items-start justify-between">
                        <div class="flex items-start space-x-3 flex-1">
                            <!-- Severity Icon -->
                            <div class="flex-shrink-0 mt-0.5">
                                <svg class="{{ $sizeClasses['icon'] }} {{ str_contains($getSeverityColor($alert), 'red') ? 'text-red-600' : (str_contains($getSeverityColor($alert), 'orange') ? 'text-orange-600' : (str_contains($getSeverityColor($alert), 'yellow') ? 'text-yellow-600' : 'text-blue-600')) }}" 
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $getSeverityIcon($alert) }}"/>
                                </svg>
                            </div>

                            <!-- Alert Content -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <h4 class="text-sm font-semibold text-gray-900 truncate">
                                        {{ $alert['student_name'] }}
                                    </h4>
                                    <span class="ml-2 inline-flex items-center {{ $sizeClasses['badge'] }} rounded-full font-medium {{ $getSeverityColor($alert) }}">
                                        {{ ucfirst($alert['severity'] ?? 'low') }}
                                    </span>
                                </div>
                                
                                <p class="text-sm text-gray-700 mb-2">
                                    {{ $alert['message'] }}
                                </p>

                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <div class="flex items-center space-x-4">
                                        <span class="flex items-center">
                                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                            </svg>
                                            {{ $alert['absence_count'] }} absences
                                        </span>
                                        
                                        <span class="flex items-center">
                                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z" clip-rule="evenodd"/>
                                            </svg>
                                            Threshold: {{ $alert['threshold'] }}
                                        </span>

                                        @if(!empty($alert['batch_name']))
                                            <span class="flex items-center">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3z"/>
                                                </svg>
                                                {{ $alert['batch_name'] }}
                                            </span>
                                        @endif
                                    </div>
                                    
                                    <span class="text-gray-400">
                                        {{ \Carbon\Carbon::parse($alert['created_at'])->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        @if($canViewAttendanceDetails($alert))
                            <div class="flex-shrink-0 ml-4">
                                <a 
                                    href="{{ $getAttendanceDetailUrl($alert) }}"
                                    class="inline-flex items-center px-2.5 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors duration-200"
                                    title="View detailed attendance record"
                                >
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    View Details
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($sortedAlerts->count() >= $maxAlerts)
            <div class="mt-4 text-center">
                <p class="text-sm text-gray-500 mb-2">
                    Showing {{ $maxAlerts }} of {{ $alerts->count() }} alerts
                </p>
                @if(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isOwner()))
                    <a 
                        href="{{ route('admin.attendance.student') }}"
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-indigo-600 bg-indigo-100 hover:bg-indigo-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    >
                        View All Attendance Alerts
                        <svg class="ml-2 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </a>
                @endif
            </div>
        @endif
    @endif
</div>

@push('scripts')
<script>
function refreshAttendanceAlerts() {
    // Show loading state
    const refreshButton = event.target.closest('button');
    const originalContent = refreshButton.innerHTML;
    refreshButton.innerHTML = `
        <svg class="animate-spin w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        Refreshing...
    `;
    refreshButton.disabled = true;

    // Reload the page to refresh alerts
    // In a real implementation, you might want to use AJAX to refresh just the component
    setTimeout(() => {
        window.location.reload();
    }, 1000);
}

// Auto-refresh alerts every 5 minutes
setInterval(() => {
    if (document.querySelector('.attendance-alert-component')) {
        // Only refresh if the component is visible and user is active
        if (document.visibilityState === 'visible') {
            window.location.reload();
        }
    }
}, 300000); // 5 minutes
</script>
@endpush

@push('styles')
<style>
.attendance-alert-item {
    position: relative;
    overflow: hidden;
}

.attendance-alert-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: currentColor;
    opacity: 0.6;
}

.attendance-alert-item:hover {
    transform: translateY(-1px);
}

.attendance-alert-component .text-red-800::before {
    background-color: #dc2626;
}

.attendance-alert-component .text-orange-800::before {
    background-color: #ea580c;
}

.attendance-alert-component .text-yellow-800::before {
    background-color: #d97706;
}

.attendance-alert-component .text-blue-800::before {
    background-color: #2563eb;
}
</style>
@endpush