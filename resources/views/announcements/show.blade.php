@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h1 class="text-2xl font-bold text-gray-900">{{ $announcement->title }}</h1>
                <div class="flex gap-2">
                    @can('announcements.edit')
                    <a href="{{ route('announcements.edit', $announcement) }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                        Edit
                    </a>
                    @endcan
                    @can('announcements.delete')
                    <form action="{{ route('announcements.destroy', $announcement) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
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
                <!-- Meta Information -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-gray-600 text-sm">Type</p>
                        <p class="font-medium text-gray-900">{{ ucfirst($announcement->type) }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Status</p>
                        <span class="px-3 py-1 rounded-full text-xs font-medium
                            @if($announcement->status === 'active') bg-green-100 text-green-800
                            @else bg-red-100 text-red-800
                            @endif">
                            {{ ucfirst($announcement->status) }}
                        </span>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Created By</p>
                        <p class="font-medium text-gray-900">{{ $announcement->createdBy->name ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Created At</p>
                        <p class="font-medium text-gray-900">{{ $announcement->created_at->format('M d, Y') }}</p>
                    </div>
                </div>

                <!-- Expiry Information -->
                @if($announcement->expires_at)
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <p class="text-yellow-800">
                        <strong>Expires:</strong> {{ $announcement->expires_at->format('M d, Y') }}
                        @if($announcement->expires_at->isPast())
                        <span class="text-red-600">(Expired)</span>
                        @else
                        <span class="text-green-600">({{ $announcement->expires_at->diffForHumans() }})</span>
                        @endif
                    </p>
                </div>
                @endif

                <!-- Target Batches -->
                @if($announcement->target_batches)
                <div>
                    <p class="text-gray-600 text-sm font-medium mb-2">Target Batches</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($announcement->target_batches as $batchId)
                        @php
                        $batch = \App\Models\Batch::find($batchId);
                        @endphp
                        @if($batch)
                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                            {{ $batch->name }}
                        </span>
                        @endif
                        @endforeach
                    </div>
                </div>
                @else
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <p class="text-blue-800">This announcement is visible to all batches.</p>
                </div>
                @endif

                <!-- Content -->
                <div>
                    <p class="text-gray-600 text-sm font-medium mb-2">Content</p>
                    <div class="bg-gray-50 rounded-lg p-4 text-gray-900 whitespace-pre-wrap">
                        {{ $announcement->content }}
                    </div>
                </div>

                <!-- Back Button -->
                <div class="pt-4">
                    <a href="{{ route('announcements.index') }}" class="text-blue-600 hover:text-blue-900">
                        ← Back to Announcements
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
