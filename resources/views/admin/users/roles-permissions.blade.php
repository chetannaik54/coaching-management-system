<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Roles & Permissions') }}</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Manage Roles & Permissions</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="font-medium text-gray-900 mb-3">Roles ({{ $roles->count() }})</h4>
                            <div class="space-y-2">
                                @foreach($roles as $role)
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <p class="text-sm font-medium text-gray-900">{{ $role->name }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900 mb-3">Permissions ({{ $permissions->count() }})</h4>
                            <div class="space-y-2">
                                @foreach($permissions->take(10) as $permission)
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <p class="text-sm font-medium text-gray-900">{{ $permission->name }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>