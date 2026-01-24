import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    auth: {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        },
    },
});

// Real-time dashboard functionality
class RealTimeDashboard {
    constructor() {
        this.user = window.authUser || null;
        this.channels = [];
        this.init();
    }

    init() {
        if (!this.user) return;

        this.setupChannels();
        this.setupEventListeners();
    }

    setupChannels() {
        // User-specific channel
        const userChannel = window.Echo.private(`App.Models.User.${this.user.id}`);
        this.channels.push(userChannel);

        // Role-specific channels
        if (this.user.roles.includes('owner')) {
            const ownerChannel = window.Echo.private('dashboard.owner');
            this.channels.push(ownerChannel);
        }

        if (this.user.roles.includes('admin') || this.user.roles.includes('teacher')) {
            const branchChannel = window.Echo.private(`branch.${this.user.branch_id}`);
            this.channels.push(branchChannel);
        }

        if (this.user.roles.includes('teacher')) {
            const teacherChannel = window.Echo.private(`teacher.${this.user.id}`);
            this.channels.push(teacherChannel);
        }

        if (this.user.roles.includes('student') && this.user.student_id) {
            const studentChannel = window.Echo.private(`student.${this.user.student_id}`);
            this.channels.push(studentChannel);
        }
    }

    setupEventListeners() {
        this.channels.forEach(channel => {
            // Dashboard updates
            channel.listen('.dashboard.updated', (e) => {
                this.handleDashboardUpdate(e);
            });

            // Attendance updates
            channel.listen('.attendance.marked', (e) => {
                this.handleAttendanceUpdate(e);
            });

            // Student enrollment updates
            channel.listen('.student.enrolled', (e) => {
                this.handleEnrollmentUpdate(e);
            });

            // Fee payment updates
            channel.listen('.fee.payment.received', (e) => {
                this.handleFeeUpdate(e);
            });

            // Lead status updates
            channel.listen('.lead.status.changed', (e) => {
                this.handleLeadUpdate(e);
            });
        });
    }

    handleDashboardUpdate(event) {
        console.log('Dashboard update received:', event);
        
        // Update dashboard stats
        this.updateDashboardStats(event.data);
        
        // Show notification
        this.showNotification('Dashboard Updated', 'Dashboard data has been refreshed', 'info');
        
        // Trigger custom event for components to listen to
        window.dispatchEvent(new CustomEvent('dashboard-updated', { 
            detail: event 
        }));
    }

    handleAttendanceUpdate(event) {
        console.log('Attendance update received:', event);
        
        // Update attendance displays
        this.updateAttendanceDisplay(event);
        
        // Show notification
        this.showNotification(
            'Attendance Marked', 
            `${event.attendance.student_name} marked ${event.attendance.status} in ${event.attendance.batch_name}`,
            'success'
        );
        
        // Trigger custom event
        window.dispatchEvent(new CustomEvent('attendance-updated', { 
            detail: event 
        }));
    }

    handleEnrollmentUpdate(event) {
        console.log('Enrollment update received:', event);
        
        // Update enrollment stats
        this.updateEnrollmentStats(event.stats);
        
        // Show notification
        this.showNotification(
            'New Enrollment', 
            `${event.student.name} enrolled in ${event.batch.name}`,
            'success'
        );
        
        // Trigger custom event
        window.dispatchEvent(new CustomEvent('enrollment-updated', { 
            detail: event 
        }));
    }

    handleFeeUpdate(event) {
        console.log('Fee payment received:', event);
        
        // Update fee collection displays
        this.updateFeeDisplay(event);
        
        // Show notification
        this.showNotification(
            'Payment Received', 
            `₹${event.payment.amount_paid} received from ${event.student.name}`,
            'success'
        );
        
        // Trigger custom event
        window.dispatchEvent(new CustomEvent('fee-updated', { 
            detail: event 
        }));
    }

    handleLeadUpdate(event) {
        console.log('Lead status changed:', event);
        
        // Update lead stats
        this.updateLeadStats(event.branch_stats);
        
        // Show notification
        this.showNotification(
            'Lead Status Updated', 
            `${event.lead.name} status changed to ${event.lead.new_status}`,
            'info'
        );
        
        // Trigger custom event
        window.dispatchEvent(new CustomEvent('lead-updated', { 
            detail: event 
        }));
    }

    updateDashboardStats(data) {
        // Update various dashboard elements
        const elements = {
            'total-students': data.total_students,
            'attendance-percentage': data.attendance_percentage,
            'monthly-collection': data.monthly_collection,
            'pending-leads': data.pending_leads,
        };

        Object.entries(elements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element && value !== undefined) {
                element.textContent = value;
                this.animateUpdate(element);
            }
        });
    }

    updateAttendanceDisplay(event) {
        // Update attendance percentage displays
        const attendanceElements = document.querySelectorAll('[data-attendance-display]');
        attendanceElements.forEach(element => {
            if (event.batch_stats) {
                const percentage = event.batch_stats.total_students > 0 
                    ? Math.round((event.batch_stats.present_today / event.batch_stats.total_students) * 100)
                    : 0;
                element.textContent = `${percentage}%`;
                this.animateUpdate(element);
            }
        });
    }

    updateEnrollmentStats(stats) {
        const enrollmentElement = document.getElementById('total-students');
        if (enrollmentElement && stats.total_students !== undefined) {
            enrollmentElement.textContent = stats.total_students;
            this.animateUpdate(enrollmentElement);
        }
    }

    updateFeeDisplay(event) {
        const collectionElement = document.getElementById('monthly-collection');
        if (collectionElement && event.branch_stats) {
            collectionElement.textContent = `₹${event.branch_stats.monthly_collection}`;
            this.animateUpdate(collectionElement);
        }
    }

    updateLeadStats(stats) {
        const elements = {
            'total-leads': stats.total_leads,
            'pending-leads': stats.pending_leads,
            'conversion-rate': `${stats.conversion_rate}%`,
        };

        Object.entries(elements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element && value !== undefined) {
                element.textContent = value;
                this.animateUpdate(element);
            }
        });
    }

    animateUpdate(element) {
        // Add a subtle animation to show the update
        element.classList.add('animate-pulse');
        element.style.backgroundColor = '#dcfce7'; // Light green
        
        setTimeout(() => {
            element.classList.remove('animate-pulse');
            element.style.backgroundColor = '';
        }, 1000);
    }

    showNotification(title, message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-300 translate-x-full`;
        
        // Set colors based on type
        const colors = {
            success: 'bg-green-500 text-white',
            error: 'bg-red-500 text-white',
            warning: 'bg-yellow-500 text-white',
            info: 'bg-blue-500 text-white'
        };
        
        notification.className += ` ${colors[type] || colors.info}`;
        
        notification.innerHTML = `
            <div class="flex items-start">
                <div class="flex-1">
                    <h4 class="font-semibold">${title}</h4>
                    <p class="text-sm opacity-90">${message}</p>
                </div>
                <button class="ml-2 text-white hover:text-gray-200" onclick="this.parentElement.parentElement.remove()">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animate in
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 300);
        }, 5000);
    }

    // Public methods for manual updates
    refreshDashboard() {
        fetch('/api/dashboard/refresh', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            },
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showNotification('Dashboard Refreshed', 'Dashboard data has been updated', 'success');
            }
        })
        .catch(error => {
            console.error('Error refreshing dashboard:', error);
            this.showNotification('Error', 'Failed to refresh dashboard', 'error');
        });
    }
}

// Initialize real-time dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.realTimeDashboard = new RealTimeDashboard();
});

// Export for use in other files
window.RealTimeDashboard = RealTimeDashboard;