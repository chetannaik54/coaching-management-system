<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Assign Teacher to Batch') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                        <h3 class="font-semibold text-gray-900 mb-2">Batch Information</h3>
                        <p class="text-sm text-gray-700"><strong>Name:</strong> {{ $batch->name }}</p>
                        <p class="text-sm text-gray-700"><strong>Subject:</strong> {{ $batch->subject }}</p>
                        <p class="text-sm text-gray-700"><strong>Students:</strong> {{ $batch->students->count() }}</p>
                        <p class="text-sm text-gray-700"><strong>Schedule:</strong> {{ implode(', ', $batch->days_of_week ?? []) }} @ {{ $batch->start_time }} - {{ $batch->end_time }}</p>
                    </div>

                    <form action="{{ route('batch-assignments.update', $batch) }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Teacher</label>
                            <select name="teacher_id" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Choose a teacher...</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" {{ $batch->teacher_id === $teacher->id ? 'selected' : '' }}>
                                        {{ $teacher->name }} ({{ $teacher->email }})
                                    </option>
                                @endforeach
                            </select>
                            @error('teacher_id')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end space-x-3">
                            <a href="{{ route('batch-assignments.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                                Cancel
                            </a>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                Assign Teacher
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
