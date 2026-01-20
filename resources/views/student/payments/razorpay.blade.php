<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Complete Payment') }}
            </h2>
            <div class="text-sm text-gray-600">
                Amount: <span class="font-bold text-blue-600">₹{{ number_format($payment->amount, 2) }}</span>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Payment Details -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Payment Details</h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Student Name:</span>
                                <span class="font-medium">{{ $student->name }}</span>
                            </div>
                            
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
                                <span class="text-gray-600">Mandatory:</span>
                                <span class="font-medium">{{ $fee->is_mandatory ? 'Yes' : 'No' }}</span>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="flex justify-between text-lg">
                                <span class="text-gray-600">Amount to Pay:</span>
                                <span class="font-bold text-blue-600">₹{{ number_format($payment->amount, 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Payment Method:</span>
                                <span class="font-medium">Razorpay (Online)</span>
                            </div>
                            
                            <div class="flex justify-between">
                                <span class="text-gray-600">Order ID:</span>
                                <span class="font-mono text-sm">{{ $order['id'] }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Form -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Complete Your Payment</h3>
                        
                        <div class="text-center">
                            <div class="mb-6">
                                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                    </svg>
                                </div>
                                <p class="text-gray-600 mb-4">Click the button below to proceed with secure payment via Razorpay</p>
                            </div>

                            <button id="rzp-button" 
                                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition duration-200 mb-4">
                                Pay ₹{{ number_format($payment->amount, 2) }} Now
                            </button>

                            <div class="text-xs text-gray-500 mb-4">
                                <p>Secured by Razorpay</p>
                                <p>We accept Credit Cards, Debit Cards, Net Banking, UPI & Wallets</p>
                            </div>

                            <div class="flex justify-center space-x-4 mb-4">
                                <img src="https://razorpay.com/assets/razorpay-glyph.svg" alt="Razorpay" class="h-6">
                                <span class="text-gray-400">|</span>
                                <div class="flex space-x-2">
                                    <span class="text-xs bg-gray-100 px-2 py-1 rounded">Visa</span>
                                    <span class="text-xs bg-gray-100 px-2 py-1 rounded">Mastercard</span>
                                    <span class="text-xs bg-gray-100 px-2 py-1 rounded">UPI</span>
                                </div>
                            </div>

                            <div class="border-t pt-4">
                                <a href="{{ route('student.payments.index') }}" 
                                   class="text-gray-600 hover:text-gray-800 text-sm">
                                    ← Back to Payment History
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Security Notice -->
            <div class="mt-8 bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 1L5 6v6l5 5 5-5V6l-5-5zM8.5 6L10 4.5 11.5 6v6L10 13.5 8.5 12V6z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-green-800">Secure Payment</h3>
                        <div class="mt-2 text-sm text-green-700">
                            <p>Your payment is secured with 256-bit SSL encryption. We do not store your card details.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Razorpay Checkout Script -->
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const options = {
                "key": "{{ $key_id }}",
                "amount": {{ $order['amount'] }},
                "currency": "{{ $order['currency'] }}",
                "name": "{{ config('app.name') }}",
                "description": "{{ $fee->name }} - {{ $fee->description }}",
                "order_id": "{{ $order['id'] }}",
                "handler": function (response) {
                    // Payment successful
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("student.payments.success") }}';
                    
                    // Add CSRF token
                    const csrfToken = document.createElement('input');
                    csrfToken.type = 'hidden';
                    csrfToken.name = '_token';
                    csrfToken.value = '{{ csrf_token() }}';
                    form.appendChild(csrfToken);
                    
                    // Add payment details
                    const fields = ['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature'];
                    fields.forEach(field => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = field;
                        input.value = response[field];
                        form.appendChild(input);
                    });
                    
                    document.body.appendChild(form);
                    form.submit();
                },
                "prefill": {
                    "name": "{{ $student->name }}",
                    "email": "{{ $student->email }}",
                    "contact": "{{ $student->phone ?? '' }}"
                },
                "notes": {
                    "fee_id": "{{ $fee->id }}",
                    "student_id": "{{ $student->id }}"
                },
                "theme": {
                    "color": "#3B82F6"
                },
                "modal": {
                    "ondismiss": function() {
                        // Payment cancelled
                        window.location.href = '{{ route("student.payments.failure") }}?razorpay_order_id={{ $order["id"] }}&error_code=payment_cancelled&error_description=Payment was cancelled by user';
                    }
                }
            };

            const rzp = new Razorpay(options);
            
            rzp.on('payment.failed', function (response) {
                // Payment failed
                const params = new URLSearchParams({
                    razorpay_order_id: response.error.metadata.order_id,
                    error_code: response.error.code,
                    error_description: response.error.description
                });
                
                window.location.href = '{{ route("student.payments.failure") }}?' + params.toString();
            });

            document.getElementById('rzp-button').onclick = function(e) {
                e.preventDefault();
                rzp.open();
            };
        });
    </script>
</x-app-layout>