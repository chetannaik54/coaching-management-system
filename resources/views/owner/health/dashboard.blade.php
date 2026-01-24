<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Institute Health Dashboard
                </h2>
                <p class="text-sm text-gray-600 mt-1">Is my institute healthy today and what do I need to fix?</p>
            </div>
            <div class="text-right">
                <div class="text-xs text-gray-500">Last updated</div>
                <div class="text-sm font-medium">{{ $healthScore['last_updated'] }}</div>
            </div>
        </div>
    </x-slot>

    <!-- Owner Health Navigation -->
    <x-owner-health-nav />

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- HEALTH SCORE - The Answer -->
            <div class="bg-white rounded-lg shadow-lg p-8">
                <div class="text-center">
                    <div class="flex items-center justify-center mb-4">
                        <div class="relative w-32 h-32">
                            <!-- Health Score Circle -->
                            <svg class="w-32 h-32 transform -rotate-90" viewBox="0 0 120 120">
                                <circle cx="60" cy="60" r="50" stroke="#e5e7eb" stroke-width="8" fill="none"/>
                                <circle cx="60" cy="60" r="50" 
                                    stroke="{{ $healthScore['status'] === 'excellent' ? '#10b981' : ($healthScore['status'] === 'good' ? '#3b82f6' : ($healthScore['status'] === 'warning' ? '#f59e0b' : '#ef4444')) }}" 
                                    stroke-width="8" 
                                    fill="none"
                                    stroke-dasharray="{{ 2 * pi() * 50 }}"
                                    stroke-dashoffset="{{ 2 * pi() * 50 * (1 - $healthScore['overall_score'] / 100) }}"
                                    stroke-linecap="round"/>
                            </svg>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="text-center">
                                    <div class="text-3xl font-bold text-gray-900">{{ $healthScore['overall_score'] }}</div>
                                    <div class="text-xs text-gray-500">/ 100</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h3 class="text-2xl font-bold mb-2
                        {{ $healthScore['status'] === 'excellent' ? 'text-green-600' : '' }}
                        {{ $healthScore['status'] === 'good' ? 'text-blue-600' : '' }}
                        {{ $healthScore['status'] === 'warning' ? 'text-yellow-600' : '' }}
                        {{ $healthScore['status'] === 'critical' ? 'text-red-600' : '' }}">
                        @if($healthScore['status'] === 'excellent')
                            🎉 Excellent Health
                        @elseif($healthScore['status'] === 'good')
                            👍 Good Health
                        @elseif($healthScore['status'] === 'warning')
                            ⚠️ Needs Attention
                        @else
                            🚨 Critical Issues
                        @endif
                    </h3>
                    
                    <p class="text-gray-600 mb-6">
                        @if($healthScore['status'] === 'excellent')
                            Your institute is performing excellently across all metrics. Keep up the great work!
                        @elseif($healthScore['status'] === 'good')
                            Your institute is in good health with minor areas for improvement.
                        @elseif($healthScore['status'] === 'warning')
                            Your institute needs attention in several areas. Review action items below.
                        @else
                            Your institute has critical issues that need immediate attention.
                        @endif
                    </p>

                    <!-- Health Breakdown -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="text-center p-3 bg-gray-50 rounded-lg">
                            <div class="text-lg font-semibold text-gray-900">{{ $healthScore['metrics']['revenue_health']['score'] }}</div>
                            <div class="text-xs text-gray-600">Revenue Health</div>
                            @if(count($healthScore['metrics']['revenue_health']['issues']) > 0)
                                <div class="text-xs text-red-500 mt-1">{{ count($healthScore['metrics']['revenue_health']['issues']) }} issues</div>
                            @endif
                        </div>
                        <div class="text-center p-3 bg-gray-50 rounded-lg">
                            <div class="text-lg font-semibold text-gray-900">{{ $healthScore['metrics']['student_health']['score'] }}</div>
                            <div class="text-xs text-gray-600">Student Health</div>
                            @if(count($healthScore['metrics']['student_health']['issues']) > 0)
                                <div class="text-xs text-red-500 mt-1">{{ count($healthScore['metrics']['student_health']['issues']) }} issues</div>
                            @endif
                        </div>
                        <div class="text-center p-3 bg-gray-50 rounded-lg">
                            <div class="text-lg font-semibold text-gray-900">{{ $healthScore['metrics']['operational_health']['score'] }}</div>
                            <div class="text-xs text-gray-600">Operations</div>
                            @if(count($healthScore['metrics']['operational_health']['issues']) > 0)
                                <div class="text-xs text-red-500 mt-1">{{ count($healthScore['metrics']['operational_health']['issues']) }} issues</div>
                            @endif
                        </div>
                        <div class="text-center p-3 bg-gray-50 rounded-lg">
                            <div class="text-lg font-semibold text-gray-900">{{ $healthScore['metrics']['growth_health']['score'] }}</div>
                            <div class="text-xs text-gray-600">Growth</div>
                            @if(count($healthScore['metrics']['growth_health']['issues']) > 0)
                                <div class="text-xs text-red-500 mt-1">{{ count($healthScore['metrics']['growth_health']['issues']) }} issues</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- TODAY'S ACTION ITEMS - What to Fix -->
            @if(count($actionItems) > 0)
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">🎯 Today's Action Items</h3>
                <div class="space-y-3">
                    @foreach($actionItems as $action)
                    <div class="flex items-center justify-between p-4 border rounded-lg
                        {{ $action['priority'] === 'high' ? 'border-red-200 bg-red-50' : '' }}
                        {{ $action['priority'] === 'medium' ? 'border-yellow-200 bg-yellow-50' : '' }}
                        {{ $action['priority'] === 'low' ? 'border-blue-200 bg-blue-50' : '' }}">
                        <div class="flex items-center space-x-3">
                            <div class="flex-shrink-0">
                                @if($action['priority'] === 'high')
                                    <div class="w-3 h-3 bg-red-500 rounded-full"></div>
                                @elseif($action['priority'] === 'medium')
                                    <div class="w-3 h-3 bg-yellow-500 rounded-full"></div>
                                @else
                                    <div class="w-3 h-3 bg-blue-500 rounded-full"></div>
                                @endif
                            </div>
                            <div>
                                <div class="font-medium text-gray-900">{{ $action['title'] }}</div>
                                <div class="text-sm text-gray-600">{{ $action['description'] }}</div>
                            </div>
                        </div>
                        <div class="flex items-center space-x-3">
                            @if(isset($action['count']))
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $action['priority'] === 'high' ? 'bg-red-100 text-red-800' : '' }}
                                {{ $action['priority'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                {{ $action['priority'] === 'low' ? 'bg-blue-100 text-blue-800' : '' }}">
                                {{ $action['count'] }}
                            </span>
                            @endif
                            <a href="{{ $action['action_url'] }}" 
                               class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded text-white
                                {{ $action['priority'] === 'high' ? 'bg-red-600 hover:bg-red-700' : '' }}
                                {{ $action['priority'] === 'medium' ? 'bg-yellow-600 hover:bg-yellow-700' : '' }}
                                {{ $action['priority'] === 'low' ? 'bg-blue-600 hover:bg-blue-700' : '' }}">
                                Fix Now
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- KEY METRICS GRID -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                
                <!-- Revenue at Risk -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-sm font-medium text-gray-600">Revenue at Risk</h4>
                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-gray-900 mb-2">
                        ₹{{ number_format($revenueAtRisk['total_at_risk']) }}
                    </div>
                    <div class="text-sm text-gray-600 mb-3">
                        {{ $revenueAtRisk['student_count'] }} students (next 30 days)
                    </div>
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="text-red-600">High Risk</span>
                            <span>₹{{ number_format($revenueAtRisk['risk_breakdown']['high_risk']) }}</span>
                        </div>
                        <div class="flex justify-between text-xs">
                            <span class="text-yellow-600">Medium Risk</span>
                            <span>₹{{ number_format($revenueAtRisk['risk_breakdown']['medium_risk']) }}</span>
                        </div>
                        <div class="flex justify-between text-xs">
                            <span class="text-green-600">Low Risk</span>
                            <span>₹{{ number_format($revenueAtRisk['risk_breakdown']['low_risk']) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Expected Collection -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-sm font-medium text-gray-600">Expected Collection</h4>
                        <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-gray-900 mb-2">
                        ₹{{ number_format($expectedCollection['expected_amount']) }}
                    </div>
                    <div class="text-sm text-gray-600 mb-3">
                        {{ $expectedCollection['confidence_level'] }}% confidence (30 days)
                    </div>
                    <div class="text-xs text-gray-500">
                        Total Due: ₹{{ number_format($expectedCollection['total_due']) }}
                    </div>
                </div>

                <!-- Students at Churn Risk -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-sm font-medium text-gray-600">Churn Risk Students</h4>
                        <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-gray-900 mb-2">
                        {{ $healthScore['metrics']['student_health']['churn_risk'] }}%
                    </div>
                    <div class="text-sm text-gray-600 mb-3">
                        Students with attendance < 75%
                    </div>
                    <a href="{{ route('owner.students.churn-risk') }}" class="text-xs text-blue-600 hover:text-blue-800">
                        View Details →
                    </a>
                </div>

                <!-- Batch Health Snapshot -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-sm font-medium text-gray-600">Batch Health</h4>
                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    </div>
                    <div class="text-2xl font-bold text-gray-900 mb-2">
                        {{ $batchHealth['health_percentage'] }}%
                    </div>
                    <div class="text-sm text-gray-600 mb-3">
                        {{ $batchHealth['healthy'] }}/{{ $batchHealth['total_batches'] }} batches healthy
                    </div>
                    <div class="flex space-x-2 text-xs">
                        <span class="text-green-600">{{ $batchHealth['healthy'] }} Good</span>
                        <span class="text-yellow-600">{{ $batchHealth['warning'] }} Warning</span>
                        <span class="text-red-600">{{ $batchHealth['critical'] }} Critical</span>
                    </div>
                </div>
            </div>

            <!-- QUICK NAVIGATION -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Navigation</h3>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <a href="{{ route('owner.revenue.fee-overview') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-blue-300 hover:bg-blue-50 transition">
                        <svg class="w-8 h-8 text-blue-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Revenue</span>
                        <span class="text-xs text-gray-500">& Finance</span>
                    </a>
                    
                    <a href="{{ route('owner.students.all-students') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-green-300 hover:bg-green-50 transition">
                        <svg class="w-8 h-8 text-green-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Students</span>
                        <span class="text-xs text-gray-500">Management</span>
                    </a>
                    
                    <a href="{{ route('owner.batches.batch-health') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-purple-300 hover:bg-purple-50 transition">
                        <svg class="w-8 h-8 text-purple-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Batches</span>
                        <span class="text-xs text-gray-500">& Operations</span>
                    </a>
                    
                    <a href="{{ route('owner.teachers.overview') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-orange-300 hover:bg-orange-50 transition">
                        <svg class="w-8 h-8 text-orange-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Teachers</span>
                        <span class="text-xs text-gray-500">Performance</span>
                    </a>
                    
                    <a href="{{ route('owner.enquiries.leads-inbox') }}" 
                       class="flex flex-col items-center p-4 border border-gray-200 rounded-lg hover:border-indigo-300 hover:bg-indigo-50 transition">
                        <svg class="w-8 h-8 text-indigo-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span class="text-sm font-medium text-gray-900">Enquiries</span>
                        <span class="text-xs text-gray-500">& Admissions</span>
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>