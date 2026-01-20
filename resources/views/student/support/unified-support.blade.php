<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Support Center') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Support Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-1">
                                <p class="text-sm text-gray-500">Pending Doubts</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $pendingDoubts }}</p>
                            </div>
                            <div class="text-yellow-500 text-3xl">?</div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-1">
                                <p class="text-sm text-gray-500">Answered Doubts</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $answeredDoubts }}</p>
                            </div>
                            <div class="text-green-500 text-3xl">✓</div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-1">
                                <p class="text-sm text-gray-500">Open Tickets</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $openTickets }}</p>
                            </div>
                            <div class="text-blue-500 text-3xl">🎫</div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-1">
                                <p class="text-sm text-gray-500">Resolved Tickets</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $resolvedTickets }}</p>
                            </div>
                            <div class="text-purple-500 text-3xl">✔</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <a href="#ask-doubt" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-blue-50 transition">
                            <div class="text-2xl mr-3">❓</div>
                            <div>
                                <p class="font-medium text-gray-900">Ask a Doubt</p>
                                <p class="text-sm text-gray-500">Ask your teacher a question</p>
                            </div>
                        </a>

                        <a href="#create-ticket" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-green-50 transition">
                            <div class="text-2xl mr-3">🎫</div>
                            <div>
                                <p class="font-medium text-gray-900">Create Ticket</p>
                                <p class="text-sm text-gray-500">Report an issue or request help</p>
                            </div>
                        </a>

                        <a href="#faq" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-purple-50 transition">
                            <div class="text-2xl mr-3">📚</div>
                            <div>
                                <p class="font-medium text-gray-900">FAQ</p>
                                <p class="text-sm text-gray-500">Find answers to common questions</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200">
                    <div class="flex space-x-8 px-6" role="tablist">
                        <button class="tab-button active py-4 px-1 border-b-2 border-blue-500 font-medium text-sm text-blue-600" 
                                data-tab="doubts" role="tab">
                            Doubts & Q&A
                        </button>
                        <button class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300" 
                                data-tab="tickets" role="tab">
                            Support Tickets
                        </button>
                    </div>
                </div>

                <!-- Doubts Tab -->
                <div id="doubts-tab" class="tab-content p-6">
                    <!-- Ask New Doubt -->
                    <div id="ask-doubt" class="mb-8 pb-8 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Ask a New Doubt</h3>
                        <form action="{{ route('student.doubts.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>
                                    <select name="batch_id" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="">Choose a class...</option>
                                        @foreach($myBatches as $batch)
                                            <option value="{{ $batch->id }}">{{ $batch->name }} - {{ $batch->subject }}</option>
                                        @endforeach
                                    </select>
                                    @error('batch_id')
                                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Subject/Topic</label>
                                    <input type="text" name="subject" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="e.g., Algebra - Quadratic Equations">
                                    @error('subject')
                                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Your Question</label>
                                <textarea name="question" rows="4" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Describe your doubt in detail..."></textarea>
                                @error('question')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Attach Image (Optional)</label>
                                <input type="file" name="attachments[]" accept="image/*" multiple class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Max 5MB per image</p>
                                @error('attachments.*')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700">
                                    Submit Doubt
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- My Doubts -->
                    <div>
                        <h3 class="text-lg font-medium text-gray-900 mb-4">My Doubts</h3>
                        @if($doubts->count() > 0)
                            <div class="space-y-4">
                                @foreach($doubts as $doubt)
                                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
                                        <div class="flex justify-between items-start mb-3">
                                            <div class="flex-1">
                                                <h4 class="font-semibold text-gray-900">{{ $doubt->subject }}</h4>
                                                <p class="text-sm text-gray-600">{{ $doubt->batch->name }} • {{ $doubt->batch->subject }}</p>
                                                <p class="text-xs text-gray-500">Asked {{ $doubt->created_at->diffForHumans() }}</p>
                                            </div>
                                            <span class="px-3 py-1 text-sm font-medium rounded-full 
                                                {{ $doubt->status === 'answered' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                                {{ ucfirst($doubt->status) }}
                                            </span>
                                        </div>

                                        <div class="mb-3">
                                            <p class="text-sm text-gray-700 bg-gray-50 p-3 rounded">{{ $doubt->question }}</p>
                                        </div>

                                        @if($doubt->answer)
                                            <div class="mb-3 bg-blue-50 p-3 rounded-lg border-l-4 border-blue-500">
                                                <p class="text-sm font-medium text-gray-900 mb-1">Teacher's Answer:</p>
                                                <p class="text-sm text-gray-800">{{ $doubt->answer }}</p>
                                                <p class="text-xs text-gray-600 mt-2">
                                                    <span class="font-medium">{{ $doubt->answeredBy->name ?? 'Teacher' }}</span> • {{ $doubt->answered_at->diffForHumans() }}
                                                </p>
                                            </div>
                                        @endif

                                        <div class="flex justify-between items-center">
                                            <div class="text-xs text-gray-500">
                                                @if($doubt->status === 'pending')
                                                    ⏳ Waiting for teacher response...
                                                @elseif($doubt->status === 'answered')
                                                    ✓ Resolved
                                                @endif
                                            </div>
                                            <form action="{{ route('student.doubts.destroy', $doubt) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-medium" onclick="return confirm('Delete this doubt?')">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if($doubts->hasPages())
                                <div class="mt-6">
                                    {{ $doubts->links() }}
                                </div>
                            @endif
                        @else
                            <div class="text-center py-8 bg-gray-50 rounded-lg">
                                <p class="text-gray-500">No doubts yet. Ask your first question above!</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Tickets Tab -->
                <div id="tickets-tab" class="tab-content hidden p-6">
                    <!-- Create New Ticket -->
                    <div id="create-ticket" class="mb-8 pb-8 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Create Support Ticket</h3>
                        <form action="{{ route('student.helpdesk.store') }}" method="POST" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                                    <select name="category" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="">Select category...</option>
                                        <option value="technical">Technical Issue</option>
                                        <option value="academic">Academic Help</option>
                                        <option value="billing">Billing & Fees</option>
                                        <option value="general">General Inquiry</option>
                                        <option value="other">Other</option>
                                    </select>
                                    @error('category')
                                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Priority</label>
                                    <select name="priority" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                    @error('priority')
                                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                                <input type="text" name="subject" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Brief subject of your issue">
                                @error('subject')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                                <textarea name="description" rows="4" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Describe your issue in detail..."></textarea>
                                @error('description')
                                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-6 py-2 bg-green-600 text-white font-medium rounded-md hover:bg-green-700">
                                    Create Ticket
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- My Tickets -->
                    <div>
                        <h3 class="text-lg font-medium text-gray-900 mb-4">My Support Tickets</h3>
                        @if($tickets->count() > 0)
                            <div class="space-y-4">
                                @foreach($tickets as $ticket)
                                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
                                        <div class="flex justify-between items-start mb-3">
                                            <div class="flex-1">
                                                <div class="flex items-center gap-2">
                                                    <h4 class="font-semibold text-gray-900">{{ $ticket->subject }}</h4>
                                                    <span class="text-xs font-mono text-gray-500">{{ $ticket->ticket_number }}</span>
                                                </div>
                                                <p class="text-sm text-gray-600">{{ ucfirst($ticket->category) }} • {{ $ticket->created_at->diffForHumans() }}</p>
                                            </div>
                                            <div class="flex gap-2">
                                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                                                    {{ $ticket->priority === 'urgent' ? 'bg-red-100 text-red-800' : 
                                                       ($ticket->priority === 'high' ? 'bg-orange-100 text-orange-800' : 
                                                       ($ticket->priority === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800')) }}">
                                                    {{ ucfirst($ticket->priority) }}
                                                </span>
                                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                                                    {{ $ticket->status === 'resolved' ? 'bg-green-100 text-green-800' : 
                                                       ($ticket->status === 'in_progress' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') }}">
                                                    {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                                                </span>
                                            </div>
                                        </div>

                                        <p class="text-sm text-gray-700 mb-3">{{ $ticket->description }}</p>

                                        @if($ticket->assignedTo)
                                            <p class="text-xs text-gray-600">
                                                <span class="font-medium">Assigned to:</span> {{ $ticket->assignedTo->name }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            @if($tickets->hasPages())
                                <div class="mt-6">
                                    {{ $tickets->links() }}
                                </div>
                            @endif
                        @else
                            <div class="text-center py-8 bg-gray-50 rounded-lg">
                                <p class="text-gray-500">No support tickets yet. Create one above if you need help!</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- FAQ Section -->
            <div id="faq" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-6">Frequently Asked Questions</h3>
                    
                    <div class="space-y-4">
                        <details class="border border-gray-200 rounded-lg p-4 cursor-pointer hover:bg-gray-50">
                            <summary class="font-medium text-gray-900 flex justify-between items-center">
                                How do I ask a doubt to my teacher?
                                <span class="text-gray-500">+</span>
                            </summary>
                            <p class="mt-3 text-sm text-gray-700">
                                Go to the "Doubts & Q&A" tab, select your class, enter the subject/topic, and describe your question in detail. You can also attach images if needed. Your teacher will answer your doubt as soon as possible.
                            </p>
                        </details>

                        <details class="border border-gray-200 rounded-lg p-4 cursor-pointer hover:bg-gray-50">
                            <summary class="font-medium text-gray-900 flex justify-between items-center">
                                What's the difference between a doubt and a support ticket?
                                <span class="text-gray-500">+</span>
                            </summary>
                            <p class="mt-3 text-sm text-gray-700">
                                <strong>Doubts</strong> are academic questions for your teacher about course content. <strong>Support Tickets</strong> are for technical issues, billing questions, or general inquiries that need to be resolved by the support team.
                            </p>
                        </details>

                        <details class="border border-gray-200 rounded-lg p-4 cursor-pointer hover:bg-gray-50">
                            <summary class="font-medium text-gray-900 flex justify-between items-center">
                                How long does it take to get a response?
                                <span class="text-gray-500">+</span>
                            </summary>
                            <p class="mt-3 text-sm text-gray-700">
                                Teachers typically respond to doubts within 24-48 hours. Support tickets are handled based on priority - urgent issues are addressed within 2 hours, high priority within 4 hours, and others within 24 hours.
                            </p>
                        </details>

                        <details class="border border-gray-200 rounded-lg p-4 cursor-pointer hover:bg-gray-50">
                            <summary class="font-medium text-gray-900 flex justify-between items-center">
                                Can I delete my doubt or ticket after submitting?
                                <span class="text-gray-500">+</span>
                            </summary>
                            <p class="mt-3 text-sm text-gray-700">
                                Yes, you can delete your own doubts and tickets anytime. However, if a response has already been provided, we recommend keeping it for reference.
                            </p>
                        </details>

                        <details class="border border-gray-200 rounded-lg p-4 cursor-pointer hover:bg-gray-50">
                            <summary class="font-medium text-gray-900 flex justify-between items-center">
                                How do I contact support directly?
                                <span class="text-gray-500">+</span>
                            </summary>
                            <p class="mt-3 text-sm text-gray-700">
                                For urgent issues, create a support ticket with "Urgent" priority. You can also reach out to the support team through the contact information provided in your institution's website.
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.tab-button').forEach(button => {
            button.addEventListener('click', function() {
                const tabName = this.dataset.tab;
                
                // Hide all tabs
                document.querySelectorAll('.tab-content').forEach(tab => {
                    tab.classList.add('hidden');
                });
                
                // Remove active state from all buttons
                document.querySelectorAll('.tab-button').forEach(btn => {
                    btn.classList.remove('border-blue-500', 'text-blue-600');
                    btn.classList.add('border-transparent', 'text-gray-500');
                });
                
                // Show selected tab
                document.getElementById(tabName + '-tab').classList.remove('hidden');
                
                // Add active state to clicked button
                this.classList.remove('border-transparent', 'text-gray-500');
                this.classList.add('border-blue-500', 'text-blue-600');
            });
        });

        // Smooth scroll to sections
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</x-app-layout>
