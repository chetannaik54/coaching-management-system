<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Leads') }}</h2>
                <p class="text-sm text-gray-600 mt-1">Manage student leads and inquiries</p>
            </div>
            @can('leads.create')
            <div class="flex gap-2">
                <a href="{{ route('leads.analytics.index') }}" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                    📊 Analytics
                </a>
                <a href="{{ route('leads.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    + New Lead
                </a>
            </div>
            @else
            <a href="{{ route('leads.analytics.index') }}" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                📊 Analytics
            </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-gray-600 text-sm font-medium">Total Leads</div>
                    <div class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['total_leads'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-gray-600 text-sm font-medium">New</div>
                    <div class="text-3xl font-bold text-blue-600 mt-2">{{ $stats['new_leads'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-gray-600 text-sm font-medium">Converted</div>
                    <div class="text-3xl font-bold text-green-600 mt-2">{{ $stats['converted'] }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-gray-600 text-sm font-medium">Lost</div>
                    <div class="text-3xl font-bold text-red-600 mt-2">{{ $stats['lost'] }}</div>
                </div>
            </div>

            <!-- Leads Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                @if($leads->count() > 0)
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Contact</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Source</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Assigned To</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($leads as $lead)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium text-gray-900">{{ $lead->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <div>{{ $lead->phone }}</div>
                                <div>{{ $lead->email }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                    {{ ucfirst(str_replace('_', ' ', $lead->source)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-medium
                                    @if($lead->status === 'new') bg-blue-100 text-blue-800
                                    @elseif($lead->status === 'contacted') bg-yellow-100 text-yellow-800
                                    @elseif($lead->status === 'interested') bg-green-100 text-green-800
                                    @elseif($lead->status === 'converted') bg-purple-100 text-purple-800
                                    @else bg-red-100 text-red-800
                                    @endif">
                                    {{ ucfirst($lead->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $lead->assignedTo->name ?? 'Unassigned' }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('leads.show', $lead) }}" class="text-blue-600 hover:text-blue-900 mr-3">View</a>
                                @can('leads.edit')
                                <a href="{{ route('leads.edit', $lead) }}" class="text-green-600 hover:text-green-900 mr-3">Edit</a>
                                @endcan
                                @can('leads.delete')
                                <form action="{{ route('leads.destroy', $lead) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Pagination -->
                <div class="px-6 py-4 border-t">
                    {{ $leads->links() }}
                </div>
                @else
                <div class="p-6 text-center text-gray-600">
                    <p>No leads found.</p>
                    @can('leads.create')
                    <a href="{{ route('leads.create') }}" class="text-blue-600 hover:text-blue-900 mt-2 inline-block">Create one now</a>
                    @endcan
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
