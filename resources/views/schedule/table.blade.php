<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Schedule - Table View') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <!-- Header with Navigation -->
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 space-y-4 sm:space-y-0">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Weekly Timetable</h3>
                            <p class="text-sm text-gray-600 mt-1">
                                @if($scheduleData['user_type'] === 'teacher')
                                    Teaching {{ $scheduleData['total_batches'] }} {{ Str::plural('batch', $scheduleData['total_batches']) }}
                                    with {{ $scheduleData['total_students'] }} {{ Str::plural('student', $scheduleData['total_students']) }}
                                @elseif($scheduleData['user_type'] === 'student')
                                    Enrolled in {{ $scheduleData['total_batches'] }} {{ Str::plural('class', $scheduleData['total_batches']) }}
                                @endif
                            </p>
                        </div>
                        
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('schedule.index') }}" 
                               class="inline-flex items-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium rounded-md transition-colors">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                                </svg>
                                List View
                            </a>
                            
                            <button onclick="checkCurrentClass()" 
                                    class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-md transition-colors">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                Current Class
                            </button>
                            
                            <button onclick="refreshSchedule()" 
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition-colors">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                                Refresh
                            </button>
                        </div>
                    </div>

                    <!-- Schedule Table Component -->
                    @php
                        $currentClass = null;
                        try {
                            $scheduleService = app(\App\Contracts\ScheduleServiceInterface::class);
                            $currentClass = $scheduleService->getCurrentOrNextClass($user);
                        } catch (Exception $e) {
                            // Handle gracefully if service is not available
                        }
                    @endphp

                    <x-schedule-table-component 
                        :tableData="$tableData" 
                        :scheduleData="$scheduleData" 
                        :user="$user"
                        :currentClass="$currentClass" />

                    <!-- Additional Information -->
                    @if($scheduleData['user_type'] === 'teacher' && isset($scheduleData['workload_analysis']))
                        <div class="mt-8 bg-gray-50 rounded-lg p-6">
                            <h4 class="text-lg font-medium text-gray-900 mb-4">Workload Analysis</h4>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="bg-white p-4 rounded-lg border border-gray-200">
                                    <div class="text-2xl font-bold text-blue-600">
                                        {{ $scheduleData['workload_analysis']['weekly_hours'] ?? 0 }}h
                                    </div>
                                    <div class="text-sm text-gray-600">Weekly Teaching Hours</div>
                                </div>
                                
                                <div class="bg-white p-4 rounded-lg border border-gray-200">
                                    <div class="text-2xl font-bold text-green-600">
                                        {{ $scheduleData['workload_analysis']['total_students'] ?? 0 }}
                                    </div>
                                    <div class="text-sm text-gray-600">Total Students</div>
                                </div>
                                
                                <div class="bg-white p-4 rounded-lg border border-gray-200">
                                    <div class="text-2xl font-bold {{ count($scheduleData['workload_analysis']['conflicts'] ?? []) > 0 ? 'text-red-600' : 'text-green-600' }}">
                                        {{ count($scheduleData['workload_analysis']['conflicts'] ?? []) }}
                                    </div>
                                    <div class="text-sm text-gray-600">Schedule Conflicts</div>
                                </div>
                            </div>

                            @if(isset($scheduleData['workload_analysis']['peak_hours']) && !empty($scheduleData['workload_analysis']['peak_hours']))
                                <div class="mt-4">
                                    <h5 class="text-sm font-medium text-gray-700 mb-2">Peak Teaching Hours</h5>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach(array_slice($scheduleData['workload_analysis']['peak_hours'], 0, 5, true) as $hour => $count)
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-blue-100 text-blue-800">
                                                {{ sprintf('%02d:00', $hour) }} ({{ $count }} {{ Str::plural('class', $count) }})
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Export Options -->
                    <div class="mt-6 flex flex-wrap gap-2">
                        <button onclick="printSchedule()" 
                                class="inline-flex items-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium rounded-md transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            Print Schedule
                        </button>
                        
                        <button onclick="exportSchedule()" 
                                class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-md transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Export PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Class Modal -->
    <div id="currentClassModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg font-medium text-gray-900" id="modalTitle">Current Class</h3>
                <div class="mt-2 px-7 py-3">
                    <div id="modalContent" class="text-sm text-gray-500">
                        Loading...
                    </div>
                </div>
                <div class="items-center px-4 py-3">
                    <button onclick="closeModal()" 
                            class="px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-600 transition-colors">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-40">
        <div class="bg-white rounded-lg p-6 shadow-lg">
            <div class="flex items-center space-x-3">
                <svg class="animate-spin h-5 w-5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-gray-700">Loading...</span>
            </div>
        </div>
    </div>

    <script>
        function checkCurrentClass() {
            document.getElementById('currentClassModal').classList.remove('hidden');
            
            fetch('{{ route("schedule.current-class") }}')
                .then(response => response.json())
                .then(data => {
                    const modalContent = document.getElementById('modalContent');
                    const modalTitle = document.getElementById('modalTitle');
                    
                    if (data.current_class) {
                        const classInfo = data.current_class;
                        modalTitle.textContent = classInfo.is_current ? 'Current Class' : 'Next Class';
                        
                        modalContent.innerHTML = `
                            <div class="text-left">
                                <h4 class="font-medium text-gray-900">${classInfo.batch.name}</h4>
                                <p class="text-gray-600">${classInfo.batch.subject || classInfo.batch.name}</p>
                                <p class="text-sm text-gray-500 mt-2">
                                    ${classInfo.is_current ? 'Ends' : 'Starts'}: ${classInfo.time_until || classInfo.time_remaining}
                                </p>
                                ${classInfo.batch.room ? `<p class="text-sm text-gray-500">Room: ${classInfo.batch.room}</p>` : ''}
                            </div>
                        `;
                    } else {
                        modalTitle.textContent = 'No Classes';
                        modalContent.innerHTML = '<p class="text-gray-500">No current or upcoming classes found.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('modalContent').innerHTML = '<p class="text-red-500">Error loading class information.</p>';
                });
        }
        
        function closeModal() {
            document.getElementById('currentClassModal').classList.add('hidden');
        }

        function showLoading() {
            document.getElementById('loadingOverlay').classList.remove('hidden');
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').classList.add('hidden');
        }

        function refreshSchedule() {
            showLoading();
            window.location.reload();
        }

        function printSchedule() {
            // Hide non-printable elements
            const nonPrintable = document.querySelectorAll('.no-print, button, .bg-gray-50');
            nonPrintable.forEach(el => el.style.display = 'none');
            
            // Print
            window.print();
            
            // Restore elements
            nonPrintable.forEach(el => el.style.display = '');
        }

        function exportSchedule() {
            // This would typically integrate with a PDF generation service
            alert('PDF export functionality would be implemented here. This could integrate with services like Puppeteer, wkhtmltopdf, or a cloud PDF service.');
        }

        // Auto-refresh every 5 minutes to keep current class highlighting accurate
        setInterval(() => {
            const currentCells = document.querySelectorAll('.current-class, .next-class');
            if (currentCells.length > 0) {
                // Only refresh if there are current/next class indicators
                fetch('{{ route("schedule.current-class") }}')
                    .then(response => response.json())
                    .then(data => {
                        // Update highlighting based on current time
                        // This is a simplified version - in a real app you might want to update the entire component
                        console.log('Schedule status updated');
                    })
                    .catch(error => console.error('Auto-refresh error:', error));
            }
        }, 300000); // 5 minutes

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 'p':
                        e.preventDefault();
                        printSchedule();
                        break;
                    case 'r':
                        e.preventDefault();
                        refreshSchedule();
                        break;
                }
            }
            
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            
            .schedule-table-container {
                font-size: 12px;
            }
            
            .schedule-table-container table {
                page-break-inside: avoid;
            }
            
            .schedule-table-container .class-item {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</x-app-layout>