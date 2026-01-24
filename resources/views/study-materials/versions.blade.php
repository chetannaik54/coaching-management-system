<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Version History: ') . $material->title }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('study-materials.show', $material) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    View Current
                </a>
                <a href="{{ route('study-materials.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    ← Back to Materials
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <!-- Material Info -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">{{ $material->title }}</h3>
                            <p class="text-sm text-gray-600">Batch: {{ $material->batch->name }}</p>
                        </div>
                        <div class="text-sm text-gray-500">
                            Total Versions: {{ $versions->count() }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Version History -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Version History</h3>
                    
                    @if($versions->count() > 0)
                        <div class="space-y-4">
                            @foreach($versions as $index => $version)
                                <div class="border border-gray-200 rounded-lg p-4 {{ $version->id === $material->id ? 'bg-blue-50 border-blue-300' : '' }}">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center space-x-3 mb-2">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                    {{ $version->id === $material->id ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' }}">
                                                    {{ $version->id === $material->id ? 'Current Version' : 'Version ' . ($versions->count() - $index) }}
                                                </span>
                                                
                                                @if($version->version)
                                                    <span class="text-xs text-gray-500">{{ $version->version }}</span>
                                                @endif
                                                
                                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full
                                                    @if ($version->type === 'pdf') bg-red-100 text-red-800
                                                    @elseif ($version->type === 'document') bg-blue-100 text-blue-800
                                                    @elseif ($version->type === 'presentation') bg-orange-100 text-orange-800
                                                    @elseif ($version->type === 'image') bg-green-100 text-green-800
                                                    @elseif ($version->type === 'video') bg-purple-100 text-purple-800
                                                    @else bg-gray-100 text-gray-800
                                                    @endif">
                                                    {{ ucfirst($version->type) }}
                                                </span>
                                            </div>
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600">
                                                <div>
                                                    <span class="font-medium">Uploaded by:</span> {{ $version->teacher->name }}
                                                </div>
                                                <div>
                                                    <span class="font-medium">Date:</span> {{ $version->created_at->format('M d, Y \a\t g:i A') }}
                                                </div>
                                                @if($version->file_size)
                                                    <div>
                                                        <span class="font-medium">Size:</span> {{ $version->getFileSizeFormatted() }}
                                                    </div>
                                                @endif
                                            </div>
                                            
                                            @if($version->description)
                                                <div class="mt-2">
                                                    <span class="font-medium text-sm text-gray-700">Description:</span>
                                                    <p class="text-sm text-gray-600 mt-1">{{ $version->description }}</p>
                                                </div>
                                            @endif
                                            
                                            @if($version->original_filename)
                                                <div class="mt-2">
                                                    <span class="font-medium text-sm text-gray-700">Original filename:</span>
                                                    <span class="text-sm text-gray-600">{{ $version->original_filename }}</span>
                                                </div>
                                            @endif
                                        </div>
                                        
                                        <div class="flex flex-col space-y-2 ml-4">
                                            <!-- Download Button -->
                                            @if($version->type === 'link')
                                                <a href="{{ $version->external_link }}" target="_blank" class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded text-white bg-blue-600 hover:bg-blue-700">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                                    </svg>
                                                    Open Link
                                                </a>
                                            @elseif($version->file_path)
                                                @can('materials.download')
                                                    <a href="{{ route('study-materials.download', $version) }}" class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded text-white bg-green-600 hover:bg-green-700">
                                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                        </svg>
                                                        Download
                                                    </a>
                                                @endcan
                                            @endif
                                            
                                            <!-- View Button -->
                                            <a href="{{ route('study-materials.show', $version) }}" class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                                View
                                            </a>
                                            
                                            <!-- Restore Button (only for non-current versions) -->
                                            @if($version->id !== $material->id)
                                                @can('materials.edit')
                                                    <form method="POST" action="{{ route('study-materials.restore', [$material, $version]) }}" onsubmit="return confirm('Are you sure you want to restore this version? This will create a new version based on the selected one.');">
                                                        @csrf
                                                        <button type="submit" class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded text-white bg-indigo-600 hover:bg-indigo-700">
                                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                                            </svg>
                                                            Restore
                                                        </button>
                                                    </form>
                                                @endcan
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-8">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No versions found</h3>
                            <p class="mt-1 text-sm text-gray-500">No version history available for this material.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>