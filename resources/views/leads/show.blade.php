<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Lead Details') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">{{ $lead->name }}</h1>
                <div class="flex gap-2">
                    @can('leads.edit')
                    <a href="{{ route('leads.edit', $lead) }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                    @endcan
                    @can('leads.delete')
                    <form action="{{ route('leads.destroy', $lead) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                            Delete
                        </button>
                    </form>
                    @endcan
                </div>
            </div>

            <div class="p-6 space-y-6">
                <!-- Contact Information -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-gray-600 text-sm">Phone</p>
                        <p class="font-medium text-gray-900">{{ $lead->phone }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Email</p>
                        <p class="font-medium text-gray-900">{{ $lead->email }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Source</p>
                        <p class="font-medium text-gray-900">{{ ucfirst(str_replace('_', ' ', $lead->source)) }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Status</p>
                        <span class="px-3 py-1 rounded-full text-xs font-medium
                            @if($lead->status === 'new') bg-blue-100 text-blue-800
                            @elseif($lead->status === 'contacted') bg-yellow-100 text-yellow-800
                            @elseif($lead->status === 'interested') bg-green-100 text-green-800
                            @elseif($lead->status === 'converted') bg-purple-100 text-purple-800
                            @else bg-red-100 text-red-800
                            @endif">
                            {{ ucfirst($lead->status) }}
                        </span>
                    </div>
                </div>

                <!-- Lead Details -->
                <div class="grid grid-cols-2 gap-4 bg-gray-50 p-4 rounded-lg">
                    <div>
                        <p class="text-gray-600 text-sm">Interested Program</p>
                        <p class="font-medium text-gray-900">{{ $lead->interested_program ?? 'Not specified' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Assigned To</p>
                        <p class="font-medium text-gray-900">{{ $lead->assignedTo->name ?? 'Unassigned' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Last Contacted</p>
                        <p class="font-medium text-gray-900">
                            @if($lead->last_contacted_at)
                                {{ $lead->last_contacted_at->format('M d, Y') }} ({{ $lead->last_contacted_at->diffForHumans() }})
                            @else
                                Never
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Next Follow-up</p>
                        <p class="font-medium text-gray-900">
                            @if($lead->next_follow_up_at)
                                {{ $lead->next_follow_up_at->format('M d, Y') }}
                                @if($lead->next_follow_up_at->isPast())
                                <span class="text-red-600 text-xs">(Overdue)</span>
                                @endif
                            @else
                                Not scheduled
                            @endif
                        </p>
                    </div>
                </div>

                <!-- Follow-up Notes -->
                @if($lead->follow_up_notes)
                <div>
                    <p class="text-gray-600 text-sm font-medium mb-2">Follow-up Notes</p>
                    <div class="bg-gray-50 rounded-lg p-4 text-gray-900 whitespace-pre-wrap">
                        {{ $lead->follow_up_notes }}
                    </div>
                </div>
                @endif

                <!-- Conversion Information -->
                @if($lead->isConverted())
                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <p class="text-green-800">
                        <strong>Converted to Student:</strong> 
                        <a href="{{ route('students.show', $lead->convertedStudent) }}" class="text-green-600 hover:text-green-900 underline">
                            {{ $lead->convertedStudent->name }}
                        </a>
                        on {{ $lead->converted_at->format('M d, Y') }}
                    </p>
                </div>
                @elseif(!$lead->isLost())
                <div class="flex gap-2">
                    @can('leads.edit')
                    <a href="{{ route('leads.convert-form', $lead) }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Convert to Student
                    </a>
                    <form action="{{ route('leads.mark-as-lost', $lead) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded" 
                                onclick="return confirm('Are you sure you want to mark this lead as lost?')">
                            Mark as Lost
                        </button>
                    </form>
                    @endcan
                </div>
                @endif

                <!-- Back Button -->
                <div class="pt-4">
                    <a href="{{ route('leads.index') }}" class="text-blue-600 hover:text-blue-900">
                        ← Back to Leads
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
</x-app-layout>
