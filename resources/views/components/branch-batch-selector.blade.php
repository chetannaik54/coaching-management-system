<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 {{ $compact ? 'p-3' : 'p-4' }} mb-4">
    <div class="flex flex-col {{ $compact ? 'space-y-2' : 'space-y-3' }} sm:flex-row sm:space-y-0 sm:space-x-4">
        
        <!-- Branch Selector -->
        @if($navigationState['can_change_branch'] && count($navigationState['branches']) > 1)
            <div class="flex-1">
                <label for="branch-selector" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3z"/>
                    </svg>
                    Branch
                </label>
                <select 
                    id="branch-selector" 
                    name="select_branch"
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                >
                    <option value="">Select Branch...</option>
                    @foreach($navigationState['branches'] as $branch)
                        <option 
                            value="{{ $branch['id'] }}" 
                            {{ $navigationState['current_branch_id'] == $branch['id'] ? 'selected' : '' }}
                        >
                            {{ $branch['name'] }}
                            @if($branch['status'] !== 'active')
                                ({{ ucfirst($branch['status']) }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>
        @elseif(count($navigationState['branches']) === 1)
            <!-- Single branch display -->
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3z"/>
                    </svg>
                    Branch
                </label>
                <div class="px-3 py-2 text-sm bg-gray-50 border border-gray-300 rounded-md dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    {{ $navigationState['branches'][0]['name'] ?? 'No Branch Selected' }}
                </div>
            </div>
        @endif

        <!-- Batch Selector -->
        @if($showBatchSelector && $navigationState['current_branch_id'])
            <div class="flex-1">
                <label for="batch-selector" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z"/>
                    </svg>
                    Batch
                </label>
                @if(count($navigationState['batches']) > 0)
                    <select 
                        id="batch-selector" 
                        name="select_batch"
                        onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                    >
                        <option value="">All Batches</option>
                        @foreach($navigationState['batches'] as $batch)
                            <option 
                                value="{{ $batch['id'] }}" 
                                {{ $navigationState['current_batch_id'] == $batch['id'] ? 'selected' : '' }}
                            >
                                {{ $batch['name'] }}
                                @if(!$compact)
                                    ({{ $batch['seat_availability'] }})
                                @endif
                                @if($batch['status'] !== 'active')
                                    - {{ ucfirst($batch['status']) }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                @else
                    <div class="px-3 py-2 text-sm bg-gray-50 border border-gray-300 rounded-md text-gray-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-400">
                        No batches available
                    </div>
                @endif
            </div>
        @endif

        <!-- Context Summary (for compact mode) -->
        @if($compact && ($navigationState['current_branch_id'] || $navigationState['current_batch_id']))
            <div class="flex items-center space-x-2 text-sm text-gray-600 dark:text-gray-400">
                @if($navigationState['current_batch_id'])
                    @php
                        $currentBatch = collect($navigationState['batches'])->firstWhere('id', $navigationState['current_batch_id']);
                    @endphp
                    @if($currentBatch)
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                            {{ $currentBatch['seat_availability'] }}
                        </span>
                    @endif
                @endif
            </div>
        @endif

        <!-- Reset Button -->
        @if($navigationState['current_branch_id'] || $navigationState['current_batch_id'])
            <div class="flex items-end">
                <button 
                    type="submit" 
                    name="reset_navigation" 
                    value="1"
                    class="px-3 py-2 text-sm text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 border border-gray-300 rounded-md hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-700 transition-colors"
                    title="Reset filters"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </button>
            </div>
        @endif
    </div>

    <!-- Additional Info (non-compact mode) -->
    @if(!$compact && ($navigationState['current_branch_id'] || $navigationState['current_batch_id']))
        <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-600">
            <div class="flex flex-wrap gap-4 text-sm text-gray-600 dark:text-gray-400">
                @if($navigationState['current_branch_id'])
                    <span>
                        <strong>Branch:</strong> 
                        {{ collect($navigationState['branches'])->firstWhere('id', $navigationState['current_branch_id'])['name'] ?? 'Unknown' }}
                    </span>
                @endif
                
                @if($navigationState['current_batch_id'])
                    @php
                        $currentBatch = collect($navigationState['batches'])->firstWhere('id', $navigationState['current_batch_id']);
                    @endphp
                    @if($currentBatch)
                        <span>
                            <strong>Batch:</strong> {{ $currentBatch['name'] }}
                        </span>
                        <span>
                            <strong>Enrollment:</strong> {{ $currentBatch['seat_availability'] }}
                        </span>
                    @endif
                @endif
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit form when selectors change
    const selectors = document.querySelectorAll('#branch-selector, #batch-selector');
    selectors.forEach(selector => {
        selector.addEventListener('change', function() {
            // Create a form if it doesn't exist
            let form = this.closest('form');
            if (!form) {
                form = document.createElement('form');
                form.method = 'GET';
                form.action = window.location.pathname;
                this.parentNode.appendChild(form);
                form.appendChild(this);
            }
            form.submit();
        });
    });
});
</script>