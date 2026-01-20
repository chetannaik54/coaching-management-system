<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Test Analysis') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            @if($tests->count() > 0)
                <div class="space-y-6">
                    @foreach($tests as $test)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900">{{ $test->title }}</h3>
                                <p class="text-sm text-gray-600">{{ $test->batch->name }}</p>
                                <div class="mt-4 text-sm text-gray-500">
                                    <p>Total Attempts: {{ $test->attempts->count() }}</p>
                                    <p>Total Marks: {{ $test->total_marks }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <h3 class="text-sm font-medium text-gray-900">No Tests</h3>
                        <p class="mt-1 text-sm text-gray-500">No completed tests to analyze.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>