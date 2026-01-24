@extends('layouts.app')

@section('title', 'Fee Reports Dashboard')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Fee Reports Dashboard</h1>
        <p class="text-gray-600 mt-2">Comprehensive fee collection and payment tracking</p>
    </div>

    <!-- Quick Actions -->
    <div class="mb-6 flex flex-wrap gap-4">
        <a href="{{ route('fees.reports.collection') }}" 
           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-chart-bar mr-2"></i>Collection Report
        </a>
        <a href="{{ route('fees.reports.outstanding') }}" 
           class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-exclamation-triangle mr-2"></i>Outstanding Dues
        </a>
        <a href="{{ route('fees.reports.analytics') }}" 
           class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-analytics mr-2"></i>Analytics
        </a>
        @can('fees.manage')
        <form action="{{ route('fees.reports.update-statuses') }}" method="POST" class="inline">
            @csrf
            <button type="submit" 
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200"
                    onclick="return confirm('Update all fee statuses? This may take a few moments.')">
                <i class="fas fa-sync mr-2"></i>Update Statuses
            </button>
        </form>
        @endcan
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Collections -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-rupee-sign text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Total Collected</h3>
                    <p class="text-2xl font-bold text-gray-900">₹{{ number_format($summary['total_collected'], 2) }}</p>
                    <p class="text-sm text-green-600">{{ $summary['collection_percentage'] }}% of total fees</p>
                </div>
            </div>
        </div>

        <!-- Pending Amount -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-clock text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Pending Amount</h3>
                    <p class="text-2xl font-bold text-gray-900">₹{{ number_format($summary['total_pending'], 2) }}</p>
                    <p class="text-sm text-gray-600">{{ $summary['pending_count'] }} pending records</p>
                </div>
            </div>
        </div>

        <!-- Overdue Amount -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-exclamation-triangle text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Overdue Amount</h3>
                    <p class="text-2xl font-bold text-gray-900">₹{{ number_format($summary['total_overdue'], 2) }}</p>
                    <p class="text-sm text-red-600">{{ $summary['overdue_count'] }} overdue records</p>
                </div>
            </div>
        </div>

        <!-- Today's Collections -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-calendar-day text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Today's Collections</h3>
                    <p class="text-2xl font-bold text-gray-900">₹{{ number_format($summary['today_collections'], 2) }}</p>
                    <p class="text-sm text-gray-600">{{ $summary['today_payments_count'] }} payments</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- This Month Stats -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">This Month Summary</h3>
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-gray-600">Collections</span>
                    <span class="font-semibold text-green-600">₹{{ number_format($summary['month_collections'], 2) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600">Payments Count</span>
                    <span class="font-semibold">{{ $summary['month_payments_count'] }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600">Due This Month</span>
                    <span class="font-semibold text-orange-600">₹{{ number_format($summary['due_this_month'], 2) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600">Students with Dues</span>
                    <span class="font-semibold text-red-600">{{ $summary['students_with_dues'] }}</span>
                </div>
            </div>
        </div>

        <!-- Status Distribution -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Status Distribution</h3>
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                        <span class="text-gray-600">Paid</span>
                    </div>
                    <span class="font-semibold">{{ $summary['paid_count'] }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></div>
                        <span class="text-gray-600">Pending</span>
                    </div>
                    <span class="font-semibold">{{ $summary['pending_count'] }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-blue-500 rounded-full mr-2"></div>
                        <span class="text-gray-600">Partial</span>
                    </div>
                    <span class="font-semibold">{{ $summary['partial_count'] }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                        <span class="text-gray-600">Overdue</span>
                    </div>
                    <span class="font-semibold">{{ $summary['overdue_count'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Collections and Overdue Records -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Collections -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Recent Collections</h3>
                <a href="{{ route('fees.reports.collection') }}" class="text-blue-600 hover:text-blue-800 text-sm">
                    View All →
                </a>
            </div>
            
            @if($recentCollections->count() > 0)
                <div class="space-y-3">
                    @foreach($recentCollections as $collection)
                    <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-b-0">
                        <div>
                            <p class="font-medium text-gray-900">{{ $collection->student->name }}</p>
                            <p class="text-sm text-gray-600">{{ $collection->fee->name }}</p>
                            <p class="text-xs text-gray-500">{{ $collection->paid_date->format('d M Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-green-600">₹{{ number_format($collection->paid_amount, 2) }}</p>
                            <p class="text-xs text-gray-500">{{ ucfirst($collection->payment_method) }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 text-center py-4">No recent collections</p>
            @endif
        </div>

        <!-- Overdue Records -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Overdue Payments</h3>
                <a href="{{ route('fees.reports.outstanding', ['overdue_only' => 1]) }}" class="text-red-600 hover:text-red-800 text-sm">
                    View All →
                </a>
            </div>
            
            @if($overdueRecords->count() > 0)
                <div class="space-y-3">
                    @foreach($overdueRecords as $overdue)
                    <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-b-0">
                        <div>
                            <p class="font-medium text-gray-900">{{ $overdue->student->name }}</p>
                            <p class="text-sm text-gray-600">{{ $overdue->fee->name }}</p>
                            <p class="text-xs text-red-500">Due: {{ $overdue->due_date->format('d M Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-red-600">₹{{ number_format($overdue->getRemainingAmount(), 2) }}</p>
                            <p class="text-xs text-gray-500">{{ now()->diffInDays($overdue->due_date) }} days overdue</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 text-center py-4">No overdue payments</p>
            @endif
        </div>
    </div>
</div>

@if(session('status_update_errors'))
<div class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50" id="error-modal">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Status Update Errors</h3>
                <button onclick="document.getElementById('error-modal').style.display='none'" 
                        class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Error</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach(session('status_update_errors') as $error)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $error['student_name'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600">
                                {{ $error['error'] }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
// Auto-hide success messages after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert-success');
    alerts.forEach(function(alert) {
        alert.style.display = 'none';
    });
}, 5000);
</script>
@endpush