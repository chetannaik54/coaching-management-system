@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Lead Analytics</h1>
                <p class="text-gray-600 mt-1">Comprehensive lead performance and conversion tracking</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('leads.analytics.export', request()->query()) }}" 
                   class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                    Export Data
                </a>
                <a href="{{ route('leads.index') }}" 
                   class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back to Leads
                </a>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <form method="GET" class="flex items-end gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                    <input type="date" name="start_date" id="start_date" 
                           value="{{ request('start_date', now()->subDays(30)->format('Y-m-d')) }}"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                    <input type="date" name="end_date" id="end_date" 
                           value="{{ request('end_date', now()->format('Y-m-d')) }}"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Apply Filter
                </button>
            </form>
        </div>

        <!-- Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Total Leads</div>
                <div class="text-3xl font-bold text-gray-900 mt-2">{{ $analytics['overview']['total_leads'] }}</div>
                <div class="text-sm text-gray-500 mt-1">
                    {{ $analytics['overview']['active_leads'] }} active
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Converted</div>
                <div class="text-3xl font-bold text-green-600 mt-2">{{ $analytics['overview']['converted_leads'] }}</div>
                <div class="text-sm text-green-500 mt-1">
                    {{ $analytics['overview']['conversion_rate'] }}% conversion rate
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Lost</div>
                <div class="text-3xl font-bold text-red-600 mt-2">{{ $analytics['overview']['lost_leads'] }}</div>
                <div class="text-sm text-red-500 mt-1">
                    {{ $analytics['overview']['loss_rate'] }}% loss rate
                </div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Follow-ups Due</div>
                <div class="text-3xl font-bold text-yellow-600 mt-2">{{ $analytics['follow_up_analysis']['overdue_follow_ups'] }}</div>
                <div class="text-sm text-yellow-500 mt-1">
                    {{ $analytics['follow_up_analysis']['due_today'] }} due today
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Conversion Funnel -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Conversion Funnel</h3>
                <div class="space-y-3">
                    @foreach($analytics['conversion_funnel'] as $stage => $data)
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-4 h-4 rounded-full mr-3
                                @if($stage === 'new') bg-blue-500
                                @elseif($stage === 'contacted') bg-yellow-500
                                @elseif($stage === 'interested') bg-green-500
                                @elseif($stage === 'converted') bg-purple-500
                                @else bg-red-500
                                @endif">
                            </div>
                            <span class="text-sm font-medium text-gray-700 capitalize">{{ $stage }}</span>
                        </div>
                        <div class="flex items-center">
                            <span class="text-sm font-bold text-gray-900 mr-2">{{ $data['count'] }}</span>
                            <span class="text-xs text-gray-500">({{ $data['percentage'] }}%)</span>
                        </div>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="h-2 rounded-full
                            @if($stage === 'new') bg-blue-500
                            @elseif($stage === 'contacted') bg-yellow-500
                            @elseif($stage === 'interested') bg-green-500
                            @elseif($stage === 'converted') bg-purple-500
                            @else bg-red-500
                            @endif"
                            style="width: {{ $data['percentage'] }}%">
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Performance Metrics -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Performance Metrics</h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Avg. Conversion Time</span>
                        <span class="text-sm font-medium text-gray-900">
                            {{ $analytics['performance_metrics']['avg_conversion_time_days'] }} days
                        </span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Avg. First Contact Time</span>
                        <span class="text-sm font-medium text-gray-900">
                            {{ $analytics['performance_metrics']['avg_first_contact_time_hours'] }} hours
                        </span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Lead Quality Score</span>
                        <span class="text-sm font-medium text-gray-900">
                            {{ $analytics['performance_metrics']['lead_quality_score'] }}/100
                        </span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Leads per Day</span>
                        <span class="text-sm font-medium text-gray-900">
                            {{ $analytics['performance_metrics']['leads_per_day'] }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Source Analysis -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Lead Sources Performance</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Source</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Total</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Converted</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Lost</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Active</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Conversion Rate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($analytics['source_analysis'] as $source => $data)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900 capitalize">
                                {{ str_replace(['_', '-'], ' ', $source) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $data['total'] }}</td>
                            <td class="px-6 py-4 text-sm text-green-600">{{ $data['converted'] }}</td>
                            <td class="px-6 py-4 text-sm text-red-600">{{ $data['lost'] }}</td>
                            <td class="px-6 py-4 text-sm text-blue-600">{{ $data['active'] }}</td>
                            <td class="px-6 py-4 text-sm">
                                <div class="flex items-center">
                                    <span class="text-gray-900 font-medium">{{ $data['conversion_rate'] }}%</span>
                                    <div class="ml-2 w-16 bg-gray-200 rounded-full h-2">
                                        <div class="bg-green-500 h-2 rounded-full" 
                                             style="width: {{ min($data['conversion_rate'], 100) }}%"></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <a href="{{ route('leads.analytics.conversion-tracking') }}" 
               class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition-shadow">
                <h4 class="text-lg font-medium text-gray-900 mb-2">Conversion Tracking</h4>
                <p class="text-gray-600 text-sm">Detailed conversion funnel analysis and trends</p>
            </a>
            <a href="{{ route('leads.analytics.source-analysis') }}" 
               class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition-shadow">
                <h4 class="text-lg font-medium text-gray-900 mb-2">Source Analysis</h4>
                <p class="text-gray-600 text-sm">Deep dive into lead source performance</p>
            </a>
            <a href="{{ route('leads.analytics.pipeline-forecast') }}" 
               class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition-shadow">
                <h4 class="text-lg font-medium text-gray-900 mb-2">Pipeline Forecast</h4>
                <p class="text-gray-600 text-sm">Predict future conversions and revenue</p>
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-refresh data every 5 minutes
    setInterval(function() {
        if (document.visibilityState === 'visible') {
            location.reload();
        }
    }, 300000);
</script>
@endpush