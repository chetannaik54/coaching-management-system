<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Payment Details') }}
            </h2>
            <div class="flex items-center space-x-4">
                <span class="px-3 py-1 text-sm font-semibold rounded-full {{ $payment->status_badge }}">
                    {{ ucfirst($payment->status) }}
                </span>
                @if($payment->isCompleted())
                    <a href="{{ route('student.payments.receipt', $payment) }}" 
                       class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                        Download Receipt
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Payment Information -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Payment Information</h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Payment ID:</span>
                                <span class="font-mono text-sm">{{ $payment->id }}</span>
                            </div>
                            
                            @if($payment->receipt_number)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Receipt Number:</span>
                                    <span class="font-mono text-sm">{{ $payment->receipt_number }}</span>
                                </div>
                            @endif
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Student Name:</span>
                                <span class="font-medium">{{ $payment->student->name }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Student ID:</span>
                                <span class="font-mono text-sm">{{ $payment->student->id }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Payment Method:</span>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $payment->payment_method_badge }}">
                                    {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                                </span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Currency:</span>
                                <span class="font-medium">{{ $payment->currency }}</span>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="flex justify-between text-lg">
                                <span class="text-gray-600">Amount:</span>
                                <span class="font-bold text-blue-600">₹{{ number_format($payment->amount, 2) }}</span>
                            </div>
                            
                            @if($payment->isCompleted())
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Paid Amount:</span>
                                    <span class="font-bold text-green-600">₹{{ number_format($payment->paid_amount, 2) }}</span>
                                </div>
                            @endif
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status:</span>
                                <span class="px-2 py-1 text-sm font-semibold rounded-full {{ $payment->status_badge }}">
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fee Details -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Fee Details</h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Fee Name:</span>
                                <span class="font-medium">{{ $payment->fee->name }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Fee Type:</span>
                                <span class="font-medium">{{ ucfirst($payment->fee->type) }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Description:</span>
                                <span class="font-medium">{{ $payment->fee->description }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Total Fee Amount:</span>
                                <span class="font-bold">₹{{ number_format($payment->fee->amount, 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Mandatory:</span>
                                <span class="font-medium {{ $payment->fee->is_mandatory ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $payment->fee->is_mandatory ? 'Yes' : 'No' }}
                                </span>
                            </div>
                            
                            @if($payment->fee->batch)
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Batch:</span>
                                    <span class="font-medium">{{ $payment->fee->batch->name }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Timeline -->
            <div class="mt-8 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Payment Timeline</h3>
                    
                    <div class="flow-root">
                        <ul class="-mb-8">
                            <li>
                                <div class="relative pb-8">
                                    <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                                    <div class="relative flex space-x-3">
                                        <div>
                                            <span class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center ring-8 ring-white">
                                                <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-8.293l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L9 9.414V13a1 1 0 102 0V9.414l1.293 1.293a1 1 0 001.414-1.414z" clip-rule="evenodd"></path>
                                                </svg>
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1 pt-1.5">
                                            <div>
                                                <p class="text-sm text-gray-500">Payment initiated</p>
                                                <p class="text-sm font-medium text-gray-900">{{ $payment->created_at->format('M d, Y H:i A') }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            
                            @if($payment->isCompleted())
                                <li>
                                    <div class="relative pb-8">
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full bg-green-500 flex items-center justify-center ring-8 ring-white">
                                                    <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                                    </svg>
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1.5">
                                                <div>
                                                    <p class="text-sm text-gray-500">Payment completed successfully</p>
                                                    <p class="text-sm font-medium text-gray-900">{{ $payment->paid_at->format('M d, Y H:i A') }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @elseif($payment->isFailed())
                                <li>
                                    <div class="relative pb-8">
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full bg-red-500 flex items-center justify-center ring-8 ring-white">
                                                    <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                                    </svg>
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1.5">
                                                <div>
                                                    <p class="text-sm text-gray-500">Payment failed</p>
                                                    <p class="text-sm font-medium text-gray-900">{{ $payment->updated_at->format('M d, Y H:i A') }}</p>
                                                    @if($payment->payment_details && isset($payment->payment_details['error_description']))
                                                        <p class="text-sm text-red-600 mt-1">{{ $payment->payment_details['error_description'] }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @elseif($payment->isPending())
                                <li>
                                    <div class="relative pb-8">
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full bg-yellow-500 flex items-center justify-center ring-8 ring-white">
                                                    <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                                                    </svg>
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1.5">
                                                <div>
                                                    <p class="text-sm text-gray-500">Payment pending</p>
                                                    <p class="text-sm font-medium text-gray-900">Awaiting completion</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Razorpay Details (if applicable) -->
            @if($payment->payment_method === 'razorpay' && ($payment->razorpay_order_id || $payment->razorpay_payment_id))
                <div class="mt-8 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Razorpay Transaction Details</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @if($payment->razorpay_order_id)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Order ID</label>
                                    <p class="mt-1 text-sm font-mono text-gray-900 bg-gray-50 p-2 rounded">{{ $payment->razorpay_order_id }}</p>
                                </div>
                            @endif
                            
                            @if($payment->razorpay_payment_id)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Payment ID</label>
                                    <p class="mt-1 text-sm font-mono text-gray-900 bg-gray-50 p-2 rounded">{{ $payment->razorpay_payment_id }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- Action Buttons -->
            <div class="mt-8 flex justify-between">
                <a href="{{ route('student.payments.index') }}" 
                   class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded-lg font-medium">
                    ← Back to Payment History
                </a>
                
                <div class="flex space-x-4">
                    @if($payment->isFailed())
                        <a href="{{ route('student.payments.retry', $payment) }}" 
                           class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium">
                            Retry Payment
                        </a>
                    @endif
                    
                    @if($payment->isCompleted())
                        <a href="{{ route('student.payments.receipt', $payment) }}" 
                           class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-medium">
                            Download Receipt
                        </a>
                    @endif
                </div>
            </div>

            <!-- Payment Instructions (for pending offline payments) -->
            @if($payment->isPending() && in_array($payment->payment_method, ['cash', 'bank_transfer']))
                <div class="mt-8 bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                    <h3 class="text-lg font-medium text-yellow-900 mb-4">Complete Your Payment</h3>
                    
                    @if($payment->payment_method === 'cash')
                        <div class="text-yellow-800">
                            <p class="mb-2">To complete your cash payment:</p>
                            <ul class="list-disc list-inside space-y-1 text-sm">
                                <li>Visit the institute office during business hours</li>
                                <li>Bring this payment reference: <strong>{{ $payment->id }}</strong></li>
                                <li>Pay the amount: <strong>₹{{ number_format($payment->amount, 2) }}</strong></li>
                                <li>Collect your receipt from the office</li>
                            </ul>
                        </div>
                    @elseif($payment->payment_method === 'bank_transfer')
                        <div class="text-yellow-800">
                            <p class="mb-2">To complete your bank transfer:</p>
                            <ul class="list-disc list-inside space-y-1 text-sm">
                                <li>Contact the institute office for bank account details</li>
                                <li>Use payment reference: <strong>{{ $payment->id }}</strong></li>
                                <li>Transfer amount: <strong>₹{{ number_format($payment->amount, 2) }}</strong></li>
                                <li>Upload transfer receipt or visit office with proof</li>
                            </ul>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>