<nav x-data="{ open: false }" class="bg-white shadow-sm border-b border-gray-200">
    <!-- Primary Navigation Menu -->
    <div class="max-w-12xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center">
                        <div class="w-20 flex items-center justify-center">
                            <x-application-logo />
                        </div>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ml-10 sm:flex">
                    <!-- Dashboard -->
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v6H8V5z"></path>
                        </svg>
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    <!-- Students -->
                    @can('students.view')
                        <x-nav-link :href="route('students.index')" :active="request()->routeIs('students.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                            {{ __('Students') }}
                        </x-nav-link>
                    @endcan

                    <!-- My Classes (Student only) -->
                    @if(auth()->user()->hasRole('student'))
                        <x-nav-link :href="route('student.classes')" :active="request()->routeIs('student.classes')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            {{ __('My Classes') }}
                        </x-nav-link>
                    @endif

                    <!-- Schedule (Student only) -->
                    @if(auth()->user()->hasRole('student'))
                        <x-nav-link :href="route('student.schedule')" :active="request()->routeIs('student.schedule')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 4v10a2 2 0 002 2h4a2 2 0 002-2V11m-6 0h6m-6 0l-1.5-1.5m7.5 1.5L16.5 9.5"></path>
                            </svg>
                            {{ __('Schedule') }}
                        </x-nav-link>
                    @endif

                    <!-- Assignments (Student only) -->
                    @if(auth()->user()->hasRole('student'))
                        <x-nav-link :href="route('student.assignments')" :active="request()->routeIs('student.assignments')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                            </svg>
                            {{ __('Assignments') }}
                        </x-nav-link>
                    @endif

                    <!-- Tests (Student only) -->
                    @if(auth()->user()->hasRole('student'))
                        <x-nav-link :href="route('student.tests.index')" :active="request()->routeIs('student.tests.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            {{ __('Tests') }}
                        </x-nav-link>
                    @endif

                    <!-- My Attendance (Student only) -->
                    @if(auth()->user()->hasRole('student'))
                        <x-nav-link :href="route('student.attendance')" :active="request()->routeIs('student.attendance')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            {{ __('Attendance') }}
                        </x-nav-link>
                    @endif

                    <!-- Certificates (Student only) -->
                    @if(auth()->user()->hasRole('student'))
                        <x-nav-link :href="route('student.certificates')" :active="request()->routeIs('student.certificates')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                            </svg>
                            {{ __('Certificates') }}
                        </x-nav-link>

                        <!-- Leaderboard (Student only) -->
                        <x-nav-link :href="route('student.leaderboard')" :active="request()->routeIs('student.leaderboard')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                            {{ __('Leaderboard') }}
                        </x-nav-link>

                        <!-- Support (Student only) -->
                        <x-nav-link :href="route('student.support.index')" :active="request()->routeIs('student.support*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            {{ __('Support') }}
                        </x-nav-link>

                        <!-- Analytics (Student only) -->
                        <x-nav-link :href="route('student.analytics.index')" :active="request()->routeIs('student.analytics*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            {{ __('Analytics') }}
                        </x-nav-link>

                        <!-- Payments (Student only) -->
                        <x-nav-link :href="route('student.payments.index')" :active="request()->routeIs('student.payments*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                            </svg>
                            {{ __('Payments') }}
                        </x-nav-link>

                        <!-- Referral & Offers (Student only) -->
                        <x-nav-link :href="route('student.referral')" :active="request()->routeIs('student.referral')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            {{ __('Referral & Offers') }}
                        </x-nav-link>
                    @endif

                    <!-- Teacher Menu Items -->
                    @if(auth()->user()->hasRole('teacher'))
                        <x-nav-link :href="route('teacher.batches')" :active="request()->routeIs('teacher.batches')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            {{ __('Batches') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.schedule')" :active="request()->routeIs('teacher.schedule')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 4v10a2 2 0 002 2h4a2 2 0 002-2V11m-6 0h6m-6 0l-1.5-1.5m7.5 1.5L16.5 9.5"></path>
                            </svg>
                            {{ __('Schedule') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.assignments')" :active="request()->routeIs('teacher.assignments')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                            </svg>
                            {{ __('Assignments') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.tests.index')" :active="request()->routeIs('teacher.tests.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            {{ __('Tests') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.doubts')" :active="request()->routeIs('teacher.doubts')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            {{ __('Doubts') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.announcements')" :active="request()->routeIs('teacher.announcements')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path>
                            </svg>
                            {{ __('Announcements') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.attendance.todays-classes')" :active="request()->routeIs('teacher.attendance.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            {{ __('Mark Attendance') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.leave-request.index')" :active="request()->routeIs('teacher.leave-request.*') || request()->routeIs('teacher.availability')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            {{ __('Leave Request') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.analytics.index')" :active="request()->routeIs('teacher.analytics.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            {{ __('Analytics') }}
                        </x-nav-link>

                        <x-nav-link :href="route('teacher.question-bank.index')" :active="request()->routeIs('teacher.question-bank.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            {{ __('Question Bank') }}
                        </x-nav-link>
                    @endif

                    <!-- Admin Menu Items -->
                    @if(auth()->user()->hasRole('admin'))
                        <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-3h-6a2 2 0 00-2 2z"></path>
                            </svg>
                            {{ __('Admin') }}
                        </x-nav-link>

                        <x-nav-link :href="route('admin.users.students')" :active="request()->routeIs('admin.users.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                            {{ __('Users') }}
                        </x-nav-link>

                        <x-nav-link :href="route('admin.academic.batches')" :active="request()->routeIs('admin.academic.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            {{ __('Academic') }}
                        </x-nav-link>

                        <x-nav-link :href="route('admin.attendance.student')" :active="request()->routeIs('admin.attendance.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            {{ __('Attendance') }}
                        </x-nav-link>

                        <x-nav-link :href="route('admin.fees.collection')" :active="request()->routeIs('admin.fees.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            {{ __('Fees') }}
                        </x-nav-link>

                        <x-nav-link :href="route('admin.reports.attendance')" :active="request()->routeIs('admin.reports.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            {{ __('Reports') }}
                        </x-nav-link>

                        <x-nav-link :href="route('admin.settings.institute-profile')" :active="request()->routeIs('admin.settings.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            {{ __('Settings') }}
                        </x-nav-link>
                    @endif

                    <!-- Owner Menu Items -->
                    @if(auth()->user()->hasRole('owner'))
                        <x-nav-link :href="route('owner.dashboard')" :active="request()->routeIs('owner.dashboard')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                            {{ __('Owner') }}
                        </x-nav-link>

                        <x-nav-link :href="route('owner.business.revenue-analytics')" :active="request()->routeIs('owner.business.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            {{ __('Business') }}
                        </x-nav-link>

                        <x-nav-link :href="route('owner.branches.list')" :active="request()->routeIs('owner.branches.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            {{ __('Branches') }}
                        </x-nav-link>

                        <x-nav-link :href="route('owner.users.admins')" :active="request()->routeIs('owner.users.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                            {{ __('Users') }}
                        </x-nav-link>

                        <x-nav-link :href="route('owner.academic.batch-performance')" :active="request()->routeIs('owner.academic.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C6.228 6.228 2 10.228 2 15s4.228 8.772 10 8.772c5.772 0 10-3.94 10-8.772 0-4.772-4.228-8.747-10-8.747z"></path>
                            </svg>
                            {{ __('Academic') }}
                        </x-nav-link>

                        <x-nav-link :href="route('owner.fees.collections-report')" :active="request()->routeIs('owner.fees.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            {{ __('Fees') }}
                        </x-nav-link>

                        <x-nav-link :href="route('owner.reports.export')" :active="request()->routeIs('owner.reports.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            {{ __('Reports') }}
                        </x-nav-link>

                        <x-nav-link :href="route('owner.settings.academic-year-setup')" :active="request()->routeIs('owner.settings.*')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            {{ __('Settings') }}
                        </x-nav-link>
                    @endif

                    <!-- Batches -->
                    @if(Route::has('batches.index'))
                        @can('batches.view')
                            <x-nav-link :href="route('batches.index')" :active="request()->routeIs('batches.*')">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                                {{ __('Batches') }}
                            </x-nav-link>
                        @endcan
                    @endif

                    <!-- Attendance -->
                    @if(Route::has('attendance.index'))
                        @can('attendance.view')
                            <x-nav-link :href="route('attendance.index')" :active="request()->routeIs('attendance.*')">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                                </svg>
                                {{ __('Attendance') }}
                            </x-nav-link>
                        @endcan
                    @endif

                    <!-- Fees -->
                    @if(Route::has('fees.index'))
                        @can('fees.view')
                            <x-nav-link :href="route('fees.index')" :active="request()->routeIs('fees.*')">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                {{ __('Fees') }}
                            </x-nav-link>
                        @endcan
                    @endif

                    <!-- Leads -->
                    @if(Route::has('leads.index'))
                        @can('leads.view')
                            <x-nav-link :href="route('leads.index')" :active="request()->routeIs('leads.*')">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                                {{ __('Leads') }}
                            </x-nav-link>
                        @endcan
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ml-6">
                <!-- Branch Selector (for owners) -->
                @if(auth()->user()->hasRole('owner'))
                    <div class="mr-4">
                        <select class="text-sm border-gray-300 rounded-md focus:border-blue-500 focus:ring-blue-500">
                            <option value="">All Branches</option>
                            <!-- Branch options will be populated dynamically -->
                        </select>
                    </div>
                @endif

                <!-- Notifications -->
                <div class="relative mr-4" x-data="{ open: false, notifications: [], unreadCount: 0 }" 
                     x-init="
                        fetch('{{ route('notifications.index') }}', {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        })
                        .then(response => response.json())
                        .then(data => {
                            notifications = data.notifications;
                            unreadCount = data.unread_count;
                        });
                     ">
                    <button @click="open = !open" 
                            class="p-2 text-gray-400 hover:text-gray-500 focus:outline-none focus:text-gray-500 transition duration-150 ease-in-out relative">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                        <span x-show="unreadCount > 0" 
                              x-text="unreadCount > 99 ? '99+' : unreadCount"
                              class="absolute -top-1 -right-1 block h-5 w-5 rounded-full bg-red-400 text-white text-xs font-medium flex items-center justify-center ring-2 ring-white"></span>
                    </button>

                    <!-- Notification Dropdown -->
                    <div x-show="open" 
                         @click.away="open = false"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-80 bg-white rounded-md shadow-lg ring-1 ring-black ring-opacity-5 z-50">
                        
                        <div class="py-1">
                            <!-- Header -->
                            <div class="px-4 py-3 border-b border-gray-200 flex justify-between items-center">
                                <h3 class="text-sm font-medium text-gray-900">Notifications</h3>
                                <button @click="
                                    fetch('{{ route('notifications.read-all') }}', {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                            'Content-Type': 'application/json'
                                        }
                                    }).then(() => {
                                        notifications.forEach(n => n.read_at = new Date());
                                        unreadCount = 0;
                                    });
                                " 
                                class="text-xs text-blue-600 hover:text-blue-800">Mark all read</button>
                            </div>

                            <!-- Notifications List -->
                            <div class="max-h-96 overflow-y-auto">
                                <template x-for="notification in notifications" :key="notification.id">
                                    <div class="px-4 py-3 hover:bg-gray-50 border-b border-gray-100 cursor-pointer"
                                         @click="
                                            if (!notification.read_at) {
                                                fetch(`/notifications/${notification.id}/read`, {
                                                    method: 'POST',
                                                    headers: {
                                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                        'Content-Type': 'application/json'
                                                    }
                                                }).then(() => {
                                                    notification.read_at = new Date();
                                                    unreadCount = Math.max(0, unreadCount - 1);
                                                });
                                            }
                                            if (notification.data.action_url) {
                                                window.location.href = notification.data.action_url;
                                            }
                                         ">
                                        <div class="flex items-start space-x-3">
                                            <!-- Icon -->
                                            <div class="flex-shrink-0">
                                                <div :class="`w-8 h-8 rounded-full flex items-center justify-center bg-${notification.data.color || 'blue'}-100`">
                                                    <template x-if="notification.data.icon === 'assignment'">
                                                        <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                                                        </svg>
                                                    </template>
                                                    <template x-if="notification.data.icon === 'test'">
                                                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                        </svg>
                                                    </template>
                                                    <template x-if="notification.data.icon === 'announcement'">
                                                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path>
                                                        </svg>
                                                    </template>
                                                </div>
                                            </div>
                                            
                                            <!-- Content -->
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-medium text-gray-900" x-text="notification.data.title"></p>
                                                <p class="text-sm text-gray-600" x-text="notification.data.message"></p>
                                                <p class="text-xs text-gray-500 mt-1" x-text="notification.time_ago"></p>
                                            </div>
                                            
                                            <!-- Unread indicator -->
                                            <div x-show="!notification.read_at" class="flex-shrink-0">
                                                <div class="w-2 h-2 bg-blue-500 rounded-full"></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Empty state -->
                                <div x-show="notifications.length === 0" class="px-4 py-8 text-center">
                                    <svg class="mx-auto h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                                    </svg>
                                    <p class="mt-2 text-sm text-gray-500">No notifications</p>
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="px-4 py-3 border-t border-gray-200">
                                <a href="{{ route('notifications.index') }}" 
                                   class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                                    View all notifications
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-gray-300 rounded-full flex items-center justify-center mr-2">
                                    <span class="text-sm font-medium text-gray-700">
                                        {{ substr(Auth::user()->name, 0, 2) }}
                                    </span>
                                </div>
                                <div class="text-left">
                                    <div class="font-medium text-sm text-gray-800">{{ Auth::user()->name }}</div>
                                    <div class="text-xs text-gray-500 capitalize">{{ Auth::user()->getRoleNames()->first() }}</div>
                                </div>
                            </div>

                            <div class="ml-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        @if(auth()->user()->hasRole('owner') && Route::has('settings.index'))
                            <x-dropdown-link :href="route('settings.index')">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                {{ __('Settings') }}
                            </x-dropdown-link>
                        @endif

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-mr-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            @can('students.view')
                <x-responsive-nav-link :href="route('students.index')" :active="request()->routeIs('students.*')">
                    {{ __('Students') }}
                </x-responsive-nav-link>
            @endcan

            <!-- Student-specific mobile navigation -->
            @if(auth()->user()->hasRole('student'))
                <x-responsive-nav-link :href="route('student.classes')" :active="request()->routeIs('student.classes')">
                    {{ __('My Classes') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('student.schedule')" :active="request()->routeIs('student.schedule')">
                    {{ __('Schedule') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('student.assignments')" :active="request()->routeIs('student.assignments')">
                    {{ __('Assignments') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('student.attendance')" :active="request()->routeIs('student.attendance')">
                    {{ __('Attendance') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('student.fees')" :active="request()->routeIs('student.fees')">
                    {{ __('Fees') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('student.certificates')" :active="request()->routeIs('student.certificates')">
                    {{ __('Certificates') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('student.leaderboard')" :active="request()->routeIs('student.leaderboard')">
                    {{ __('Leaderboard') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('student.helpdesk')" :active="request()->routeIs('student.helpdesk*')">
                    {{ __('Support') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('student.referral')" :active="request()->routeIs('student.referral')">
                    {{ __('Referral & Offers') }}
                </x-responsive-nav-link>
            @endif

            <!-- Teacher-specific mobile navigation -->
            @if(auth()->user()->hasRole('teacher'))
                <x-responsive-nav-link :href="route('teacher.batches')" :active="request()->routeIs('teacher.batches')">
                    {{ __('Batches') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('teacher.schedule')" :active="request()->routeIs('teacher.schedule')">
                    {{ __('Schedule') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('teacher.assignments')" :active="request()->routeIs('teacher.assignments')">
                    {{ __('Assignments') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('teacher.tests')" :active="request()->routeIs('teacher.tests')">
                    {{ __('Tests') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('teacher.doubts')" :active="request()->routeIs('teacher.doubts')">
                    {{ __('Doubts') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('teacher.announcements')" :active="request()->routeIs('teacher.announcements')">
                    {{ __('Announcements') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('teacher.leave-request.index')" :active="request()->routeIs('teacher.leave-request.*') || request()->routeIs('teacher.availability')">
                    {{ __('Leave Request') }}
                </x-responsive-nav-link>
            @endif

            <!-- Admin-specific mobile navigation -->
            @if(auth()->user()->hasRole('admin'))
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                    {{ __('Admin Dashboard') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.users.students')" :active="request()->routeIs('admin.users.*')">
                    {{ __('Users') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.academic.batches')" :active="request()->routeIs('admin.academic.*')">
                    {{ __('Academic') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.attendance.student')" :active="request()->routeIs('admin.attendance.*')">
                    {{ __('Attendance') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.fees.collection')" :active="request()->routeIs('admin.fees.*')">
                    {{ __('Fees') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.reports.attendance')" :active="request()->routeIs('admin.reports.*')">
                    {{ __('Reports') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.settings.institute-profile')" :active="request()->routeIs('admin.settings.*')">
                    {{ __('Settings') }}
                </x-responsive-nav-link>
            @endif

            <!-- Owner-specific mobile navigation -->
            @if(auth()->user()->hasRole('owner'))
                <x-responsive-nav-link :href="route('owner.dashboard')" :active="request()->routeIs('owner.dashboard')">
                    {{ __('Owner Dashboard') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('owner.business.revenue-analytics')" :active="request()->routeIs('owner.business.*')">
                    {{ __('Business') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('owner.branches.list')" :active="request()->routeIs('owner.branches.*')">
                    {{ __('Branches') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('owner.users.admins')" :active="request()->routeIs('owner.users.*')">
                    {{ __('Users') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('owner.academic.batch-performance')" :active="request()->routeIs('owner.academic.*')">
                    {{ __('Academic') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('owner.fees.collections-report')" :active="request()->routeIs('owner.fees.*')">
                    {{ __('Fees') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('owner.reports.export')" :active="request()->routeIs('owner.reports.*')">
                    {{ __('Reports') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('owner.settings.academic-year-setup')" :active="request()->routeIs('owner.settings.*')">
                    {{ __('Settings') }}
                </x-responsive-nav-link>
            @endif

            @if(Route::has('batches.index'))
                @can('batches.view')
                    <x-responsive-nav-link :href="route('batches.index')" :active="request()->routeIs('batches.*')">
                        {{ __('Batches') }}
                    </x-responsive-nav-link>
                @endcan
            @endif

            @if(Route::has('attendance.index'))
                @can('attendance.view')
                    <x-responsive-nav-link :href="route('attendance.index')" :active="request()->routeIs('attendance.*')">
                        {{ __('Attendance') }}
                    </x-responsive-nav-link>
                @endcan
            @endif

            @if(Route::has('fees.index'))
                @can('fees.view')
                    <x-responsive-nav-link :href="route('fees.index')" :active="request()->routeIs('fees.*')">
                        {{ __('Fees') }}
                    </x-responsive-nav-link>
                @endcan
            @endif

            @if(Route::has('leads.index'))
                @can('leads.view')
                    <x-responsive-nav-link :href="route('leads.index')" :active="request()->routeIs('leads.*')">
                        {{ __('Leads') }}
                    </x-responsive-nav-link>
                @endcan
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                <div class="text-xs text-gray-500 capitalize">{{ Auth::user()->getRoleNames()->first() }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                @if(auth()->user()->hasRole('owner') && Route::has('settings.index'))
                    <x-responsive-nav-link :href="route('settings.index')">
                        {{ __('Settings') }}
                    </x-responsive-nav-link>
                @endif

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>