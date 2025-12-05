<div class="space-y-6">
    <!-- Header with filters -->
    <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 rounded-full flex items-center justify-center">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Audit Timeline</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Activity performed by {{ $admin->name }}</p>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="flex flex-wrap gap-2">
            <select wire:model.live="eventFilter" class="text-sm border border-gray-300 dark:border-gray-600 rounded-md px-3 py-1 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100">
                <option value="">All Events</option>
                <option value="created">Created</option>
                <option value="updated">Updated</option>
                <option value="deleted">Deleted</option>
                <option value="restored">Restored</option>
            </select>
            <select wire:model.live="modelFilter" class="text-sm border border-gray-300 dark:border-gray-600 rounded-md px-3 py-1 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100">
                <option value="">All Models</option>
                <option value="Admin">Admin</option>
                <option value="Client">Client</option>
                <option value="Category">Category</option>
            </select>
        </div>
    </div>

    <!-- Timeline -->
    <div class="relative">
        @if($audits->count() > 0)
            <div class="space-y-4">
                @foreach($audits as $audit)
                    <div class="relative flex items-start space-x-4 group">
                        <!-- Timeline line -->
                        @if(!$loop->last)
                            <div class="absolute left-4 top-8 w-0.5 h-full bg-gray-200 dark:bg-gray-700"></div>
                        @endif
                        
                        <!-- Event icon -->
                        <div class="relative z-10 flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center
                            @if($audit->event === 'created') bg-green-100 dark:bg-green-900 text-green-600 dark:text-green-400
                            @elseif($audit->event === 'updated') bg-yellow-100 dark:bg-yellow-900 text-yellow-600 dark:text-yellow-400
                            @elseif($audit->event === 'deleted') bg-red-100 dark:bg-red-900 text-red-600 dark:text-red-400
                            @elseif($audit->event === 'restored') bg-blue-100 dark:bg-blue-900 text-blue-600 dark:text-blue-400
                            @else bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400
                            @endif">
                            @if($audit->event === 'created')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                            @elseif($audit->event === 'updated')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            @elseif($audit->event === 'deleted')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            @elseif($audit->event === 'restored')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                            @else
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            @endif
                        </div>
                        
                        <!-- Event content -->
                        <div class="flex-1 min-w-0 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 shadow-sm">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center space-x-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        @if($audit->event === 'created') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                                        @elseif($audit->event === 'updated') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                                        @elseif($audit->event === 'deleted') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                                        @elseif($audit->event === 'restored') bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200
                                        @else bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200
                                        @endif">
                                        {{ ucfirst($audit->event) }}
                                    </span>
                                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}
                                    </span>
                                </div>
                                <time class="text-xs text-gray-500 dark:text-gray-400" datetime="{{ $audit->created_at->toISOString() }}">
                                    {{ $audit->created_at->diffForHumans() }}
                                </time>
                            </div>
                            
                            <!-- Changes summary -->
                            @if($audit->old_values || $audit->new_values)
                                <div class="mt-3 space-y-2">
                                    @php
                                        $changes = [];
                                        $oldValues = $audit->old_values ?? [];
                                        $newValues = $audit->new_values ?? [];
                                        
                                        // Show created fields
                                        foreach ($newValues as $key => $value) {
                                            if (!isset($oldValues[$key])) {
                                                $changes[] = [
                                                    'type' => 'created',
                                                    'field' => $key,
                                                    'value' => $value
                                                ];
                                            }
                                        }
                                        
                                        // Show updated fields
                                        foreach ($oldValues as $key => $oldValue) {
                                            if (isset($newValues[$key]) && $oldValue !== $newValues[$key]) {
                                                $changes[] = [
                                                    'type' => 'updated',
                                                    'field' => $key,
                                                    'old_value' => $oldValue,
                                                    'new_value' => $newValues[$key]
                                                ];
                                            }
                                        }
                                        
                                        // Show deleted fields
                                        foreach ($oldValues as $key => $oldValue) {
                                            if (!isset($newValues[$key])) {
                                                $changes[] = [
                                                    'type' => 'deleted',
                                                    'field' => $key,
                                                    'value' => $oldValue
                                                ];
                                            }
                                        }
                                    @endphp
                                    
                                    @foreach(isset($expandedAudits[$audit->id]) ? $changes : array_slice($changes, 0, 3) as $change)
                                        <div class="text-sm font-mono bg-gray-50 dark:bg-gray-900 p-2 rounded">
                                            @if($change['type'] === 'created')
                                                <div class="flex items-center">
                                                    <span class="text-green-600 dark:text-green-400 mr-2">+</span>
                                                    <span class="font-semibold">{{ Str::headline($change['field']) }}:</span>
                                                    <span class="ml-2 text-gray-600 dark:text-gray-400">{{ $this->formatValue($change['value']) }}</span>
                                                </div>
                                            @elseif($change['type'] === 'updated')
                                                <div class="space-y-1">
                                                    <div class="flex items-center">
                                                        <span class="text-yellow-600 dark:text-yellow-400 mr-2">~</span>
                                                        <span class="font-semibold">{{ Str::headline($change['field']) }}:</span>
                                                    </div>
                                                    <div class="ml-6 space-y-1">
                                                        <div class="text-red-600 dark:text-red-400">
                                                            - {{ $this->formatValue($change['old_value']) }}
                                                        </div>
                                                        <div class="text-green-600 dark:text-green-400">
                                                            + {{ $this->formatValue($change['new_value']) }}
                                                        </div>
                                                    </div>
                                                </div>
                                            @elseif($change['type'] === 'deleted')
                                                <div class="flex items-center">
                                                    <span class="text-red-600 dark:text-red-400 mr-2">-</span>
                                                    <span class="font-semibold">{{ Str::headline($change['field']) }}:</span>
                                                    <span class="ml-2 text-gray-600 dark:text-gray-400">{{ $this->formatValue($change['value']) }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                    
                                    @if(count($changes) > 3)
                                        <div class="flex items-center space-x-2">
                                            <button wire:click.prevent="toggleExpand({{ $audit->id }})" 
                                                    type="button"
                                                    class="text-xs text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 font-medium">
                                                @if(isset($expandedAudits[$audit->id]))
                                                    Show less
                                                @else
                                                    Show all {{ count($changes) }} changes
                                                @endif
                                            </button>
                                            <!-- Loading spinner for this specific audit -->
                                            <div wire:loading wire:target="toggleExpand({{ $audit->id }})" class="flex items-center">
                                                <div class="animate-spin rounded-full h-3 w-3 border-b border-blue-600"></div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                            
                            <!-- Additional info -->
                            <div class="mt-3 flex items-center space-x-4 text-xs text-gray-500 dark:text-gray-400">
                                @if($audit->ip_address)
                                    <span>IP: {{ $audit->ip_address }}</span>
                                @endif
                                @if($audit->user_agent)
                                    <span class="truncate max-w-xs">{{ $audit->user_agent }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <!-- Pagination -->
            <div class="mt-6">
                {{ $audits->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No audit logs found</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">This admin hasn't performed any actions yet.</p>
            </div>
        @endif
    </div>
</div>
