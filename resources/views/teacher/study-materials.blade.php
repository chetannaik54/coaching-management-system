<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Study Materials') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            @if($materials->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($materials as $material)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-900 mb-2">{{ $material->title }}</h3>
                                <p class="text-sm text-gray-600 mb-3">{{ Str::limit($material->description, 100) }}</p>
                                <div class="text-sm text-gray-500">
                                    <p>Class: {{ $material->batch->name }}</p>
                                    <p>Type: {{ strtoupper($material->type) }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-6">{{ $materials->links() }}</div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <h3 class="text-sm font-medium text-gray-900">No Study Materials</h3>
                        <p class="mt-1 text-sm text-gray-500">Upload your first study material.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>