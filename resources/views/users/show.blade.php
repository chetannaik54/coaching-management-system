@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">{{ $user->name }}</h1>
                <div class="flex gap-2">
                    @can('users.edit')
                    <a href="{{ route('users.edit', $user) }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                    @endcan
                    @can('users.delete')
                    <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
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
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-gray-600 text-sm">Email</p>
                        <p class="font-medium text-gray-900">{{ $user->email }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Phone</p>
                        <p class="font-medium text-gray-900">{{ $user->phone }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Role</p>
                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            {{ $user->roles->first()?->name ? ucfirst($user->roles->first()->name) : 'N/A' }}
                        </span>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Status</p>
                        <span class="px-3 py-1 rounded-full text-xs font-medium
                            @if($user->status === 'active') bg-green-100 text-green-800
                            @else bg-red-100 text-red-800
                            @endif">
                            {{ ucfirst($user->status) }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-gray-600 text-sm">Branch</p>
                        <p class="font-medium text-gray-900">{{ $user->branch->name ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Created</p>
                        <p class="font-medium text-gray-900">{{ $user->created_at->format('M d, Y') }}</p>
                    </div>
                </div>

                <div class="pt-4">
                    <a href="{{ route('users.index') }}" class="text-blue-600 hover:text-blue-900">
                        ← Back to Users
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
