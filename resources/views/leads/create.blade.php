<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Create Lead') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b">
                    <h1 class="text-2xl font-bold text-gray-900">Create Lead</h1>
                </div>

                <form action="{{ route('leads.store') }}" method="POST" class="p-6 space-y-6">
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('name') border-red-500 @enderror">
                        @error('name')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone *</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('phone') border-red-500 @enderror">
                            @error('phone')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('email') border-red-500 @enderror">
                            @error('email')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="source" class="block text-sm font-medium text-gray-700 mb-2">Source *</label>
                            <select id="source" name="source" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('source') border-red-500 @enderror">
                                <option value="">Select Source</option>
                                <option value="website" {{ old('source') === 'website' ? 'selected' : '' }}>Website</option>
                                <option value="referral" {{ old('source') === 'referral' ? 'selected' : '' }}>Referral</option>
                                <option value="social_media" {{ old('source') === 'social_media' ? 'selected' : '' }}>Social Media</option>
                                <option value="walk_in" {{ old('source') === 'walk_in' ? 'selected' : '' }}>Walk In</option>
                                <option value="call" {{ old('source') === 'call' ? 'selected' : '' }}>Call</option>
                                <option value="other" {{ old('source') === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('source')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select id="status" name="status" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('status') border-red-500 @enderror">
                                <option value="new" {{ old('status') === 'new' ? 'selected' : '' }}>New</option>
                                <option value="contacted" {{ old('status') === 'contacted' ? 'selected' : '' }}>Contacted</option>
                                <option value="interested" {{ old('status') === 'interested' ? 'selected' : '' }}>Interested</option>
                                <option value="converted" {{ old('status') === 'converted' ? 'selected' : '' }}>Converted</option>
                                <option value="lost" {{ old('status') === 'lost' ? 'selected' : '' }}>Lost</option>
                            </select>
                            @error('status')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="interested_program" class="block text-sm font-medium text-gray-700 mb-2">Interested Program</label>
                        <input type="text" id="interested_program" name="interested_program" value="{{ old('interested_program') }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('interested_program') border-red-500 @enderror">
                        @error('interested_program')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="assigned_to" class="block text-sm font-medium text-gray-700 mb-2">Assign To</label>
                        <select id="assigned_to" name="assigned_to"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('assigned_to') border-red-500 @enderror">
                            <option value="">Select Staff Member</option>
                            @foreach($staff as $member)
                            <option value="{{ $member->id }}" {{ old('assigned_to') == $member->id ? 'selected' : '' }}>
                                {{ $member->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('assigned_to')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="follow_up_notes" class="block text-sm font-medium text-gray-700 mb-2">Follow-up Notes</label>
                        <textarea id="follow_up_notes" name="follow_up_notes" rows="3"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('follow_up_notes') border-red-500 @enderror">{{ old('follow_up_notes') }}</textarea>
                        @error('follow_up_notes')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="next_follow_up_at" class="block text-sm font-medium text-gray-700 mb-2">Next Follow-up Date</label>
                        <input type="date" id="next_follow_up_at" name="next_follow_up_at" value="{{ old('next_follow_up_at') }}"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('next_follow_up_at') border-red-500 @enderror">
                        @error('next_follow_up_at')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex gap-4 pt-4">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded">
                            Create Lead
                        </button>
                        <a href="{{ route('leads.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-6 rounded">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
