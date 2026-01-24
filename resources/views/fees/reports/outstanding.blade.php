@extends('layouts.app')

@section('title', 'Outstanding Dues Report')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Outstanding Dues Report</h1>
                <p class="text-gray-600 mt-2">Track pending and overdue payments</p>
            </div>
            <a href="{{ route('fees.reports.index') }}" 
               class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Filters</h3>
        
        <form method="GET" action="{{ route('fees.reports.outstanding') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- Branch -->
                @if(auth()->user()->hasRole('owner'))
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Branch</label>
                    <select name="branch_id" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ ($validated['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <!-- Batch -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Batch</label>
                    <select name="batch_id" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Batches</option>
                        @foreach($batches as $batch)
                        <option value="{{ $batch->id }}" {{ ($validated['batch_id'] ?? '') == $batch->id ? 'selected' : '' }}>
                            {{ $batch->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Overdue Only -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Filter Type</label>
                    <select name="overdue_only" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Outstanding</option>
                        <option value="1" {{ ($validated['overdue_only'] ?? '') == '1' ? 'selected' : '' }}>Overdue Only</option>
                    </select>
                </div>

                <!-- Amount Range -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Min Amount</label>
                    <input type="number" name="amount_min" value="{{ $validated['amount_min'] ?? '' }}" 
                           min="0" step="0.01" placeholder="0.00"
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Amount</label>
                    <input type="number" name="amount_max" value="{{ $validated['amount_max'] ?? '' }}" 
                           min="0" step="0.01" placeholder="No limit"
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex flex-wrap gap-4">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-search mr-2"></i>Apply Filters
                </button>
                
                <a href="{{ route('fees.reports.outstanding') }}" 
                   class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-times mr-2"></i>Clear Filters
                </a>

                <a href="{{ route('fees.reports.reminders', ['type' => 'overdue']) }}" 
                   class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-bell mr-2"></i>Generate Reminders
                </a>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-orange-100 text-orange-600">
                    <i class="fas fa-list text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Total Records</h3>
                    <p class="text-2xl font-bold text-gray-900">{{ $summary['total_records'] }}</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-rupee-sign text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Total Outstanding</h3>
                    <p class="text-2xl font-bold text-red-600">₹{{ number_format($summary['total_outstanding'], 2) }}</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-exclamation-triangle text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Overdue Count</h3>
                    <p class="text-2xl font-bold text-red-600">{{ $summary['overdue_count'] }}</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-money-bill-wave text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-sm font-medium text-gray-500">Overdue Amount</h3>
                    <p class="text-2xl font-bold text-red-600">₹{{ number_format($summary['overdue_amount'], 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Outstanding Records Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Outstanding Payments</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fee</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Outstanding</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($outstandingRecords as $record)
                    <tr class="hover:bg-gray-50 {{ $record->status === 'overdue' ? 'bg-red-50' : '' }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <div class="text-sm font-medium text-gray-900">{{ $record->student->name }}</div>
                                <div class="text-sm text-gray-500">{{ $record->student->phone }}</div>
                                <div class="text-sm text-gray-500">{{ $record->student->email }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $record->fee->name }}</div>
                            <div class="text-sm text-gray-500">{{ ucfirst($record->fee->type) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ₹{{ number_format($record->amount, 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600">
                            ₹{{ number_format($record->paid_amount, 2) }}
                            @if($record->paid_amount > 0)
                                <div class="text-xs text-gray-500">
                                    {{ round(($record->paid_amount / $record->amount) * 100, 1) }}% paid
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-semibold {{ $record->status === 'overdue' ? 'text-red-600' : 'text-orange-600' }}">
                                ₹{{ number_format($record->getRemainingAmount(), 2) }}
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $record->due_date->format('d M Y') }}</div>
                            @if($record->due_date < now())
                                <div class="text-xs text-red-500 font-medium">
                                    {{ now()->diffInDays($record->due_date) }} days overdue
                                </div>
                            @else
                                <div class="text-xs text-gray-500">
                                    Due in {{ $record->due_date->diffInDays(now()) }} days
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                @if($record->status === 'pending') bg-yellow-100 text-yellow-800
                                @elseif($record->status === 'partial') bg-blue-100 text-blue-800
                                @elseif($record->status === 'overdue') bg-red-100 text-red-800
                                @endif">
                                {{ ucfirst($record->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                @can('payments.record')
                                <a href="{{ route('payments.record.create', $record) }}" 
                                   class="text-blue-600 hover:text-blue-900" title="Record Payment">
                                    <i class="fas fa-plus-circle"></i>
                                </a>
                                @endcan
                                
                                @can('payments.view')
                                <a href="{{ route('payments.record.show', $record) }}" 
                                   class="text-green-600 hover:text-green-900" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @endcan
                                
                                @if($record->student->phone)
                                <a href="tel:{{ $record->student->phone }}" 
                                   class="text-purple-600 hover:text-purple-900" title="Call Student">
                                    <i class="fas fa-phone"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                            <div class="py-8">
                                <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
                                <p class="text-lg font-medium">No outstanding dues found!</p>
                                <p class="text-sm">All payments are up to date.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($outstandingRecords->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $outstandingRecords->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- Quick Actions -->
    @if($outstandingRecords->count() > 0)
    <div class="mt-6 bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
        <div class="flex flex-wrap gap-4">
            <a href="{{ route('fees.reports.reminders', ['type' => 'overdue']) }}" 
               class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg transition duration-200">
                <i class="fas fa-bell mr-2"></i>Send Overdue Reminders
            </a>
            
            <a href="{{ route('fees.reports.reminders', ['type' => 'due_soon']) }}" 
               class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg transition duration-200">
                <i class="fas fa-clock mr-2"></i>Send Due Soon Reminders
            </a>
            
            @can('payments.record')
            <a href="{{ route('payments.record.bulk-create') }}" 
               class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200">
                <i class="fas fa-plus mr-2"></i>Bulk Payment Entry
            </a>
            @endcan
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
// Add confirmation for reminder actions
document.querySelectorAll('a[href*="reminders"]').forEach(function(link) {
    link.addEventListener('click', function(e) {
        if (!confirm('Generate reminders for the selected criteria?')) {
            e.preventDefault();
        }
    });
});
</script>
@endpush