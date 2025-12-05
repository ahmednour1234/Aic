<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('Event') }}</h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                @if($audit->event === 'created') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                @elseif($audit->event === 'updated') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                @elseif($audit->event === 'deleted') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                @elseif($audit->event === 'restored') bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200
                @else bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200
                @endif">
                {{ ucfirst($audit->event) }}
            </span>
        </div>
        
        <div>
            <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('Model') }}</h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                {{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}
            </span>
        </div>
    </div>

    <div>
        <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('IP Address') }}</h3>
        <p class="text-sm text-gray-600 dark:text-gray-400 font-mono">{{ $audit->ip_address ?? 'N/A' }}</p>
    </div>

    <div>
        <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('User Agent') }}</h3>
        <p class="text-sm text-gray-600 dark:text-gray-400 break-all">{{ $audit->user_agent ?? 'N/A' }}</p>
    </div>

    <div>
        <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('Created At') }}</h3>
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $audit->created_at->format('Y-m-d H:i:s') }}</p>
    </div>

    @if($audit->old_values || $audit->new_values)
        <div class="border-t pt-4">
            <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-3">{{ __('Changes') }}</h3>
            
            @if($audit->old_values)
                <div class="mb-4">
                    <h4 class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-2">{{ __('Old Values') }}</h4>
                    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-md p-3">
                        <pre class="text-xs text-red-800 dark:text-red-200 whitespace-pre-wrap">{{ json_encode($audit->old_values, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
            @endif

            @if($audit->new_values)
                <div>
                    <h4 class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-2">{{ __('New Values') }}</h4>
                    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-md p-3">
                        <pre class="text-xs text-green-800 dark:text-green-200 whitespace-pre-wrap">{{ json_encode($audit->new_values, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if($audit->tags)
        <div class="border-t pt-4">
            <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">{{ __('Tags') }}</h3>
            <div class="flex flex-wrap gap-1">
                @foreach($audit->tags as $tag)
                    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                        {{ $tag }}
                    </span>
                @endforeach
            </div>
        </div>
    @endif
</div>

