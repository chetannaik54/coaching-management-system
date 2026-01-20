<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Student Details: ') . $student->name }}
            </h2>
            <div class="flex space-x-2">
                @can('students.edit')
                    <a href="{{ route('students.edit', $student) }}" 
                       class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        Edit Student
                    </a>
                @endcan
                <a href="{{ route('students.index') }}" 
                   class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back to Students
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Student Information -->
                <div class="lg:col-span-2">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 text-gray-900">
                            
                            <!-- Personal Information -->
                            <div class="mb-8">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg font-medium text-gray-900">Personal Information</h3>
                                    <span class="px-3 py-1 text-sm font-semibold rounded-full 
                                        {{ $student->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ ucfirst($student->status) }}
                                    </span>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Full Name</label>
                                        <p class="mt-1 text-sm text-gray-900">{{ $student->name }}</p>
                                    </div>
                                    
                                    @if($student->email)
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Email</label>
                                            <p class="mt-1 text-sm text-gray-900">
                                                <a href="mailto:{{ $student->email }}" class="text-blue-600 hover:text-blue-800">
                                                    {{ $student->email }}
                                                </a>
                                            </p>
                                        </div>
                                    @endif
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Phone</label>
                                        <p class="mt-1 text-sm text-gray-900">
                                            <a href="tel:{{ $student->phone }}" class="text-blue-600 hover:text-blue-800">
                                                {{ $student->phone }}
                                            </a>
                                        </p>
                                    </div>
                                    
                                    @if($student->date_of_birth)
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Date of Birth</label>
                                            <p class="mt-1 text-sm text-gray-900">
                                                {{ $student->date_of_birth->format('F j, Y') }} 
                                                <span class="text-gray-500">(Age: {{ $student->date_of_birth->age }})</span>
                                            </p>
                                        </div>
                                    @endif
                                    
                                    @if($student->gender)
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Gender</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ ucfirst($student->gender) }}</p>
                                        </div>
                                    @endif
                                    
                                    @if(auth()->user()->hasRole('owner'))
                                        <div>
                                            <label class="block text-sm font-medium text-gray-500">Branch</label>
                                            <p class="mt-1 text-sm text-gray-900">{{ $student->branch->name }}</p>
                                        </div>
                                    @endif
                                </div>
                                
                                @if($student->address)
                                    <div class="mt-6">
                                        <label class="block text-sm font-medium text-gray-500">Address</label>
                                        <p class="mt-1 text-sm text-gray-900">{{ $student->address }}</p>
                                    </div>
                                @endif
                            </div>

                            <!-- Guardian Information -->
                            <div class="mb-8 border-t pt-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Guardian Information</h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Guardian Name</label>
                                        <p class="mt-1 text-sm text-gray-900">{{ $student->guardian_name }}</p>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-500">Guardian Phone</label>
                                        <p class="mt-1 text-sm text-gray-900">
                                            <a href="tel:{{ $student->guardian_phone }}" class="text-blue-600 hover:text-blue-800">
                                                {{ $student->guardian_phone }}
                                            </a>
                                        </p>
                                    </div>
                                    
                                    @if($student->guardian_email)
                                        <div class="md:col-span-2">
                                            <label class="block text-sm font-medium text-gray-500">Guardian Email</label>
                                            <p class="mt-1 text-sm text-gray-900">
                                                <a href="mailto:{{ $student->guardian_email }}" class="text-blue-600 hover:text-blue-800">
                                                    {{ $student->guardian_email }}
                                                </a>
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Notes -->
                            @if($student->notes)
                                <div class="border-t pt-6">
                                    <h3 class="text-lg font-medium text-gray-900 mb-4">Notes</h3>
                                    <div class="bg-gray-50 p-4 rounded-lg">
                                        <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ $student->notes }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    
                    <!-- Quick Actions -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                            
                            <div class="space-y-3">
                                @can('students.edit')
                                    <form method="POST" action="{{ route('students.toggle-status', $student) }}" class="w-full">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" 
                                                class="w-full text-left px-4 py-2 text-sm font-medium rounded-md border
                                                    {{ $student->status === 'active' 
                                                        ? 'border-red-300 text-red-700 bg-red-50 hover:bg-red-100' 
                                                        : 'border-green-300 text-green-700 bg-green-50 hover:bg-green-100' }}">
                                            {{ $student->status === 'active' ? 'Mark as Inactive' : 'Mark as Active' }}
                                        </button>
                                    </form>
                                @endcan
                                
                                @can('students.delete')
                                    <form method="POST" action="{{ route('students.destroy', $student) }}" 
                                          class="w-full"
                                          onsubmit="return confirm('Are you sure you want to delete this student? This action cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="w-full text-left px-4 py-2 text-sm font-medium text-red-700 bg-red-50 border border-red-300 rounded-md hover:bg-red-100">
                                            Delete Student
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </div>

                    <!-- Student Statistics -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Statistics</h3>
                            
                            <div class="space-y-4">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-500">Enrolled Batches</span>
                                    <span class="text-sm font-medium text-gray-900">{{ $student->batches->count() }}</span>
                                </div>
                                
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-500">Total Attendance Records</span>
                                    <span class="text-sm font-medium text-gray-900">{{ $student->attendances->count() }}</span>
                                </div>
                                
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-500">Fee Records</span>
                                    <span class="text-sm font-medium text-gray-900">{{ $student->feeRecords->count() }}</span>
                                </div>
                                
                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-500">Joined Date</span>
                                    <span class="text-sm font-medium text-gray-900">{{ $student->created_at->format('M j, Y') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    @if($student->attendances->count() > 0 || $student->feeRecords->count() > 0)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Activity</h3>
                                
                                <div class="space-y-3">
                                    @foreach($student->attendances->take(3) as $attendance)
                                        <div class="flex items-center space-x-3">
                                            <div class="flex-shrink-0">
                                                <div class="w-2 h-2 rounded-full {{ $attendance->status === 'present' ? 'bg-green-400' : 'bg-red-400' }}"></div>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm text-gray-900">
                                                    {{ ucfirst($attendance->status) }} - {{ $attendance->batch->name ?? 'Unknown Batch' }}
                                                </p>
                                                @if($attendance->date)
                                                    <p class="text-xs text-gray-500">{{ $attendance->date->format('M j, Y') }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                    
                                    @foreach($student->feeRecords->take(2) as $feeRecord)
                                        <div class="flex items-center space-x-3">
                                            <div class="flex-shrink-0">
                                                <div class="w-2 h-2 rounded-full bg-blue-400"></div>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm text-gray-900">
                                                    Fee Payment: ${{ number_format($feeRecord->amount, 2) }}
                                                </p>
                                                @if($feeRecord->payment_date)
                                                    <p class="text-xs text-gray-500">{{ $feeRecord->payment_date->format('M j, Y') }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Fees Section -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Fee Information</h3>
                            
                            @if($student->feeRecords->count() > 0)
                                <div class="space-y-4">
                                    @php
                                        $totalDue = $student->feeRecords->whereIn('status', ['pending', 'overdue'])->sum('amount');
                                        $totalPaid = $student->feeRecords->where('status', 'paid')->sum('paid_amount');
                                        $overdue = $student->feeRecords->where('status', 'overdue')->sum('amount');
                                    @endphp
                                    
                                    <div class="grid grid-cols-3 gap-4">
                                        <div class="text-center p-3 bg-blue-50 rounded-lg">
                                            <div class="text-lg font-bold text-blue-600">${{ number_format($totalPaid, 2) }}</div>
                                            <div class="text-xs text-gray-600 mt-1">Paid</div>
                                        </div>
                                        <div class="text-center p-3 bg-yellow-50 rounded-lg">
                                            <div class="text-lg font-bold text-yellow-600">${{ number_format($totalDue, 2) }}</div>
                                            <div class="text-xs text-gray-600 mt-1">Pending</div>
                                        </div>
                                        <div class="text-center p-3 bg-red-50 rounded-lg">
                                            <div class="text-lg font-bold text-red-600">${{ number_format($overdue, 2) }}</div>
                                            <div class="text-xs text-gray-600 mt-1">Overdue</div>
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-4 border-t border-gray-200">
                                        <h4 class="text-sm font-medium text-gray-900 mb-3">Recent Fee Records</h4>
                                        <div class="space-y-2 max-h-48 overflow-y-auto">
                                            @foreach($student->feeRecords->take(5) as $feeRecord)
                                                <div class="flex justify-between items-center p-2 bg-gray-50 rounded">
                                                    <div>
                                                        <p class="text-sm font-medium text-gray-900">{{ $feeRecord->fee->name ?? 'Fee' }}</p>
                                                        <p class="text-xs text-gray-500">{{ $feeRecord->due_date->format('M d, Y') }}</p>
                                                    </div>
                                                    <div class="text-right">
                                                        <p class="text-sm font-medium text-gray-900">${{ number_format($feeRecord->amount, 2) }}</p>
                                                        <span class="text-xs px-2 py-1 rounded-full {{ $feeRecord->status === 'paid' ? 'bg-green-100 text-green-800' : ($feeRecord->status === 'overdue' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                                            {{ ucfirst($feeRecord->status) }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-6">
                                    <p class="text-sm text-gray-500">No fee records found</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>