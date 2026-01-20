<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $fee->name }}</h2>
            <div class="space-x-2">
                @can('fees.edit')
                    <a href="{{ route('fees.edit', $fee) }}" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                @endcan
                @can('fees.delete')
                    <form action="{{ route('fees.destroy', $fee) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                            Delete
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Fee Details -->
                <div class="md:col-span-2">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Fee Information</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <p class="text-sm text-gray-600">Fee Type</p>
                                    <p class="text-lg font-medium text-gray-900">{{ ucfirst($fee->type) }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Amount</p>
                                    <p class="text-lg font-medium text-gray-900">₹{{ number_format($fee->amount, 2) }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Branch</p>
                                    <p class="text-lg font-medium text-gray-900">{{ $fee->branch->name }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Applicable To</p>
                                    <p class="text-lg font-medium text-gray-900">{{ ucfirst($fee->applicable_to) }}</p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Mandatory</p>
                                    <span class="inline-block px-3 py-1 text-sm font-medium rounded-full 
                                        {{ $fee->is_mandatory ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ $fee->is_mandatory ? 'Yes' : 'No' }}
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Status</p>
                                    <span class="inline-block px-3 py-1 text-sm font-medium rounded-full 
                                        {{ $fee->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ ucfirst($fee->status) }}
                                    </span>
                                </div>
                            </div>

                            @if($fee->applicable_to === 'batch' && $fee->batch)
                                <hr class="my-6">
                                <div>
                                    <p class="text-sm text-gray-600 mb-2">Associated Batch</p>
                                    <a href="{{ route('batches.show', $fee->batch) }}" class="text-blue-600 hover:text-blue-900 font-medium">
                                        {{ $fee->batch->name }}
                                    </a>
                                </div>
                            @endif

                            @if($fee->description)
                                <hr class="my-6">
                                <div>
                                    <p class="text-sm text-gray-600 mb-2">Description</p>
                                    <p class="text-gray-900">{{ $fee->description }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Sidebar Stats -->
                <div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Collection Stats</h3>
                            
                            <div class="space-y-4">
                                <div class="border-l-4 border-green-500 pl-4">
                                    <p class="text-sm text-gray-600">Total Collected</p>
                                    <p class="text-2xl font-bold text-green-600">₹{{ number_format($fee->getTotalCollected(), 2) }}</p>
                                </div>
                                <div class="border-l-4 border-orange-500 pl-4">
                                    <p class="text-sm text-gray-600">Total Pending</p>
                                    <p class="text-2xl font-bold text-orange-600">₹{{ number_format($fee->getTotalPending(), 2) }}</p>
                                </div>
                                <div class="border-l-4 border-blue-500 pl-4">
                                    <p class="text-sm text-gray-600">Fee Records</p>
                                    <p class="text-2xl font-bold text-blue-600">{{ $fee->feeRecords->count() }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fee Records -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Fee Records</h3>
                    
                    @if($fee->feeRecords->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pending</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($fee->feeRecords as $record)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ $record->student->user->name ?? 'N/A' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                ₹{{ number_format($record->amount, 2) }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                ₹{{ number_format($record->paid_amount, 2) }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                ₹{{ number_format($record->amount - $record->paid_amount, 2) }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 text-xs font-medium rounded-full 
                                                    {{ $record->status === 'paid' ? 'bg-green-100 text-green-800' : ($record->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                                    {{ ucfirst($record->status) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $record->due_date ? $record->due_date->format('d M Y') : 'N/A' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-12">
                            <p class="text-gray-500">No fee records found</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
