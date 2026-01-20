<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Attendance Insights') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            @if($batches->count() > 0)
                <div class="space-y-6">
                    @foreach($batches as $batch)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $batch->name }}</h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-blue-600">{{ $batch->students->count() }}</div>
                                        <div class="text-sm text-gray-500">Total Students</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <h3 class="text-sm font-medium text-gray-900">No Batches</h3>
                        <p class="mt-1 text-sm text-gray-500">You are not assigned to any batches.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>