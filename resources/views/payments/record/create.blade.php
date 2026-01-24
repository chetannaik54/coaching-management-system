<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Record Payment') }}
            </h2>
            <a href="{{ route('payments.record.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                Back to Payments
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <!-- Fee Record Information -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Fee Record Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Student</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $feeRecord->student->name }}</p>
                            <p class="text-sm text-gray-500">{{ $feeRecord->student->email }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fee</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $feeRecord->fee->name }}</p>
                            <p class="text-sm text-gray-500">{{ ucfirst($feeRecord->fee->type) }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Total Amount</label>
                            <p class="mt-1 text-lg font-semibold text-gray-900">₹{{ number_format($feeRecord->amount, 2) }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Due Date</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $feeRecord->due_date->format('M d, Y') }}</p>
                            @if ($feeRecord->due_date->isPast() && $feeRecord->status !== 'paid')
                                <p class="text-sm text-red-600">{{ $feeRecord->due_date->diffForHumans() }}</p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Already Paid</label>
                            <p class="mt-1 text-lg font-semibold text-green-600">₹{{ number_format($feeRecord->paid_amount, 2) }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Remaining Amount</label>
                            <p class="mt-1 text-lg font-semibold text-red-600">₹{{ number_format($remainingAmount, 2) }}</p>
                        </div>
                    </div>
                    
                    <!-- Current Status -->
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700">Current Status</label>
                        @php
                            $statusColors = [
                                'paid' => 'bg-green-100 text-green-800',
                                'partial' => 'bg-yellow-100 text-yellow-800',
                                'pending' => 'bg-blue-100 text-blue-800',
                                'overdue' => 'bg-red-100 text-red-800',
                            ];
                        @endphp
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $statusColors[$feeRecord->status] ?? 'bg-gray-100 text-gray-800' }}">
                            {{ ucfirst($feeRecord->status) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Payment History -->
            @if (count($paymentHistory) > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Payment History</h3>
                        <div class="space-y-3">
                            @foreach ($paymentHistory as $payment)
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">₹{{ number_format($payment['amount'], 2) }}</p>
                                        <p class="text-xs text-gray-500">{{ $payment['method'] }} • {{ $payment['date']->format('M d, Y') }}</p>
                                        @if ($payment['transaction_id'])
                                            <p class="text-xs text-gray-500">Transaction: {{ $payment['transaction_id'] }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <p class="text-xs text-gray-500">Recorded by: {{ $payment['recorded_by'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Payment Recording Form -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Record New Payment</h3>

                    @if ($errors->any())
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($remainingAmount <= 0)
                        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                            This fee has been fully paid. No additional payment is required.
                        </div>
                    @else
                        <form method="POST" action="{{ route('payments.record.store', $feeRecord) }}" enctype="multipart/form-data">
                            @csrf

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Payment Amount -->
                                <div>
                                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">Payment Amount *</label>
                                    <div class="mt-1 relative rounded-md shadow-sm">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 sm:text-sm">₹</span>
                                        </div>
                                        <input type="number" name="amount" id="amount" step="0.01" min="0.01" max="{{ $remainingAmount }}" value="{{ old('amount', $remainingAmount) }}" required class="pl-7 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Maximum: ₹{{ number_format($remainingAmount, 2) }}</p>
                                </div>

                                <!-- Payment Method -->
                                <div>
                                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">Payment Method *</label>
                                    <select name="payment_method" id="payment_method" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Select payment method...</option>
                                        <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                                        <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                        <option value="cheque" {{ old('payment_method') == 'cheque' ? 'selected' : '' }}>Cheque</option>
                                        <option value="card" {{ old('payment_method') == 'card' ? 'selected' : '' }}>Card</option>
                                        <option value="upi" {{ old('payment_method') == 'upi' ? 'selected' : '' }}>UPI</option>
                                        <option value="online" {{ old('payment_method') == 'online' ? 'selected' : '' }}>Online</option>
                                    </select>
                                </div>

                                <!-- Transaction ID -->
                                <div>
                                    <label for="transaction_id" class="block text-sm font-medium text-gray-700 mb-2">Transaction ID</label>
                                    <input type="text" name="transaction_id" id="transaction_id" value="{{ old('transaction_id') }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Reference number, cheque number, etc.">
                                </div>

                                <!-- Payment Date -->
                                <div>
                                    <label for="payment_date" class="block text-sm font-medium text-gray-700 mb-2">Payment Date *</label>
                                    <input type="date" name="payment_date" id="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>

                            <!-- Receipt Upload -->
                            <div class="mt-6">
                                <label for="receipt_file" class="block text-sm font-medium text-gray-700 mb-2">Receipt/Proof (Optional)</label>
                                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md hover:border-gray-400 transition-colors">
                                    <div class="space-y-1 text-center">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <div class="flex text-sm text-gray-600">
                                            <label for="receipt_file" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                                <span>Upload a file</span>
                                                <input id="receipt_file" name="receipt_file" type="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only">
                                            </label>
                                            <p class="pl-1">or drag and drop</p>
                                        </div>
                                        <p class="text-xs text-gray-500">PDF, JPG, PNG up to 5MB</p>
                                    </div>
                                </div>
                                <div id="file-preview" class="mt-2 hidden">
                                    <div class="flex items-center p-2 bg-gray-50 rounded-md">
                                        <svg class="h-5 w-5 text-gray-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd" />
                                        </svg>
                                        <span id="file-name" class="text-sm text-gray-700"></span>
                                        <button type="button" onclick="clearFile()" class="ml-auto text-red-500 hover:text-red-700">
                                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="mt-6">
                                <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                                <textarea name="notes" id="notes" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Any additional notes about this payment...">{{ old('notes') }}</textarea>
                            </div>

                            <!-- Submit Button -->
                            <div class="mt-6 flex justify-end space-x-3">
                                <a href="{{ route('payments.record.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                                    Cancel
                                </a>
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                                    Record Payment
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const amountInput = document.getElementById('amount');
            const remainingAmount = {{ $remainingAmount }};

            // Quick amount buttons
            const quickAmountContainer = document.createElement('div');
            quickAmountContainer.className = 'mt-2 flex flex-wrap gap-2';
            
            const amounts = [
                { label: 'Full Amount', value: remainingAmount },
                { label: '50%', value: remainingAmount * 0.5 },
                { label: '25%', value: remainingAmount * 0.25 }
            ];

            amounts.forEach(amount => {
                if (amount.value > 0) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'px-3 py-1 text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 rounded';
                    button.textContent = amount.label;
                    button.onclick = () => {
                        amountInput.value = amount.value.toFixed(2);
                    };
                    quickAmountContainer.appendChild(button);
                }
            });

            amountInput.parentNode.appendChild(quickAmountContainer);

            // File upload handling
            const fileInput = document.getElementById('receipt_file');
            const filePreview = document.getElementById('file-preview');
            const fileName = document.getElementById('file-name');

            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    fileName.textContent = file.name;
                    filePreview.classList.remove('hidden');
                } else {
                    filePreview.classList.add('hidden');
                }
            });
        });

        function clearFile() {
            document.getElementById('receipt_file').value = '';
            document.getElementById('file-preview').classList.add('hidden');
        }
    </script>
</x-app-layout>