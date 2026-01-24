@props(['user'])

<div x-data="realTimeDashboard()" x-init="init()" class="real-time-dashboard">
    <!-- Real-time status indicator -->
    <div class="fixed top-4 left-4 z-50">
        <div x-show="connected" class="flex items-center space-x-2 bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">
            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
            <span>Live</span>
        </div>
        <div x-show="!connected" class="flex items-center space-x-2 bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm">
            <div class="w-2 h-2 bg-red-500 rounded-full"></div>
            <span>Offline</span>
        </div>
    </div>

    <!-- Notification container -->
    <div id="notification-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <!-- Dashboard stats that update in real-time -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Students -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Total Students</dt>
                        <dd class="text-lg font-medium text-gray-900" id="total-students" x-text="stats.total_students">
                            {{ $dashboardData['stats']['total_students'] ?? 0 }}
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Attendance Percentage -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Today's Attendance</dt>
                        <dd class="text-lg font-medium text-gray-900" data-attendance-display x-text="stats.attendance_percentage + '%'">
                            {{ $dashboardData['attendance_summary']['percentage'] ?? 0 }}%
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Monthly Collection -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"></path>
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Monthly Collection</dt>
                        <dd class="text-lg font-medium text-gray-900" id="monthly-collection" x-text="'₹' + stats.monthly_collection">
                            ₹{{ $dashboardData['fee_collection']['collected'] ?? 0 }}
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Pending Leads -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-purple-500 rounded-md flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-6-3a2 2 0 11-4 0 2 2 0 014 0zm-2 4a5 5 0 00-4.546 2.916A5.986 5.986 0 0010 16a5.986 5.986 0 004.546-2.084A5 5 0 0010 11z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-5 w-0 flex-1">
                    <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Pending Leads</dt>
                        <dd class="text-lg font-medium text-gray-900" id="pending-leads" x-text="stats.pending_leads">
                            {{ $dashboardData['stats']['pending_leads'] ?? 0 }}
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- Refresh button -->
    <div class="mb-4">
        <button @click="refreshDashboard()" 
                :disabled="refreshing"
                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50">
            <svg x-show="!refreshing" class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z" clip-rule="evenodd"></path>
            </svg>
            <svg x-show="refreshing" class="animate-spin w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M4 2a1 1 0 011 1v2.101a7.002 7.002 0 0111.601 2.566 1 1 0 11-1.885.666A5.002 5.002 0 005.999 7H9a1 1 0 010 2H4a1 1 0 01-1-1V3a1 1 0 011-1zm.008 9.057a1 1 0 011.276.61A5.002 5.002 0 0014.001 13H11a1 1 0 110-2h5a1 1 0 011 1v5a1 1 0 11-2 0v-2.101a7.002 7.002 0 01-11.601-2.566 1 1 0 01.61-1.276z" clip-rule="evenodd"></path>
            </svg>
            <span x-text="refreshing ? 'Refreshing...' : 'Refresh Dashboard'"></span>
        </button>
    </div>
</div>

<script>
function realTimeDashboard() {
    return {
        connected: false,
        refreshing: false,
        stats: {
            total_students: {{ $dashboardData['stats']['total_students'] ?? 0 }},
            attendance_percentage: {{ $dashboardData['attendance_summary']['percentage'] ?? 0 }},
            monthly_collection: {{ $dashboardData['fee_collection']['collected'] ?? 0 }},
            pending_leads: {{ $dashboardData['stats']['pending_leads'] ?? 0 }}
        },

        init() {
            this.setupEventListeners();
            this.checkConnection();
        },

        setupEventListeners() {
            // Listen for custom events from the Echo setup
            window.addEventListener('dashboard-updated', (event) => {
                this.handleDashboardUpdate(event.detail);
            });

            window.addEventListener('attendance-updated', (event) => {
                this.handleAttendanceUpdate(event.detail);
            });

            window.addEventListener('enrollment-updated', (event) => {
                this.handleEnrollmentUpdate(event.detail);
            });

            window.addEventListener('fee-updated', (event) => {
                this.handleFeeUpdate(event.detail);
            });

            window.addEventListener('lead-updated', (event) => {
                this.handleLeadUpdate(event.detail);
            });

            // Check connection status
            if (window.Echo) {
                window.Echo.connector.pusher.connection.bind('connected', () => {
                    this.connected = true;
                });

                window.Echo.connector.pusher.connection.bind('disconnected', () => {
                    this.connected = false;
                });
            }
        },

        checkConnection() {
            if (window.Echo && window.Echo.connector.pusher.connection.state === 'connected') {
                this.connected = true;
            }
        },

        handleDashboardUpdate(event) {
            if (event.data) {
                this.updateStats(event.data);
            }
        },

        handleAttendanceUpdate(event) {
            if (event.batch_stats) {
                const percentage = event.batch_stats.total_students > 0 
                    ? Math.round((event.batch_stats.present_today / event.batch_stats.total_students) * 100)
                    : 0;
                this.stats.attendance_percentage = percentage;
            }
        },

        handleEnrollmentUpdate(event) {
            if (event.stats && event.stats.total_students !== undefined) {
                this.stats.total_students = event.stats.total_students;
            }
        },

        handleFeeUpdate(event) {
            if (event.branch_stats && event.branch_stats.monthly_collection !== undefined) {
                this.stats.monthly_collection = event.branch_stats.monthly_collection;
            }
        },

        handleLeadUpdate(event) {
            if (event.branch_stats && event.branch_stats.pending_leads !== undefined) {
                this.stats.pending_leads = event.branch_stats.pending_leads;
            }
        },

        updateStats(data) {
            if (data.total_students !== undefined) this.stats.total_students = data.total_students;
            if (data.attendance_percentage !== undefined) this.stats.attendance_percentage = data.attendance_percentage;
            if (data.monthly_collection !== undefined) this.stats.monthly_collection = data.monthly_collection;
            if (data.pending_leads !== undefined) this.stats.pending_leads = data.pending_leads;
        },

        async refreshDashboard() {
            this.refreshing = true;
            try {
                const response = await fetch('/api/dashboard/refresh', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    },
                });
                
                const data = await response.json();
                if (data.success && data.data) {
                    this.updateStats(data.data);
                }
            } catch (error) {
                console.error('Error refreshing dashboard:', error);
            } finally {
                this.refreshing = false;
            }
        }
    }
}
</script>

@push('scripts')
<script>
// Make user data available to JavaScript
window.authUser = @json($user);
</script>
@endpush