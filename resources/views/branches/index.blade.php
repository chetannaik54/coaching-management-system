@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Branches</h1>
                <p class="text-gray-600 mt-1">Manage institute branches</p>
            </div>
            @can('branches.create')
            <a href="{{ route('branches.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                + New Branch
            </a>
            @endcan
        </div>

        <!-- Branches Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($branches as $branch)
            <div class="bg-white rounded-lg shadow hover:shadow-lg transition">
                <div class="p-6">
                    <div class="flex justify-between items-start mb-4">
                        <h3 class="text-lg font-bold text-gray-900">{{ $branch->name }}</h3>
                        <span class="px-3 py-1 rounded-full text-xs font-medium
                            @if($branch->status === 'active') bg-green-100 text-green-800
                            @else bg-red-100 text-red-800
                            @endif">
                            {{ ucfirst($branch->status) }}
                        </span>
                    </div>

                    <div class="space-y-2 text-sm text-gray-600 mb-4">
                        <p><strong>Address:</strong> {{ $branch->address }}</p>
                        <p><strong>Phone:</strong> {{ $branch->phone }}</p>
                        <p><strong>Email:</strong> {{ $branch->email }}</p>
                    </div>

                    <div class="flex gap-2">
                        <a href="{{ route('branches.show', $branch) }}" class="flex-1 text-center bg-blue-100 text-blue-700 hover:bg-blue-200 py-2 rounded text-sm font-medium">
                            View
                        </a>
                        @can('branches.edit')
                        <a href="{{ route('branches.edit', $branch) }}" class="flex-1 text-center bg-green-100 text-green-700 hover:bg-green-200 py-2 rounded text-sm font-medium">
                            Edit
                        </a>
                        @endcan
                        @can('branches.delete')
                        <form action="{{ route('branches.destroy', $branch) }}" method="POST" class="flex-1" onsubmit="return confirm('Are you sure?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full bg-red-100 text-red-700 hover:bg-red-200 py-2 rounded text-sm font-medium">
                                Delete
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
            @empty
            <div class="col-span-full text-center py-12">
                <p class="text-gray-600 mb-4">No branches found.</p>
                @can('branches.create')
                <a href="{{ route('branches.create') }}" class="text-blue-600 hover:text-blue-900">Create one now</a>
                @endcan
            </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $branches->links() }}
        </div>
    </div>
</div>
@endsection
