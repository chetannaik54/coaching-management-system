<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Payment Details') }}
            </h2>
            <div class="flex space-x-2">
                @if($feeRecord->receipt_path)
                    <a href="{{ route('payments.record.receipt', $feeRecord) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        Download Receipt
                    </a>
                @endif
                <a href="{{ route('payments.record.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back to Payments
                </a>
            </div>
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
                            <p class="text-sm text-gray-500">{{ $feeRecord->student->phone }}</p>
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
                            <label class="block text-sm font-medium text-gray-700">Paid Amount</label>
                            <p class="mt-1 text-lg font-semibold text-green-600">₹{{ number_format($feeRecord->paid_amount, 2) }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Remaining Amount</label>
                            <p class="mt-1 text-lg font-semibold text-red-600">₹{{ number_format($feeRecord->getRemainingAmount(), 2) }}</p>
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

            <!-- Payment Information -->
            @if($feeRecord->paid_amount > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Payment Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @if($feeRecord->payment_method)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Payment Method</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ ucfirst(str_replace('_', ' ', $feeRecord->payment_method)) }}</p>
                                </div>
                            @endif
                            
                            @if($feeRecord->transaction_id)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Transaction ID</label>
                                    <p class="mt-1 text-sm text-gray-900 font-mono">{{ $feeRecord->transaction_id }}</p>
                                </div>
                            @endif
                            
                            @if($feeRecord->paid_date)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Payment Date</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $feeRecord->paid_date->format('M d, Y') }}</p>
                                </div>
                            @endif
                            
                            @if($feeRecord->recordedBy)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Recorded By</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ $feeRecord->recordedBy->name }}</p>
                                </div>
                            @endif
                        </div>
                        
                        @if($feeRecord->notes)
                            <div class="mt-4">
                                <label class="block text-sm font-medium text-gray-700">Notes</label>
                                <p class="mt-1 text-sm text-gray-900">{{ $feeRecord->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Receipt Information -->
            @if($feeRecord->receipt_path)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-medium text-gray-900">Payment Receipt</h3>
                            @can('payments.record')
                                <div class="flex space-x-2">
                                    <button onclick="showUpdateReceiptModal()" class="bg-blue-100 hover:bg-blue-200 text-blue-800 font-medium py-1 px-3 rounded text-sm">
                                        Update Receipt
                                    </button>
                                    <form method="POST" action="{{ route('payments.record.receipt.delete', $feeRecord) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this receipt?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-800 font-medium py-1 px-3 rounded text-sm">
                                            Delete Receipt
                                        </button>
                                    </form>
                                </div>
                            @endcan
                        </div>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    @php
                                        $extension = pathinfo($feeRecord->receipt_path, PATHINFO_EXTENSION);
                                        $isPdf = strtolower($extension) === 'pdf';
                                        $isImage = in_array(strtolower($extension), ['jpg', 'jpeg', 'png']);
                                    @endphp
                                    
                                    @if($isPdf)
                                        <svg class="h-8 w-8 text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd" />
                                        </svg>
                                    @elseif($isImage)
                                        <svg class="h-8 w-8 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd" />
                                        </svg>
                                    @else
                                        <svg class="h-8 w-8 text-gray-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd" />
                                        </svg>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-900">Payment Receipt</p>
                                    <p class="text-sm text-gray-500">{{ strtoupper($extension) }} file • Uploaded {{ $feeRecord->updated_at->diffForHumans() }}</p>
                                </div>
                            </div>
                            <div class="flex space-x-2">
                                @if($isImage)
                                    <button onclick="showImageModal('{{ asset('storage/' . $feeRecord->receipt_path) }}')" class="bg-blue-100 hover:bg-blue-200 text-blue-800 font-medium py-2 px-3 rounded text-sm">
                                        Preview
                                    </button>
                                @endif
                                <a href="{{ route('payments.record.receipt', $feeRecord) }}" class="bg-green-100 hover:bg-green-200 text-green-800 font-medium py-2 px-3 rounded text-sm">
                                    Download
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                @can('payments.record')
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Payment Receipt</h3>
                            <div class="text-center py-8">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <h3 class="mt-2 text-sm font-medium text-gray-900">No receipt uploaded</h3>
                                <p class="mt-1 text-sm text-gray-500">Upload a receipt or proof of payment for this transaction.</p>
                                <div class="mt-6">
                                    <button onclick="showUpdateReceiptModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded">
                                        Upload Receipt
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif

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

            <!-- Actions -->
            @if($feeRecord->getRemainingAmount() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Actions</h3>
                        <div class="flex space-x-3">
                            <a href="{{ route('payments.record.create', $feeRecord) }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                Record Additional Payment
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Image Preview Modal -->
    <div id="imageModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Receipt Preview</h3>
                    <button onclick="closeImageModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="text-center">
                    <img id="modalImage" src="" alt="Receipt Preview" class="max-w-full h-auto rounded-lg shadow-lg">
                </div>
            </div>
        </div>
    </div>

    <!-- Update Receipt Modal -->
    <div id="updateReceiptModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/2 lg:w-1/3 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ $feeRecord->receipt_path ? 'Update Receipt' : 'Upload Receipt' }}</h3>
                    <button onclick="closeUpdateReceiptModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                
                <form method="POST" action="{{ route('payments.record.receipt.update', $feeRecord) }}" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-4">
                        <label for="receipt_file_update" class="block text-sm font-medium text-gray-700 mb-2">Receipt File *</label>
                        <input type="file" name="receipt_file" id="receipt_file_update" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="mt-1 text-xs text-gray-500">Upload receipt, bank statement, or other proof of payment (PDF, JPG, PNG - Max 5MB)</p>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeUpdateReceiptModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                            Cancel
                        </button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            {{ $feeRecord->receipt_path ? 'Update Receipt' : 'Upload Receipt' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showImageModal(imageSrc) {
            document.getElementById('modalImage').src = imageSrc;
            document.getElementById('imageModal').classList.remove('hidden');
        }

        function closeImageModal() {
            document.getElementById('imageModal').classList.add('hidden');
        }

        function showUpdateReceiptModal() {
            document.getElementById('updateReceiptModal').classList.remove('hidden');
        }

        function closeUpdateReceiptModal() {
            document.getElementById('updateReceiptModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        document.getElementById('imageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeImageModal();
            }
        });

        document.getElementById('updateReceiptModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeUpdateReceiptModal();
            }
        });

        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeImageModal();
                closeUpdateReceiptModal();
            }
        });
    </script>
</x-app-layout>