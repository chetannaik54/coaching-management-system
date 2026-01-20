@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Announcements</h1>
                <p class="text-gray-600 mt-1">Manage system announcements</p>
            </div>
            @can('announcements.create')
            <a href="{{ route('announcements.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                + New Announcement
            </a>
            @endcan
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Total Announcements</div>
                <div class="text-3xl font-bold text-gray-900 mt-2">{{ $announcements->total() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Active</div>
                <div class="text-3xl font-bold text-green-600 mt-2">{{ $announcements->where('status', 'active')->count() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Inactive</div>
                <div class="text-3xl font-bold text-red-600 mt-2">{{ $announcements->where('status', 'inactive')->count() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-gray-600 text-sm font-medium">Urgent</div>
                <div class="text-3xl font-bold text-orange-600 mt-2">{{ $announcements->where('type', 'urgent')->count() }}</div>
            </div>
        </div>

        <!-- Announcements Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            @if($announcements->count() > 0)
            <table class="w-full">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Title</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Created By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Expires</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($announcements as $announcement)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">{{ $announcement->title }}</div>
                            <div class="text-sm text-gray-600">{{ Str::limit($announcement->content, 50) }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-medium
                                @if($announcement->type === 'urgent') bg-red-100 text-red-800
                                @elseif($announcement->type === 'event') bg-blue-100 text-blue-800
                                @elseif($announcement->type === 'academic') bg-green-100 text-green-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst($announcement->type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-medium
                                @if($announcement->status === 'active') bg-green-100 text-green-800
                                @else bg-red-100 text-red-800
                                @endif">
                                {{ ucfirst($announcement->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $announcement->createdBy->name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            @if($announcement->expires_at)
                                {{ $announcement->expires_at->format('M d, Y') }}
                            @else
                                No expiry
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <a href="{{ route('announcements.show', $announcement) }}" class="text-blue-600 hover:text-blue-900 mr-3">View</a>
                            @can('announcements.edit')
                            <a href="{{ route('announcements.edit', $announcement) }}" class="text-green-600 hover:text-green-900 mr-3">Edit</a>
                            @endcan
                            @can('announcements.delete')
                            <form action="{{ route('announcements.destroy', $announcement) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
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
                {{ $announcements->links() }}
            </div>
            @else
            <div class="p-6 text-center text-gray-600">
                <p>No announcements found.</p>
                @can('announcements.create')
                <a href="{{ route('announcements.create') }}" class="text-blue-600 hover:text-blue-900 mt-2 inline-block">Create one now</a>
                @endcan
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
