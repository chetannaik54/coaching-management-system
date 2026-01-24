@extends('layouts.app')

@section('title', 'Fee Collection Report')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Fee Collection Report</h1>
                <p class="text-gray-600 mt-2">Detailed fee collection and payment analysis</p>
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
        
        <form method="GET" action="{{ route('fees.reports.collection') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Date Range -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Due Date From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Due Date To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Payment Date Range -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date From</label>
                    <input type="date" name="payment_date_from" value="{{ $filters['payment_date_from'] ?? '' }}" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date To</label>
                    <input type="date" name="payment_date_to" value="{{ $filters['payment_date_to'] ?? '' }}" 
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Branch -->
                @if(auth()->user()->hasRole('owner'))
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Branch</label>
                    <select name="branch_id" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>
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
                        <option value="{{ $batch->id }}" {{ ($filters['batch_id'] ?? '') == $batch->id ? 'selected' : '' }}>
                            {{ $batch->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ ($filters['status'] ?? '') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="paid" {{ ($filters['status'] ?? '') == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="partial" {{ ($filters['status'] ?? '') == 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="overdue" {{ ($filters['status'] ?? '') == 'overdue' ? 'selected' : '' }}>Overdue</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-4">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-search mr-2"></i>Apply Filters
                </button>
                
                <a href="{{ route('fees.reports.collection') }}" 
                   class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-times mr-2"></i>Clear Filters
                </a>

                <button type="submit" name="export" value="excel" 
                        class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-file-excel mr-2"></i>Export Excel
                </button>

                <button type="submit" name="export" value="pdf" 
                        class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition duration-200">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-sm font-medium text-gray-500">Total Records</h3>
            <p class="text-2xl font-bold text-gray-900">{{ $report['summary']['total_records'] }}</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-sm font-medium text-gray-500">Total Amount</h3>
            <p class="text-2xl font-bold text-gray-900">₹{{ number_format($report['summary']['total_amount'], 2) }}</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-sm font-medium text-gray-500">Total Collected</h3>
            <p class="text-2xl font-bold text-green-600">₹{{ number_format($report['summary']['total_collected'], 2) }}</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-sm font-medium text-gray-500">Total Pending</h3>
            <p class="text-2xl font-bold text-orange-600">₹{{ number_format($report['summary']['total_pending'], 2) }}</p>
        </div>
    </div>

    <!-- Status Breakdown -->
    @if($report['by_status']->count() > 0)
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Status Breakdown</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($report['by_status'] as $status => $data)
            <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="font-medium text-gray-900">{{ ucfirst($status) }}</h4>
                    <span class="px-2 py-1 text-xs rounded-full 
                        @if($status === 'paid') bg-green-100 text-green-800
                        @elseif($status === 'pending') bg-yellow-100 text-yellow-800
                        @elseif($status === 'partial') bg-blue-100 text-blue-800
                        @elseif($status === 'overdue') bg-red-100 text-red-800
                        @endif">
                        {{ $data['count'] }}
                    </span>
                </div>
                <p class="text-sm text-gray-600">Amount: ₹{{ number_format($data['total_amount'], 2) }}</p>
                <p class="text-sm text-gray-600">Collected: ₹{{ number_format($data['total_collected'], 2) }}</p>
                @if($data['pending_amount'] > 0)
                <p class="text-sm text-red-600">Pending: ₹{{ number_format($data['pending_amount'], 2) }}</p>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Records Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Fee Records</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fee</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Method</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($report['records'] as $record)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <div class="text-sm font-medium text-gray-900">{{ $record->student->name }}</div>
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
                            @if($record->paid_date)
                                <div class="text-xs text-gray-500">{{ $record->paid_date->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-orange-600">
                            ₹{{ number_format($record->getRemainingAmount(), 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $record->due_date->format('d M Y') }}
                            @if($record->due_date < now() && $record->status !== 'paid')
                                <div class="text-xs text-red-500">{{ now()->diffInDays($record->due_date) }} days overdue</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                @if($record->status === 'paid') bg-green-100 text-green-800
                                @elseif($record->status === 'pending') bg-yellow-100 text-yellow-800
                                @elseif($record->status === 'partial') bg-blue-100 text-blue-800
                                @elseif($record->status === 'overdue') bg-red-100 text-red-800
                                @endif">
                                {{ ucfirst($record->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            {{ $record->payment_method ? ucfirst(str_replace('_', ' ', $record->payment_method)) : '-' }}
                            @if($record->transaction_id)
                                <div class="text-xs text-gray-500">{{ $record->transaction_id }}</div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                            No fee records found matching the selected criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection