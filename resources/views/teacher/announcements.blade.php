<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Announcements') }}</h2>
            <a href="#" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                Create Announcement
            </a>
        </div>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            @if($announcements->count() > 0)
                <div class="space-y-6">
                    @foreach($announcements as $announcement)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900">{{ $announcement->title }}</h3>
                                        <p class="text-sm text-gray-600">{{ $announcement->created_at->format('M d, Y - H:i') }}</p>
                                    </div>
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-medium rounded-full">
                                        {{ ucfirst($announcement->type) }}
                                    </span>
                                </div>
                                <p class="text-gray-700">{{ $announcement->content }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-6">{{ $announcements->links() }}</div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <h3 class="text-sm font-medium text-gray-900">No Announcements</h3>
                        <p class="mt-1 text-sm text-gray-500">Create your first announcement.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>