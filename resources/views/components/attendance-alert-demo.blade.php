{{-- Demo view showing how to use the AttendanceAlertComponent --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Attendance Alert Component Demo') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-6">AttendanceAlertComponent Examples</h3>
                    
                    <!-- Example 1: Default component (fetches alerts automatically) -->
                    <div class="mb-8">
                        <h4 class="text-md font-medium mb-4">1. Default Component (Auto-fetch alerts)</h4>
                        <div class="border rounded-lg p-4 bg-gray-50">
                            <x-attendance-alert-component />
                        </div>
                        <div class="mt-2 text-sm text-gray-600">
                            <code>&lt;x-attendance-alert-component /&gt;</code>
                        </div>
                    </div>

                    <!-- Example 2: Component with custom alerts -->
                    <div class="mb-8">
                        <h4 class="text-md font-medium mb-4">2. Component with Custom Alerts</h4>
                        <div class="border rounded-lg p-4 bg-gray-50">
                            @php
                                $customAlerts = collect([
                                    [
                                        'student_id' => 1,
                                        'student_name' => 'John Doe',
                                        'student_email' => 'john@example.com',
                                        'batch_id' => 1,
                                        'batch_name' => 'Mathematics Grade 10',
                                        'absence_count' => 8,
                                        'threshold' => 5,
                                        'severity' => 'critical',
                                        'message' => 'Student has 8 absences in Mathematics Grade 10 (threshold: 5)',
                                        'created_at' => now()->subHours(2),
                                    ],
                                    [
                                        'student_id' => 2,
                                        'student_name' => 'Jane Smith',
                                        'student_email' => 'jane@example.com',
                                        'batch_id' => 2,
                                        'batch_name' => 'Physics Grade 11',
                                        'absence_count' => 6,
                                        'threshold' => 4,
                                        'severity' => 'high',
                                        'message' => 'Student has 6 absences in Physics Grade 11 (threshold: 4)',
                                        'created_at' => now()->subHours(1),
                                    ],
                                    [
                                        'student_id' => 3,
                                        'student_name' => 'Bob Johnson',
                                        'student_email' => 'bob@example.com',
                                        'batch_id' => null,
                                        'batch_name' => null,
                                        'absence_count' => 7,
                                        'threshold' => 5,
                                        'severity' => 'medium',
                                        'message' => 'Student has 7 absences (threshold: 5)',
                                        'created_at' => now()->subMinutes(30),
                                    ]
                                ]);
                            @endphp
                            <x-attendance-alert-component :alerts="$customAlerts" />
                        </div>
                        <div class="mt-2 text-sm text-gray-600">
                            <code>&lt;x-attendance-alert-component :alerts="$customAlerts" /&gt;</code>
                        </div>
                    </div>

                    <!-- Example 3: Small size component without header -->
                    <div class="mb-8">
                        <h4 class="text-md font-medium mb-4">3. Small Size Component (No Header)</h4>
                        <div class="border rounded-lg p-4 bg-gray-50">
                            @php
                                $smallAlerts = collect([
                                    [
                                        'student_id' => 4,
                                        'student_name' => 'Alice Brown',
                                        'student_email' => 'alice@example.com',
                                        'batch_id' => 3,
                                        'batch_name' => 'Chemistry Grade 12',
                                        'absence_count' => 6,
                                        'threshold' => 5,
                                        'severity' => 'low',
                                        'message' => 'Student has 6 absences in Chemistry Grade 12 (threshold: 5)',
                                        'created_at' => now()->subMinutes(15),
                                    ]
                                ]);
                            @endphp
                            <x-attendance-alert-component 
                                :alerts="$smallAlerts" 
                                :show-header="false" 
                                size="sm" 
                                :max-alerts="3"
                                :show-actions="false" 
                            />
                        </div>
                        <div class="mt-2 text-sm text-gray-600">
                            <code>&lt;x-attendance-alert-component :alerts="$smallAlerts" :show-header="false" size="sm" :max-alerts="3" :show-actions="false" /&gt;</code>
                        </div>
                    </div>

                    <!-- Example 4: Large size component -->
                    <div class="mb-8">
                        <h4 class="text-md font-medium mb-4">4. Large Size Component</h4>
                        <div class="border rounded-lg p-4 bg-gray-50">
                            @php
                                $largeAlerts = collect([
                                    [
                                        'student_id' => 5,
                                        'student_name' => 'Charlie Wilson',
                                        'student_email' => 'charlie@example.com',
                                        'batch_id' => 4,
                                        'batch_name' => 'Biology Advanced',
                                        'absence_count' => 12,
                                        'threshold' => 6,
                                        'severity' => 'critical',
                                        'message' => 'Student has 12 absences in Biology Advanced (threshold: 6)',
                                        'created_at' => now()->subHours(3),
                                    ]
                                ]);
                            @endphp
                            <x-attendance-alert-component 
                                :alerts="$largeAlerts" 
                                size="lg" 
                            />
                        </div>
                        <div class="mt-2 text-sm text-gray-600">
                            <code>&lt;x-attendance-alert-component :alerts="$largeAlerts" size="lg" /&gt;</code>
                        </div>
                    </div>

                    <!-- Example 5: Empty state -->
                    <div class="mb-8">
                        <h4 class="text-md font-medium mb-4">5. Empty State (No Alerts)</h4>
                        <div class="border rounded-lg p-4 bg-gray-50">
                            <x-attendance-alert-component :alerts="collect()" />
                        </div>
                        <div class="mt-2 text-sm text-gray-600">
                            <code>&lt;x-attendance-alert-component :alerts="collect()" /&gt;</code>
                        </div>
                    </div>

                    <!-- Usage Instructions -->
                    <div class="mt-8 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <h4 class="text-md font-semibold text-blue-900 mb-2">Usage Instructions</h4>
                        <div class="text-sm text-blue-800 space-y-2">
                            <p><strong>Basic Usage:</strong> Simply include <code>&lt;x-attendance-alert-component /&gt;</code> in your Blade template.</p>
                            <p><strong>Parameters:</strong></p>
                            <ul class="list-disc list-inside ml-4 space-y-1">
                                <li><code>:alerts</code> - Collection of alert data (optional, auto-fetched if not provided)</li>
                                <li><code>:show-header</code> - Boolean to show/hide header (default: true)</li>
                                <li><code>size</code> - Component size: 'sm', 'md', 'lg' (default: 'md')</li>
                                <li><code>:max-alerts</code> - Maximum number of alerts to display (default: 10)</li>
                                <li><code>:show-actions</code> - Boolean to show/hide action buttons (default: true)</li>
                            </ul>
                            <p><strong>Features:</strong></p>
                            <ul class="list-disc list-inside ml-4 space-y-1">
                                <li>Automatic alert fetching based on user role</li>
                                <li>Visual severity indicators (critical, high, medium, low)</li>
                                <li>Quick access links to detailed attendance records</li>
                                <li>Role-based permission checking</li>
                                <li>Responsive design with hover effects</li>
                                <li>Auto-refresh functionality</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>