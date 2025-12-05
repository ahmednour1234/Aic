<x-filament-widgets::widget>
    <x-filament::section>
        <!-- Filter Section -->
        <div class="mb-4 flex items-center gap-4">
            <div class="flex-1">
                <label for="branch-filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    {{ __('Filter by Branch') }}
                </label>
                <select 
                    id="branch-filter"
                    wire:model.live="branchFilter" 
                    class="w-full max-w-xs px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
                    <option value="">{{ __('All Branches') }}</option>
                    @foreach($this->getBranchOptions() as $branchId => $branchName)
                        <option value="{{ $branchId }}">{{ $branchName }}</option>
                    @endforeach
                </select>
            </div>
            
            <div class="flex-1">
                <label for="form-filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    {{ __('Filter by Form') }}
                </label>
                <select 
                    id="form-filter"
                    wire:model.live="formFilter" 
                    class="w-full max-w-xs px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
                    <option value="">{{ __('All Forms') }}</option>
                    @foreach($this->getFormOptions() as $formId => $formTitle)
                        <option value="{{ $formId }}">{{ $formTitle }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="space-y-4">
            @php
                $paginationData = $this->getPendingComments();
                $isRtl = app()->getLocale() === 'ar';
                $textAlignClass = $isRtl ? 'text-right' : 'text-left';
            @endphp
            @if(count($paginationData['data']) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Branch') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Form') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Visit Date') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Section') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Subsection') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Field') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Option') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Admin Comment') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Comment Date') }}
                                </th>
                                <th class="px-6 py-3 {{ $textAlignClass }} text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('Actions') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($paginationData['data'] as $comment)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <td class="px-6 py-4 {{ $textAlignClass }} text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        {{ $comment['branch_name'] ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        {{ $comment['form_name'] ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $comment['visit_date'] ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        <span class="font-medium">{{ $comment['section_name'] ?? 'N/A' }}</span>
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        @if($comment['subsection_name'] ?? false)
                                            <span class="text-gray-600 dark:text-gray-400">{{ $comment['subsection_name'] }}</span>
                                        @else
                                            <span class="text-gray-400 dark:text-gray-500 italic">{{ __('Section-level field') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        <span class="font-medium">{{ $comment['field_name'] ?? 'N/A' }}</span>
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        @if($comment['option_name'] ?? false)
                                            <span class="inline-flex items-center px-2 py-1 text-xs bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                                {{ $comment['option_name'] }}
                                            </span>
                                        @else
                                            <span class="text-gray-400 dark:text-gray-500">-</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} text-sm text-gray-900 dark:text-gray-100 max-w-xs truncate">
                                        {!! $comment['admin_comment'] ?? 'N/A' !!}
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $comment['comment_date'] ?? 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 {{ $textAlignClass }} whitespace-nowrap text-sm font-medium">
                                        <a href="{{ $comment['reply_url'] ?? '#' }}" 
                                           class="inline-flex items-center px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 transition-colors">
                                            {{ __('Reply') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                {{-- Pagination Controls --}}
                @if($paginationData['last_page'] > 1)
                    <div class="mt-4 flex items-center justify-between">
                        <div class="text-sm text-gray-700 dark:text-gray-300">
                            {{ __('Showing') }} {{ ($paginationData['current_page'] - 1) * $perPage + 1 }} - {{ min($paginationData['current_page'] * $perPage, $paginationData['total']) }} {{ __('of') }} {{ $paginationData['total'] }}
                        </div>
                        <div class="flex gap-2">
                            <button 
                                wire:click="previousPage" 
                                @if($paginationData['current_page'] <= 1) disabled @endif
                                class="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                {{ __('Previous') }}
                            </button>
                            <span class="px-3 py-1 text-sm text-gray-700 dark:text-gray-300">
                                {{ __('Page') }} {{ $paginationData['current_page'] }} {{ __('of') }} {{ $paginationData['last_page'] }}
                            </span>
                            <button 
                                wire:click="nextPage" 
                                @if($paginationData['current_page'] >= $paginationData['last_page']) disabled @endif
                                class="px-3 py-1 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                {{ __('Next') }}
                            </button>
                        </div>
                    </div>
                @endif
            @else
                <div class="text-center py-8">
                    <div class="text-gray-500 dark:text-gray-400">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('No Pending Comments') }}</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            @if($this->branchFilter || $this->formFilter)
                                {{ __('No pending admin comments found for the selected filters.') }}
                            @else
                                {{ __('All admin comments have been replied to.') }}
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
