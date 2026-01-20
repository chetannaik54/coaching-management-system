<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Assignments') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            @if($assignments->count() > 0)
                <div class="space-y-6">
                    @foreach($assignments as $assignment)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900">{{ $assignment->title }}</h3>
                                        <p class="text-sm text-gray-600">{{ $assignment->batch->name }}</p>
                                    </div>
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-medium rounded-full">
                                        {{ $assignment->submissions->count() }} Submissions
                                    </span>
                                </div>
                                <p class="text-gray-700 mb-3">{{ $assignment->description }}</p>
                                <div class="flex justify-between text-sm text-gray-500">
                                    <span>Due: {{ $assignment->due_date->format('M d, Y - H:i') }}</span>
                                    <span>Max Marks: {{ $assignment->max_marks }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-6">{{ $assignments->links() }}</div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <h3 class="text-sm font-medium text-gray-900">No Assignments</h3>
                        <p class="mt-1 text-sm text-gray-500">Create your first assignment.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>