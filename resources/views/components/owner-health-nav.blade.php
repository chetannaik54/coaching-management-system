@props(['active' => false])

@if(auth()->user()->hasRole('owner'))
<div class="bg-gray-50 border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex space-x-8 overflow-x-auto py-3">
            
            <!-- 1. DASHBOARD -->
            <a href="{{ route('owner.dashboard') }}" 
               class="flex items-center px-3 py-2 text-sm font-medium rounded-md whitespace-nowrap
                      {{ request()->routeIs('owner.dashboard') ? 'bg-blue-100 text-blue-700' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                Health Dashboard
            </a>

            <!-- 2. REVENUE & FINANCE -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" 
                        class="flex items-center px-3 py-2 text-sm font-medium rounded-md whitespace-nowrap
                               {{ request()->routeIs('owner.revenue.*') ? 'bg-green-100 text-green-700' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                    Revenue & Finance
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" 
                     class="absolute z-10 mt-2 w-56 bg-white rounded-md shadow-lg border border-gray-200">
                    <div class="py-1">
                        <a href="{{ route('owner.revenue.fee-overview') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Fee Overview</a>
                        <a href="{{ route('owner.revenue.forecast') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Revenue Forecast</a>
                        <a href="{{ route('owner.revenue.defaulters') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Fee Defaulters</a>
                        <a href="{{ route('owner.revenue.discounts-waivers') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Discounts & Waivers</a>
                        <a href="{{ route('owner.revenue.payment-modes') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Payment Modes Split</a>
                    </div>
                </div>
            </div>

            <!-- 3. STUDENTS -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" 
                        class="flex items-center px-3 py-2 text-sm font-medium rounded-md whitespace-nowrap
                               {{ request()->routeIs('owner.students.*') ? 'bg-purple-100 text-purple-700' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                    </svg>
                    Students
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" 
                     class="absolute z-10 mt-2 w-56 bg-white rounded-md shadow-lg border border-gray-200">
                    <div class="py-1">
                        <a href="{{ route('owner.students.all-students') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">All Students</a>
                        <a href="{{ route('owner.students.churn-risk') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Churn Risk List</a>
                        <a href="{{ route('owner.students.attendance-trends') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Attendance Trends</a>
                        <a href="{{ route('owner.students.academic-progress') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Academic Progress</a>
                    </div>
                </div>
            </div>

            <!-- 4. BATCHES & OPERATIONS -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" 
                        class="flex items-center px-3 py-2 text-sm font-medium rounded-md whitespace-nowrap
                               {{ request()->routeIs('owner.batches.*') ? 'bg-indigo-100 text-indigo-700' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    Batches & Operations
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" 
                     class="absolute z-10 mt-2 w-56 bg-white rounded-md shadow-lg border border-gray-200">
                    <div class="py-1">
                        <a href="{{ route('owner.batches.batch-health') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Batch Health</a>
                        <a href="{{ route('owner.batches.capacity') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Batch Capacity</a>
                        <a href="{{ route('owner.batches.timetable') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Timetable</a>
                        <a href="{{ route('owner.batches.comparison') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Batch Comparison</a>
                    </div>
                </div>
            </div>

            <!-- 5. TEACHERS -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" 
                        class="flex items-center px-3 py-2 text-sm font-medium rounded-md whitespace-nowrap
                               {{ request()->routeIs('owner.teachers.*') ? 'bg-orange-100 text-orange-700' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Teachers
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" 
                     class="absolute z-10 mt-2 w-56 bg-white rounded-md shadow-lg border border-gray-200">
                    <div class="py-1">
                        <a href="{{ route('owner.teachers.overview') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Teacher Overview</a>
                        <a href="{{ route('owner.teachers.dependency') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dependency Index</a>
                        <a href="{{ route('owner.teachers.effectiveness') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Teacher Effectiveness</a>
                        <a href="{{ route('owner.teachers.risk-alerts') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Risk Alerts</a>
                        <a href="{{ route('owner.teachers.content-coverage') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Content Coverage</a>
                    </div>
                </div>
            </div>

            <!-- 6. ENQUIRIES & ADMISSIONS -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" 
                        class="flex items-center px-3 py-2 text-sm font-medium rounded-md whitespace-nowrap
                               {{ request()->routeIs('owner.enquiries.*') ? 'bg-pink-100 text-pink-700' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Enquiries & Admissions
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" 
                     class="absolute z-10 mt-2 w-56 bg-white rounded-md shadow-lg border border-gray-200">
                    <div class="py-1">
                        <a href="{{ route('owner.enquiries.leads-inbox') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Leads Inbox</a>
                        <a href="{{ route('owner.enquiries.conversion-funnel') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Conversion Funnel</a>
                        <a href="{{ route('owner.enquiries.counsellor-performance') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Counsellor Performance</a>
                        <a href="{{ route('owner.enquiries.source-roi') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Source ROI</a>
                    </div>
                </div>
            </div>

            <!-- More menu for remaining items -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" 
                        class="flex items-center px-3 py-2 text-sm font-medium rounded-md whitespace-nowrap text-gray-600 hover:text-gray-900 hover:bg-gray-100">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                    </svg>
                    More
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false" 
                     class="absolute z-10 mt-2 w-64 bg-white rounded-md shadow-lg border border-gray-200 right-0">
                    <div class="py-1">
                        <div class="px-4 py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Communication</div>
                        <a href="{{ route('owner.communication.broadcasts') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Broadcasts</a>
                        <a href="{{ route('owner.communication.automated-messages') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Automated Messages</a>
                        
                        <div class="border-t border-gray-100 my-1"></div>
                        <div class="px-4 py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Reports & Analytics</div>
                        <a href="{{ route('owner.reports.monthly-business') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Monthly Business Report</a>
                        <a href="{{ route('owner.reports.custom-exports') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Custom Exports</a>
                        
                        <div class="border-t border-gray-100 my-1"></div>
                        <div class="px-4 py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Settings & Control</div>
                        <a href="{{ route('owner.settings.institute-settings') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Institute Settings</a>
                        <a href="{{ route('owner.settings.roles-permissions') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Roles & Permissions</a>
                        
                        <div class="border-t border-gray-100 my-1"></div>
                        <div class="px-4 py-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Audit & History</div>
                        <a href="{{ route('owner.audit.activity-log') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Activity Log</a>
                        <a href="{{ route('owner.audit.fee-edits-history') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Fee Edits History</a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endif