@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">{{ $branch->name }}</h1>
                <div class="flex gap-2">
                    @can('branches.edit')
                    <a href="{{ route('branches.edit', $branch) }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                    @endcan
                    @can('branches.delete')
                    <form action="{{ route('branches.destroy', $branch) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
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
                <!-- Branch Details -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-gray-600 text-sm">Status</p>
                        <span class="px-3 py-1 rounded-full text-xs font-medium
                            @if($branch->status === 'active') bg-green-100 text-green-800
                            @else bg-red-100 text-red-800
                            @endif">
                            {{ ucfirst($branch->status) }}
                        </span>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Phone</p>
                        <p class="font-medium text-gray-900">{{ $branch->phone }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Email</p>
                        <p class="font-medium text-gray-900">{{ $branch->email }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Created</p>
                        <p class="font-medium text-gray-900">{{ $branch->created_at->format('M d, Y') }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-gray-600 text-sm font-medium mb-2">Address</p>
                    <p class="text-gray-900">{{ $branch->address }}</p>
                </div>

                <!-- Statistics -->
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 bg-gray-50 p-4 rounded-lg">
                    <div class="text-center">
                        <p class="text-gray-600 text-sm">Total Users</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['total_users'] }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-gray-600 text-sm">Total Students</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['total_students'] }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-gray-600 text-sm">Total Batches</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['total_batches'] }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-gray-600 text-sm">Active Leads</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $stats['active_leads'] }}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-gray-600 text-sm">Total Fees</p>
                        <p class="text-2xl font-bold text-gray-900">₹{{ number_format($stats['total_fees']) }}</p>
                    </div>
                </div>

                <!-- Back Button -->
                <div class="pt-4">
                    <a href="{{ route('branches.index') }}" class="text-blue-600 hover:text-blue-900">
                        ← Back to Branches
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
