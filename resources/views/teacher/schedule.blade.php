<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Schedule') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Weekly Timetable</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left py-3 px-4 font-medium text-gray-900">Day</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-900">Classes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day)
                                    <tr class="{{ strtolower(now()->format('l')) === $day ? 'bg-blue-50' : '' }}">
                                        <td class="py-4 px-4 font-medium text-gray-900 capitalize">
                                            {{ $day }}
                                            @if(strtolower(now()->format('l')) === $day)
                                                <span class="ml-2 px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded-full">Today</span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-4">
                                            @if(isset($schedule[$day]) && count($schedule[$day]) > 0)
                                                <div class="space-y-2">
                                                    @foreach($schedule[$day] as $class)
                                                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                                            <div class="flex-1">
                                                                <h4 class="font-medium text-gray-900">{{ $class->name }}</h4>
                                                                <p class="text-sm text-gray-600">{{ $class->subject }}</p>
                                                                <p class="text-sm text-gray-500">Students: {{ $class->students->count() }}</p>
                                                            </div>
                                                            <div class="text-right">
                                                                <p class="text-sm font-medium text-gray-900">{{ $class->start_time }} - {{ $class->end_time }}</p>
                                                                @if($class->room)
                                                                    <p class="text-sm text-gray-500">{{ $class->room }}</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-gray-500 text-sm">No classes scheduled</p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>