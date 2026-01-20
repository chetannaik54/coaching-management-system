<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Make Payment') }}
            </h2>
            <div class="text-sm text-gray-600">
                Fee: <span class="font-bold text-blue-600">{{ $fee->type }}</span>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Fee Details -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Fee Details</h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Fee Name:</span>
                                <span class="font-medium">{{ $fee->name }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Fee Type:</span>
                                <span class="font-medium">{{ ucfirst($fee->type) }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Description:</span>
                                <span class="font-medium">{{ $fee->description }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Total Amount:</span>
                                <span class="font-bold text-blue-600">₹{{ number_format($fee->amount, 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Mandatory:</span>
                                <span class="font-medium {{ $fee->is_mandatory ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $fee->is_mandatory ? 'Yes' : 'No' }}
                                </span>
                            </div>
                            
                            @if($totalPaid > 0)
                                <hr class="my-4">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Already Paid:</span>
                                    <span class="font-medium text-green-600">₹{{ number_format($totalPaid, 2) }}</span>
                                </div>
                                
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Remaining Amount:</span>
                                    <span class="font-bold text-orange-600">₹{{ number_format($remainingAmount, 2) }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Payment History -->
                        @if($existingPayments->count() > 0)
                            <div class="mt-6">
                                <h4 class="text-md font-medium text-gray-900 mb-3">Payment History</h4>
                                <div class="space-y-2">
                                    @foreach($existingPayments as $payment)
                                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                            <div>
                                                <span class="text-sm font-medium">₹{{ number_format($payment->amount, 2) }}</span>
                                                <span class="text-xs text-gray-500 ml-2">{{ $payment->created_at->format('M d, Y') }}</span>
                                            </div>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $payment->status_badge }}">
                                                {{ ucfirst($payment->status) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Payment Form -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Payment Options</h3>
                        
                        @if($pendingPayment)
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-yellow-800">Pending Payment</h3>
                                        <div class="mt-2 text-sm text-yellow-700">
                                            <p>You have a pending payment of ₹{{ number_format($pendingPayment->amount, 2) }} for this fee. Please complete it before making a new payment.</p>
                                        </div>
                                        <div class="mt-3">
                                            <a href="{{ route('student.payments.show', $pendingPayment) }}" 
                                               class="text-yellow-800 hover:text-yellow-900 font-medium">
                                                View Pending Payment →
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @elseif($remainingAmount <= 0)
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-green-800">Payment Complete</h3>
                                        <div class="mt-2 text-sm text-green-700">
                                            <p>This fee has been fully paid. No additional payment is required.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <form method="POST" action="{{ route('student.payments.store', $fee) }}" id="payment-form">
                                @csrf
                                
                                <!-- Amount Selection -->
                                <div class="mb-6">
                                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">Payment Amount</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-3 text-gray-500">₹</span>
                                        <input type="number" 
                                               id="amount" 
                                               name="amount" 
                                               min="1" 
                                               max="{{ $remainingAmount }}" 
                                               value="{{ $remainingAmount }}"
                                               step="0.01"
                                               class="pl-8 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               required>
                                    </div>
                                    <p class="mt-1 text-sm text-gray-500">Maximum amount: ₹{{ number_format($remainingAmount, 2) }}</p>
                                </div>

                                <!-- Payment Method Selection -->
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-3">Payment Method</label>
                                    <div class="space-y-3">
                                        <!-- Razorpay Online Payment -->
                                        <div class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer" onclick="selectPaymentMethod('razorpay')">
                                            <input type="radio" 
                                                   id="razorpay" 
                                                   name="payment_method" 
                                                   value="razorpay" 
                                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300"
                                                   checked>
                                            <label for="razorpay" class="ml-3 flex-1 cursor-pointer">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <p class="text-sm font-medium text-gray-900">Online Payment (Recommended)</p>
                                                        <p class="text-sm text-gray-500">Pay instantly using Credit/Debit Card, Net Banking, UPI, or Wallet</p>
                                                    </div>
                                                    <div class="flex items-center space-x-2">
                                                        <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded">Instant</span>
                                                        <img src="https://razorpay.com/assets/razorpay-glyph.svg" alt="Razorpay" class="h-6">
                                                    </div>
                                                </div>
                                            </label>
                                        </div>

                                        <!-- Cash Payment -->
                                        <div class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer" onclick="selectPaymentMethod('cash')">
                                            <input type="radio" 
                                                   id="cash" 
                                                   name="payment_method" 
                                                   value="cash" 
                                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                            <label for="cash" class="ml-3 flex-1 cursor-pointer">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <p class="text-sm font-medium text-gray-900">Cash Payment</p>
                                                        <p class="text-sm text-gray-500">Pay in cash at the institute office</p>
                                                    </div>
                                                    <span class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded">Manual Verification</span>
                                                </div>
                                            </label>
                                        </div>

                                        <!-- Bank Transfer -->
                                        <div class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer" onclick="selectPaymentMethod('bank_transfer')">
                                            <input type="radio" 
                                                   id="bank_transfer" 
                                                   name="payment_method" 
                                                   value="bank_transfer" 
                                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                            <label for="bank_transfer" class="ml-3 flex-1 cursor-pointer">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <p class="text-sm font-medium text-gray-900">Bank Transfer</p>
                                                        <p class="text-sm text-gray-500">Transfer directly to institute bank account</p>
                                                    </div>
                                                    <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">1-2 Days</span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="flex space-x-4">
                                    <button type="submit" 
                                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition duration-200">
                                        <span id="submit-text">Proceed to Payment</span>
                                    </button>
                                    
                                    <a href="{{ route('student.payments.index') }}" 
                                       class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition duration-200">
                                        Cancel
                                    </a>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Payment Instructions -->
            <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                <h3 class="text-lg font-medium text-blue-900 mb-4">Payment Instructions</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <h4 class="font-medium text-blue-800 mb-2">Online Payment</h4>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li>• Instant payment confirmation</li>
                            <li>• Automatic receipt generation</li>
                            <li>• Secure payment gateway</li>
                            <li>• Multiple payment options</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-medium text-blue-800 mb-2">Cash Payment</h4>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li>• Visit institute office</li>
                            <li>• Bring payment receipt</li>
                            <li>• Manual verification required</li>
                            <li>• 1-2 business days processing</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-medium text-blue-800 mb-2">Bank Transfer</h4>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li>• Use reference number</li>
                            <li>• Upload transfer receipt</li>
                            <li>• 1-2 business days verification</li>
                            <li>• Contact office for bank details</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function selectPaymentMethod(method) {
            document.getElementById(method).checked = true;
            updateSubmitButton(method);
        }

        function updateSubmitButton(method) {
            const submitText = document.getElementById('submit-text');
            switch(method) {
                case 'razorpay':
                    submitText.textContent = 'Proceed to Payment';
                    break;
                case 'cash':
                    submitText.textContent = 'Submit Cash Payment Request';
                    break;
                case 'bank_transfer':
                    submitText.textContent = 'Submit Bank Transfer Request';
                    break;
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
            if (selectedMethod) {
                updateSubmitButton(selectedMethod.value);
            }

            // Add event listeners to radio buttons
            document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    updateSubmitButton(this.value);
                });
            });
        });
    </script>
</x-app-layout>