# Navigation Menu Updates

## Student Portal Navigation Items to Add

Add these menu items to the student navigation in `resources/views/layouts/navigation.blade.php`:

```blade
<!-- Student Features Menu -->
@if(auth()->user()->hasRole('student'))
    <!-- Certificates -->
    <x-nav-link :href="route('student.certificates')" :active="request()->routeIs('student.certificates')">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
        </svg>
        {{ __('Certificates') }}
    </x-nav-link>

    <!-- Leaderboard -->
    <x-nav-link :href="route('student.leaderboard')" :active="request()->routeIs('student.leaderboard')">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
        </svg>
        {{ __('Leaderboard') }}
    </x-nav-link>

    <!-- Support / Helpdesk -->
    <x-nav-link :href="route('student.helpdesk')" :active="request()->routeIs('student.helpdesk*')">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        {{ __('Support') }}
    </x-nav-link>

    <!-- Referral & Offers -->
    <x-nav-link :href="route('student.referral')" :active="request()->routeIs('student.referral')">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        {{ __('Referral & Offers') }}
    </x-nav-link>
@endif
```

## Mobile Navigation Items

Add to mobile responsive navigation in the same file:

```blade
<!-- Student Features Mobile Navigation -->
@if(auth()->user()->hasRole('student'))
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
```

## Dashboard Cards

Add these cards to the student dashboard (`resources/views/student/dashboard.blade.php`):

```blade
<!-- Quick Access Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <!-- Certificates Card -->
    <a href="{{ route('student.certificates') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
        <div class="p-6">
            <div class="flex items-center">
                <div class="text-3xl mr-4">🏆</div>
                <div>
                    <p class="text-sm text-gray-600">Certificates</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $certificateCount ?? 0 }}</p>
                </div>
            </div>
        </div>
    </a>

    <!-- Leaderboard Card -->
    <a href="{{ route('student.leaderboard') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
        <div class="p-6">
            <div class="flex items-center">
                <div class="text-3xl mr-4">🎮</div>
                <div>
                    <p class="text-sm text-gray-600">Your Rank</p>
                    <p class="text-2xl font-bold text-gray-900">#{{ $studentRank ?? 'N/A' }}</p>
                </div>
            </div>
        </div>
    </a>

    <!-- Support Card -->
    <a href="{{ route('student.helpdesk') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
        <div class="p-6">
            <div class="flex items-center">
                <div class="text-3xl mr-4">🆘</div>
                <div>
                    <p class="text-sm text-gray-600">Open Tickets</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $openTickets ?? 0 }}</p>
                </div>
            </div>
        </div>
    </a>

    <!-- Referral Card -->
    <a href="{{ route('student.referral') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
        <div class="p-6">
            <div class="flex items-center">
                <div class="text-3xl mr-4">🎁</div>
                <div>
                    <p class="text-sm text-gray-600">Referral Bonus</p>
                    <p class="text-2xl font-bold text-green-600">₹{{ $referralBonus ?? 0 }}</p>
                </div>
            </div>
        </div>
    </a>
</div>
```

## Menu Structure

### Student Portal Menu Order
1. My Classes
2. Schedule
3. My Attendance
4. Assignments
5. Tests
6. Results
7. Study Materials
8. Doubts
9. My Fees
10. **Certificates** ← NEW
11. **Leaderboard** ← NEW
12. **Support** ← NEW
13. **Referral & Offers** ← NEW

## Icons Used

- **Certificates**: Trophy/Badge icon 🏆
- **Leaderboard**: Lightning/Ranking icon 🎮
- **Support**: Help/Support icon 🆘
- **Referral**: Gift/Offer icon 🎁

## Color Scheme

- **Certificates**: Blue/Purple gradient
- **Leaderboard**: Purple/Orange gradient
- **Support**: Blue/Cyan gradient
- **Referral**: Green/Yellow gradient

## Implementation Steps

1. Update `resources/views/layouts/navigation.blade.php` with new menu items
2. Update student dashboard with quick access cards
3. Add route links to any existing student menu components
4. Test navigation on desktop and mobile views
5. Verify active state highlighting works correctly

## Notes

- All routes are protected with `role:student` middleware
- Active state uses `request()->routeIs()` for highlighting
- Icons use SVG for consistency with existing design
- Mobile navigation uses responsive components
- All links include proper accessibility attributes
