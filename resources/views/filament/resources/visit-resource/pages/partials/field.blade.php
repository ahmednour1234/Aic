@php use Carbon\Carbon; @endphp

@if($field->type === 'title')
    {{-- Title Field - Section Divider --}}
    <div class="py-3 mb-2">
        <h4 class="text-base font-bold text-gray-900 dark:text-white border-b-2 border-gray-900 dark:border-white pb-2">
            {{ is_array($field->label) ? ($field->label[$selectedLanguage] ?? $field->label['en'] ?? '') : $field->label }}
        </h4>
        @if(!empty($field->helper_text))
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                {{ is_array($field->helper_text) ? ($field->helper_text[$selectedLanguage] ?? $field->helper_text['en'] ?? '') : $field->helper_text }}
            </p>
        @endif
    </div>

@elseif($field->type === 'subtitle')
    {{-- Subtitle Field - Sub Divider --}}
    <div class="py-2 mb-2">
        <h5 class="text-sm font-semibold text-gray-700 dark:text-gray-300 border-b border-gray-400 dark:border-gray-600 pb-1">
            {{ is_array($field->label) ? ($field->label[$selectedLanguage] ?? $field->label['en'] ?? '') : $field->label }}
        </h5>
    </div>

@elseif($field->type === 'checklist')
    {{-- Checklist: Special layout with per-option comments --}}
    <!-- Field Label (Full width) -->
    <div class="mb-2 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
        <div class="flex items-center gap-2 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
            <!-- Fieldset 1: N/A checkbox -->
            @php
                $shouldDisable = method_exists($this, 'shouldDisableFields') ? $this->shouldDisableFields() : true;
            @endphp
            <fieldset {{ $shouldDisable ? 'disabled' : '' }} class="contents">
                <label class="flex items-center">
                    <input type="checkbox"
                           wire:model.defer="naFields.{{ $field->id }}"
                           class="mr-1 h-3 w-3 rounded border-gray-300 text-blue-600 focus:ring-blue-500 "
                    />
                </label>
            </fieldset>
            <label class="text-xs font-semibold text-gray-900 dark:text-white">
                {{ is_array($field->label) ? ($field->label[$selectedLanguage] ?? $field->label['en'] ?? '') : $field->label }}
                @if($field->is_required ?? false)
                    <span class="text-red-600">*</span>
                @endif
            </label>
            @php
                $isClientView = !method_exists($this, 'shouldDisableFields');
                $showScoresInClient = $this->record->form->show_section_field_scores_in_client_view ?? false;
                $shouldShowDeduction = !$isClientView || $showScoresInClient;
            @endphp
            @if($shouldShowDeduction && ($field->deduction ?? 0) > 0)
                <span class="px-1.5 py-0.5 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                D: {{ round($field->deduction ?? 0) }}%
            </span>
            @endif
        </div>
    </div>

    <!-- Checkboxes with individual comments (px-4 padding) -->
    <div class="px-4 space-y-3">
        @foreach($field->options ?? [] as $optionIndex => $option)
            @php
                $isChecked = $answers[$field->id][$optionIndex] ?? false;
                $hasComments = $this->hasOptionComments($field->id, $optionIndex);
            @endphp
            @php
                // Determine if we should filter options
                $isClientView = !method_exists($this, 'shouldDisableFields');
                $shouldFilter = $isClientView || (method_exists($this, 'shouldFilterFields') && $this->shouldFilterFields());
                $shouldShowOption = $shouldFilter ? (!$isChecked || $hasComments) : true;
            @endphp
            @if($shouldShowOption)
                <div class="border rounded p-3 bg-white dark:bg-gray-700">
                    <!-- Fieldset 1: N/A Toggle + Checkbox -->
                    @php
                        $shouldDisableCheckbox = method_exists($this, 'shouldDisableFields') ? $this->shouldDisableFields() : true;
                        $isOptionNA = $naChecklistOptions[$field->id][$optionIndex] ?? false;
                        $isClientView = !method_exists($this, 'shouldDisableFields');
                    @endphp
                    <div class="flex items-center gap-2">
                        <!-- N/A Toggle Button (Admin Only) -->
                        @if(!$isClientView)
                            <button 
                                type="button"
                                wire:click="toggleChecklistOptionNA({{ $field->id }}, {{ $optionIndex }})"
                                @if($shouldDisableCheckbox) disabled @endif
                                class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors flex-shrink-0 {{ $isOptionNA ? 'text-red-500' : 'text-gray-400' }}"
                                title="{{ $isOptionNA ? __('Remove N/A') : __('Mark as N/A') }}"
                            >
                                <x-heroicon-o-x-mark class="w-5 h-5" />
                            </button>
                        @endif
                        
                        <!-- Checkbox with label -->
                        <fieldset {{ $shouldDisableCheckbox ? 'disabled' : '' }} class="flex-1">
                            <label class="flex items-center gap-2 {{ !($naFields[$field->id] ?? true) || $isOptionNA ? 'opacity-50' : '' }} {{ $isOptionNA ? 'line-through' : '' }}">
                                <input type="checkbox"
                                       wire:model.defer="answers.{{ $field->id }}.{{ $optionIndex }}"
                                       value="1"
                                       class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 flex-shrink-0"
                                        {{ ($answers[$field->id][$optionIndex] ?? 1) ? 'checked' : '' }}
                                        {{ !($naFields[$field->id] ?? true) || $isOptionNA ? 'disabled' : '' }} />
                                <span class="text-xs text-gray-900 dark:text-white">
                                    {{ is_array($option['label']) ? ($option['label'][$selectedLanguage] ?? $option['label']['en'] ?? '') : ($option['label'] ?? '') }}
                                </span>
                            </label>
                        </fieldset>
                    </div>

                    <fieldset>
                        <!-- Comment Toggle Button (Admin Only) -->
                        <div x-data="{ show: {{ ($isClientView || ($showComments[$field->id][$optionIndex] ?? false)) ? 'true' : 'false' }} }">
                            @if(!$isClientView)
                                <button type="button"
                                        x-on:click="show = !show"
                                        class="flex items-center gap-2 text-sm text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 mt-2">
                                    <x-heroicon-o-chat-bubble-left-right class="h-4 w-4"/>
                                    {{ __('Comments') }} ({{ $this->getCommentCount($field->id, $optionIndex) }})
                                </button>
                            @endif
                            <div x-show="show"
                                 x-cloak
                                 class="mt-3 p-3 bg-gray-50 dark:bg-gray-600 rounded-lg comment-section"
                                 data-field-id="{{ $field->id }}" data-option-key="option_{{ $optionIndex }}">
                                <!-- Existing comments for this option -->
                                <div class="space-y-3 mb-4">
                                    @foreach($this->getFieldComments($field->id, $optionIndex) as $commentIndex => $comment)
                                        @php
                                            $isAdminComment = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\Models\Admin';
                                            $isClientComment = !$isAdminComment;
                                            $textAlign = $isAdminComment ? 'text-right' : 'text-left';
                                            $direction = $isAdminComment ? 'rtl' : 'ltr';
                                            $commentStatus = $comment['status'] ?? null;
                                            $isAdminView = method_exists($this, 'shouldDisableFields');
                                        @endphp
                                        <div class="bg-white dark:bg-gray-700 p-3 rounded-lg border-2 {{ $commentStatus === 'accepted' ? 'border-green-500' : ($commentStatus === 'rejected' ? 'border-red-500' : 'border-gray-200 dark:border-gray-600') }}"
                                             style="direction: {{ $direction }};">
                                            <div class="flex justify-between items-start gap-2">
                                                <div class="flex-1">
                                                    <p class="text-sm text-gray-700 dark:text-gray-300 {{ $textAlign }}">{{ $comment['text'] ?? '' }}</p>

                                                    <!-- Attachments -->
                                                    @if(!empty($comment['attachments']) && count($comment['attachments']) > 0)
                                                        <div class="mt-2 space-y-2">
                                                            @foreach($comment['attachments'] as $attachmentIndex => $attachment)
                                                                @php
                                                                    $isImage = str_starts_with($attachment['mime_type'] ?? '', 'image/');
                                                                @endphp
                                                                @if($isImage)
                                                                    <div class="space-y-1">
                                                                        <img src="{{ Storage::url($attachment['file_path']) }}"
                                                                             alt="{{ $attachment['file_name'] ?? 'Image' }}"
                                                                             class="max-w-xs max-h-32 rounded border border-gray-300 dark:border-gray-600"
                                                                             style="object-fit: cover;">
                                                                        <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                                                                            {{ Carbon::parse($comment['timestamp'] ?? now())->format('Y-m-d H:i:s') }}
                                                                        </div>
                                                                        <div class="flex items-center gap-2 text-xs">
                                                                            <x-heroicon-o-photo
                                                                                    class="h-3 w-3"/>
                                                                            <span class="text-blue-600 dark:text-blue-400">
                                                                                {{ $attachment['file_name'] ?? 'Unknown file' }}
                                                                            </span>
                                                                            <span class="text-gray-500 dark:text-gray-400">
                                                                                ({{ number_format(($attachment['file_size'] ?? 0) / 1024, 1) }} KB)
                                                                            </span>
                                                                            @if($isAdminComment && $isAdminView && !$this->isLocked && $this->record->status !== 'completed')
                                                                                <button type="button"
                                                                                        wire:click="deleteAttachment({{ $field->id }}, {{ $commentIndex }}, {{ $attachmentIndex }}, {{ $optionIndex }})"
                                                                                        class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                                                        onclick="return confirm('{{ __('Are you sure you want to delete this attachment?') }}')">
                                                                                    <x-heroicon-o-trash
                                                                                            class="h-3 w-3"/>
                                                                                </button>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                @else
                                                                    <div class="flex items-center gap-2 text-xs">
                                                                        <x-heroicon-o-paper-clip
                                                                                class="h-3 w-3"/>
                                                                        <a href="{{ Storage::url($attachment['file_path']) }}"
                                                                           target="_blank"
                                                                           class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300">
                                                                            {{ $attachment['file_name'] ?? 'Unknown file' }}
                                                                        </a>
                                                                        <span class="text-gray-500 dark:text-gray-400">
                                                                            ({{ number_format(($attachment['file_size'] ?? 0) / 1024, 1) }} KB)
                                                                        </span>
                                                                        @if($isAdminComment && $isAdminView && !$this->isLocked && $this->record->status !== 'completed')
                                                                            <button type="button"
                                                                                    wire:click="deleteAttachment({{ $field->id }}, {{ $commentIndex }}, {{ $attachmentIndex }}, {{ $optionIndex }})"
                                                                                    class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                                                    onclick="return confirm('{{ __('Are you sure you want to delete this attachment?') }}')">
                                                                                <x-heroicon-o-trash class="h-3 w-3"/>
                                                                            </button>
                                                                        @endif
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                                        {{ $this->getCommenterName($comment) }}
                                                        -
                                                        {{ Carbon::parse($comment['created_at'] ?? $comment['timestamp'] ?? now())->format('Y-m-d H:i:s') }}

                                                        @if($isAdminComment && $isAdminView && !$this->isLocked && $this->record->status !== 'completed')
                                                            <div class="flex items-center gap-1 mt-2">
                                                                <button type="button"
                                                                        wire:click="editComment({{ $field->id }}, {{ $commentIndex }}, {{ $optionIndex }})"
                                                                        class="px-2 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700 transition-colors whitespace-nowrap">
                                                                    <x-heroicon-o-pencil
                                                                            class="h-3 w-3 inline"/> {{ __('Edit') }}
                                                                </button>
                                                                <button type="button"
                                                                        wire:click="removeComment({{ $field->id }}, {{ $commentIndex }}, {{ $optionIndex }})"
                                                                        onclick="return confirm('{{ __('Are you sure you want to delete this comment?') }}')"
                                                                        class="px-2 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700 transition-colors whitespace-nowrap">
                                                                    <x-heroicon-o-trash
                                                                            class="h-3 w-3 inline"/> {{ __('Delete') }}
                                                                </button>
                                                            </div>
                                                        @endif

                                                        @if($isClientComment)
                                                            <div class="flex items-center gap-2 mb-2 mt-3">
                                                                @if($commentStatus === 'accepted')
                                                                    <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 rounded text-xs font-semibold text-green-700 dark:text-green-400">
                                                                        ✓ {{ __('Accepted') }}
                                                                    </span>
                                                                @elseif($commentStatus === 'rejected')
                                                                    <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                                                                        ✗ {{ __('Rejected') }}
                                                                    </span>
                                                                @else
                                                                    <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 rounded text-xs font-semibold text-yellow-700 dark:text-yellow-400">
                                                                        ⏳ {{ __('Pending') }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        @endif

                                                        @if($isAdminView && $isClientComment && !$commentStatus)
                                                            <div class="flex items-center gap-1 flex-shrink-0 ml-2 mt-2 justify-end">
                                                                <button type="button"
                                                                        wire:click="acceptComment({{ $field->id }}, {{ $commentIndex }}, {{ $optionIndex }})"
                                                                        class="px-2 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700 transition-colors whitespace-nowrap">
                                                                    ✓ {{ __('Accept') }}
                                                                </button>
                                                                <button type="button"
                                                                        wire:click="rejectComment({{ $field->id }}, {{ $commentIndex }}, {{ $optionIndex }})"
                                                                        class="px-2 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700 transition-colors whitespace-nowrap">
                                                                    ✗ {{ __('Reject') }}
                                                                </button>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Edit Comment Form --}}
                                @if($this->editingCommentField === $field->id && $this->editingCommentOption === $optionIndex)
                                    <div class="border-t border-blue-200 dark:border-blue-500 pt-3 mt-3 bg-blue-50 dark:bg-blue-900/20 p-3 rounded">
                                        <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-2">{{ __('Edit Comment') }}</p>
                                        <div class="space-y-3">
                                            <textarea
                                                    wire:model="editingCommentText"
                                                    placeholder="{{ __('Edit comment...') }}"
                                                    class="w-full px-3 py-2 border border-blue-300 dark:border-blue-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                    rows="3"></textarea>

                                            <div class="flex items-center justify-between gap-2">
                                                <div>
                                                    <input type="file"
                                                           wire:model="editingCommentFiles"
                                                           multiple
                                                           class="text-sm text-gray-600 dark:text-gray-400"
                                                           wire:loading.remove
                                                           wire:target="editingCommentFiles"/>
                                                    <div wire:loading wire:target="editingCommentFiles" class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                                        <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        <span class="text-sm">{{ __('Uploading files...') }}</span>
                                                    </div>
                                                </div>
                                                <div class="flex gap-2">
                                                    <button wire:click="cancelEditComment"
                                                            class="px-3 py-1 bg-gray-500 text-white text-sm rounded hover:bg-gray-600">
                                                        {{ __('Cancel') }}
                                                    </button>
                                                    <button wire:click="updateComment"
                                                            wire:loading.attr="disabled"
                                                            wire:target="editingCommentFiles"
                                                            class="px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                                        {{ __('Update Comment') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @php
                                    $isClientView = !method_exists($this, 'shouldDisableFields');
                                    $hasClientComment = false;
                                    if ($isClientView) {
                                        foreach ($this->getFieldComments($field->id, $optionIndex) as $comment) {
                                            if (!isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\Models\Admin') {
                                                $hasClientComment = true;
                                                break;
                                            }
                                        }
                                    }
                                @endphp
                                @if($this->canComment() && (!$isClientView ? !count($this->getFieldComments($field->id, $optionIndex)) : !$hasClientComment))
                                    <div class="border-t border-gray-200 dark:border-gray-500 pt-3">
                                        <div class="space-y-3">
                                            <textarea
                                                    wire:model="newComment.{{ $field->id }}.{{ $optionIndex }}"
                                                    placeholder="{{ __('Add a comment...') }}"
                                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 "
                                                    rows="3"></textarea>

                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <input type="file"
                                                           wire:model="uploadedFiles.{{ $field->id }}.{{ $optionIndex }}"
                                                           multiple
                                                           class="text-sm text-gray-600 dark:text-gray-400"
                                                           wire:loading.remove
                                                           wire:target="uploadedFiles.{{ $field->id }}.{{ $optionIndex }}"/>
                                                    <div wire:loading wire:target="uploadedFiles.{{ $field->id }}.{{ $optionIndex }}" class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                                        <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        <span class="text-sm">{{ __('Uploading files...') }}</span>
                                                    </div>
                                                </div>
                                                <button wire:click="addComment({{ $field->id }}, {{ $optionIndex }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="uploadedFiles.{{ $field->id }}.{{ $optionIndex }}"
                                                        class="px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                                    {{ __('Add Comment') }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <!-- Admin Rejection Reason Form -->
                                @php
                                    $isAdminView = method_exists($this, 'shouldDisableFields');
                                    $showRejectionForm = false;
                                    if ($isAdminView) {
                                        foreach ($this->getFieldComments($field->id, $optionIndex) as $c) {
                                            if (($c['status'] ?? null) === 'rejected' && ($c['commenter_type'] ?? null) !== 'App\Models\Admin') {
                                                $showRejectionForm = true;
                                                break;
                                            }
                                        }
                                    }
                                @endphp
                                @if($showRejectionForm)
                                    @php
                                        // Check if there's already an admin comment after the rejected client comment
                                        $hasAdminRejectionReason = false;
                                        $rejectedCommentIndex = null;
                                        foreach ($this->getFieldComments($field->id, $optionIndex) as $idx => $c) {
                                            if (($c['status'] ?? null) === 'rejected' && ($c['commenter_type'] ?? null) !== 'App\Models\Admin') {
                                                $rejectedCommentIndex = $idx;
                                                // Check if there's an admin comment after this rejected comment
                                                $remainingComments = array_slice($this->getFieldComments($field->id, $optionIndex), $idx + 1);
                                                if (!empty($remainingComments)) {
                                                    foreach ($remainingComments as $adminComment) {
                                                        if (($adminComment['commenter_type'] ?? null) === 'App\Models\Admin') {
                                                            $hasAdminRejectionReason = true;
                                                            break;
                                                        }
                                                    }
                                                }
                                                break;
                                            }
                                        }
                                    @endphp
                                    @if(!$hasAdminRejectionReason)
                                        <div class="border-t border-red-200 dark:border-red-500 pt-3 mt-3">
                                            <p class="text-xs font-semibold text-red-700 dark:text-red-400 mb-2">{{ __('Add Rejection Reason') }}</p>
                                            <div class="space-y-3">
                                                <textarea
                                                        wire:model="newComment.{{ $field->id }}.{{ $optionIndex }}"
                                                        placeholder="{{ __('Explain why this comment was rejected...') }}"
                                                        class="w-full px-3 py-2 border border-red-300 dark:border-red-600 rounded-md bg-red-50 dark:bg-red-900/20 text-gray-900 dark:text-white focus:ring-2 focus:ring-red-500 focus:border-red-500"
                                                        rows="2"></textarea>

                                                <div class="flex items-center justify-end">
                                                    <button wire:click="addComment({{ $field->id }}, {{ $optionIndex }})"
                                                            class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700">
                                                        {{ __('Add Rejection Reason') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endif

                            </div>
                        </div>
                    </fieldset>
                </div>
            @endif
        @endforeach
    </div>

    @if(!empty($field->helper_text))
        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
            {{ is_array($field->helper_text) ? ($field->helper_text[$selectedLanguage] ?? $field->helper_text['en'] ?? '') : $field->helper_text }}
        </p>
    @endif

@else
    @php
        $shouldDisable = method_exists($this, 'shouldDisableFields') ? $this->shouldDisableFields() : true;
    @endphp
    <fieldset {{ $shouldDisable ? 'disabled' : '' }} class="contents">
        <div class="flex items-start gap-3 mb-2 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
            <!-- Label section - 75% width -->
            <div class="flex-1 {{ $this->isRTL() ? 'rtl' : 'ltr' }}"
                 style="width: 75%; {{ $this->isRTL() ? 'text-align: right;' : 'text-align: left;' }}">
                <div class="flex items-center gap-2 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                    <label class="flex items-center">
                        <input type="checkbox"
                               wire:model.defer="naFields.{{ $field->id }}"
                               class="mr-1 h-3 w-3 rounded border-gray-300 text-blue-600 focus:ring-blue-500 "
                        />
                    </label>
                    <label class="text-xs font-semibold text-gray-900 dark:text-white">
                        {{ is_array($field->label) ? ($field->label[$selectedLanguage] ?? $field->label['en'] ?? '') : $field->label }}
                        @if($field->is_required ?? false)
                            <span class="text-red-600">*</span>
                        @endif
                    </label>
                </div>
            </div>

            <!-- Controls section - 25% width, always justified to end -->
            <div class="flex-shrink-0 {{ $this->isRTL() ? 'rtl' : 'ltr' }}"
                 style="width: 25%; display: flex; flex-direction: column; align-items: {{ $this->isRTL() ? 'flex-start' : 'flex-end' }};">
                <!-- Deduction only (FW hidden) -->
                @php
                    $isClientView = !method_exists($this, 'shouldDisableFields');
                    $showScoresInClient = $this->record->form->show_section_field_scores_in_client_view ?? false;
                    $shouldShowDeduction = !$isClientView || $showScoresInClient;
                @endphp
                @if($shouldShowDeduction && ($field->deduction ?? 0) > 0)
                    <div class="flex items-center gap-1.5 mb-2 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                        <span class="px-1.5 py-0.5 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                            D: {{ round($field->deduction ?? 0) }}%
                        </span>
                    </div>
                @endif
                <!-- Input field below FW indicators -->
                @if($field->type === 'boolean')
                    {{-- Boolean Toggle - Store in Alpine.js only, no Livewire update until Calculate/Save --}}
                    <div class="grid grid-cols-2 gap-1 alpine-answer-field"
                         x-data="{ selected: '{{ ($answers[$field->id] ?? 1) == 1 ? 'yes' : 'no' }}' }"
                         data-field-id="{{ $field->id }}"
                         data-field-type="boolean">
                        <button type="button"
                                @click="selected = 'yes'"
                                :class="selected === 'yes' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300'"
                                class="px-3 py-1 rounded text-xs font-medium transition-colors"
                                {{ !($naFields[$field->id] ?? true) ? 'disabled' : '' }}>
                            {{ __('Yes') }}
                        </button>
                        <button type="button"
                                @click="selected = 'no'"
                                :class="selected === 'no' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 dark:text-gray-300'"
                                class="px-3 py-1 rounded text-xs font-medium transition-colors"
                                {{ !($naFields[$field->id] ?? true) ? 'disabled' : '' }}>
                            {{ __('No') }}
                        </button>
                    </div>
                @elseif($field->type === 'number-range')
                    {{-- Number Range Dropdown --}}
                    @php
                        $fieldMin = isset($field->min) && $field->min !== '' ? $field->min : 0;
                        $fieldMax = isset($field->max) && $field->max !== '' ? $field->max : 100;
                        $fieldStep = isset($field->step) && $field->step !== '' ? $field->step : 1;
                        $fieldValue = $answers[$field->id] ?? $fieldMax;
                        $isClientView = !method_exists($this, 'shouldDisableFields');
                        $showScoreInClientView = false;
                        if (isset($this->record->form) && is_object($this->record->form)) {
                            $showScoreInClientView = $this->record->form->show_scores_in_client_view ?? false;
                        }
                        $shouldShowScore = !$isClientView || $showScoreInClientView;
                        
                        // Generate dropdown options from max to min with step increment (descending order)
                        $options = [];
                        for ($i = $fieldMax; $i >= $fieldMin; $i -= $fieldStep) {
                            $options[] = (int)$i; // Cast to int for display
                        }
                    @endphp
                    @if($shouldShowScore)
                        <div class="w-24">
                            <select wire:model.defer="answers.{{ $field->id }}"
                                    class="w-full px-2 py-1 text-center text-sm font-bold border border-gray-300 dark:border-gray-600 rounded focus:ring-1 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    {{ !($naFields[$field->id] ?? true) ? 'disabled' : '' }}>
                                @foreach($options as $option)
                                    <option value="{{ $option }}" {{ $fieldValue == $option ? 'selected' : '' }}>
                                        {{ (int)$option }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="w-24 text-center text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Hidden') }}
                        </div>
                    @endif
                @else
                    {{-- Default input --}}
                    <input type="text"
                           wire:model.defer="answers.{{ $field->id }}"
                           class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:focus:ring-blue-400 dark:focus:border-blue-400 "
                            {{ !($naFields[$field->id] ?? true) ? 'disabled' : '' }} />
                @endif
            </div>
        </div>
        @if(!empty($field->helper_text))
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                {{ is_array($field->helper_text) ? ($field->helper_text[$selectedLanguage] ?? $field->helper_text['en'] ?? '') : $field->helper_text }}
            </p>
        @endif
    </fieldset>
    <!-- Fieldset 2: Comments (never disabled) -->
    <div class="contents">
        {{-- Comments Section - Inside the field box --}}
        <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-600">
            @php
                $isClientView = !method_exists($this, 'shouldDisableFields');
            @endphp

                    <!-- Comment Toggle Button (Admin Only) -->
            <div x-data="{ show: {{ ($isClientView || ($showComments[$field->id] ?? false)) ? 'true' : 'false' }} }">
                @if(!$isClientView)
                    <button type="button"
                            x-on:click="show = !show"
                            class="flex items-center gap-2 text-sm text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300">
                        <x-heroicon-o-chat-bubble-left-right class="h-4 w-4"/>
                        {{ __('Comments') }} ({{ $this->getCommentCount($field->id) }})
                    </button>
                @endif

                <div x-show="show"
                     x-cloak
                     class="mt-3 p-3 bg-gray-50 dark:bg-gray-600 rounded-lg comment-section"
                     data-field-id="{{ $field->id }}">
                    <!-- Existing Comments -->
                    <div class="space-y-3 mb-4">
                        @foreach($this->getFieldComments($field->id) as $commentIndex => $comment)
                            @php
                                $isAdminComment = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
                                $isClientComment = !$isAdminComment;
                                $textAlign = $isAdminComment ? 'text-right' : 'text-left';
                                $direction = $isAdminComment ? 'rtl' : 'ltr';
                                $commentStatus = $comment['status'] ?? null;
                                $isAdminView = method_exists($this, 'shouldDisableFields');
                            @endphp
                            <div class="bg-white dark:bg-gray-700 p-3 rounded-lg border-2 {{ $commentStatus === 'accepted' ? 'border-green-500' : ($commentStatus === 'rejected' ? 'border-red-500' : 'border-gray-200 dark:border-gray-600') }}"
                                 style="direction: {{ $direction }};">
                                <div class="flex justify-between items-start gap-2">
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-700 dark:text-gray-300 {{ $textAlign }}">{{ $comment['text'] ?? '' }}</p>

                                        <!-- Attachments -->
                                        @if(!empty($comment['attachments']) && count($comment['attachments']) > 0)
                                            <div class="mt-2 space-y-2">
                                                @foreach($comment['attachments'] as $attachmentIndex => $attachment)
                                                    @php
                                                        $isImage = str_starts_with($attachment['mime_type'] ?? '', 'image/');
                                                    @endphp
                                                    @if($isImage)
                                                        <div class="space-y-1">
                                                            <img src="{{ Storage::url($attachment['file_path']) }}"
                                                                 alt="{{ $attachment['file_name'] ?? 'Image' }}"
                                                                 class="max-w-xs max-h-32 rounded border border-gray-300 dark:border-gray-600"
                                                                 style="object-fit: cover;">
                                                            <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                                                                {{ Carbon::parse($comment['timestamp'] ?? now())->format('Y-m-d H:i:s') }}
                                                            </div>
                                                            <div class="flex items-center gap-2 text-xs">
                                                                <x-heroicon-o-photo
                                                                        class="h-3 w-3"/>
                                                                <span class="text-blue-600 dark:text-blue-400">
                                                                    {{ $attachment['file_name'] ?? 'Unknown file' }}
                                                                </span>
                                                                <span class="text-gray-500 dark:text-gray-400">
                                                                    ({{ number_format(($attachment['file_size'] ?? 0) / 1024, 1) }} KB)
                                                                </span>
                                                                @if($isAdminComment && $isAdminView && !$this->isLocked && $this->record->status !== 'completed')
                                                                    <button type="button"
                                                                            wire:click="deleteAttachment({{ $field->id }}, {{ $commentIndex }}, {{ $attachmentIndex }}, null)"
                                                                            class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                                            onclick="return confirm('{{ __('Are you sure you want to delete this attachment?') }}')">
                                                                        <x-heroicon-o-trash class="h-3 w-3"/>
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="flex items-center gap-2 text-xs">
                                                            <x-heroicon-o-paper-clip
                                                                    class="h-3 w-3"/>
                                                            <a href="{{ Storage::url($attachment['file_path']) }}"
                                                               target="_blank"
                                                               class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300">
                                                                {{ $attachment['file_name'] ?? 'Unknown file' }}
                                                            </a>
                                                            <span class="text-gray-500 dark:text-gray-400">
                                                                ({{ number_format(($attachment['file_size'] ?? 0) / 1024, 1) }} KB)
                                                            </span>
                                                            @if($isAdminComment && $isAdminView && !$this->isLocked && $this->record->status !== 'completed')
                                                                <button type="button"
                                                                        wire:click="deleteAttachment({{ $field->id }}, {{ $commentIndex }}, {{ $attachmentIndex }}, null)"
                                                                        class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                                        onclick="return confirm('{{ __('Are you sure you want to delete this attachment?') }}')">
                                                                    <x-heroicon-o-trash class="h-3 w-3"/>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif

                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                            {{ $this->getCommenterName($comment) }}
                                            - {{ Carbon::parse($comment['created_at'] ?? $comment['timestamp'] ?? now())->format('Y-m-d H:i:s') }}
                                        </p>

                                        @if($isAdminComment && $isAdminView && !$this->isLocked && $this->record->status !== 'completed')
                                            <div class="flex items-center gap-1 mt-2">
                                                <button type="button"
                                                        wire:click="editComment({{ $field->id }}, {{ $commentIndex }}, null)"
                                                        class="px-2 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700 transition-colors whitespace-nowrap">
                                                    <x-heroicon-o-pencil class="h-3 w-3 inline"/> {{ __('Edit') }}
                                                </button>
                                                <button type="button"
                                                        wire:click="removeComment({{ $field->id }}, {{ $commentIndex }}, null)"
                                                        onclick="return confirm('{{ __('Are you sure you want to delete this comment?') }}')"
                                                        class="px-2 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700 transition-colors whitespace-nowrap">
                                                    <x-heroicon-o-trash class="h-3 w-3 inline"/> {{ __('Delete') }}
                                                </button>
                                            </div>
                                        @endif

                                        @if($isClientComment)
                                            <div class="flex items-center gap-2 mb-2 mt-3">
                                                @if($commentStatus === 'accepted')
                                                    <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 rounded text-xs font-semibold text-green-700 dark:text-green-400">
                                                            ✓ {{ __('Accepted') }}
                                                        </span>
                                                @elseif($commentStatus === 'rejected')
                                                    <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                                                            ✗ {{ __('Rejected') }}
                                                        </span>
                                                @else
                                                    <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 rounded text-xs font-semibold text-yellow-700 dark:text-yellow-400">
                                                            ⏳ {{ __('Pending') }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Accept/Reject Buttons (Admin Only, Pending Only) -->
                                    @if($isAdminView && $isClientComment && !$commentStatus)
                                        <div class="flex items-center gap-1 flex-shrink-0 ml-2 mt-2 justify-end">
                                            <button type="button"
                                                    wire:click="acceptComment({{ $field->id }}, {{ $commentIndex }}, null)"
                                                    class="px-2 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700 transition-colors whitespace-nowrap">
                                                ✓ {{ __('Accept') }}
                                            </button>
                                            <button type="button"
                                                    wire:click="rejectComment({{ $field->id }}, {{ $commentIndex }}, null)"
                                                    class="px-2 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700 transition-colors whitespace-nowrap">
                                                ✗ {{ __('Reject') }}
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Edit Comment Form for Regular Fields --}}
                    @if($this->editingCommentField === $field->id && $this->editingCommentOption === null)
                        <div class="border-t border-blue-200 dark:border-blue-500 pt-3 mt-3 bg-blue-50 dark:bg-blue-900/20 p-3 rounded">
                            <p class="text-xs font-semibold text-blue-700 dark:text-blue-400 mb-2">{{ __('Edit Comment') }}</p>
                            <div class="space-y-3">
                                <textarea
                                        wire:model="editingCommentText"
                                        placeholder="{{ __('Edit comment...') }}"
                                        class="w-full px-3 py-2 border border-blue-300 dark:border-blue-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                        rows="3"></textarea>

                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <input type="file"
                                               wire:model="editingCommentFiles"
                                               multiple
                                               class="text-sm text-gray-600 dark:text-gray-400"
                                               wire:loading.remove
                                               wire:target="editingCommentFiles"/>
                                        <div wire:loading wire:target="editingCommentFiles" class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                            <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            <span class="text-sm">{{ __('Uploading files...') }}</span>
                                        </div>
                                    </div>
                                    <div class="flex gap-2">
                                        <button wire:click="cancelEditComment"
                                                class="px-3 py-1 bg-gray-500 text-white text-sm rounded hover:bg-gray-600">
                                            {{ __('Cancel') }}
                                        </button>
                                        <button wire:click="updateComment"
                                                wire:loading.attr="disabled"
                                                wire:target="editingCommentFiles"
                                                class="px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                            {{ __('Update Comment') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @php
                        $isClientView = !method_exists($this, 'shouldDisableFields');
                        $hasClientComment = false;
                        if ($isClientView) {
                            foreach ($this->getFieldComments($field->id) as $comment) {
                                if (!isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\Models\Admin') {
                                    $hasClientComment = true;
                                    break;
                                }
                            }
                        }
                    @endphp
                    @if($this->canComment() && (!$isClientView ? !count($this->getFieldComments($field->id)) : !$hasClientComment))
                        <div class="border-t border-gray-200 dark:border-gray-500 pt-3">
                            <div class="space-y-3">
                                <textarea
                                        wire:model="newComment.{{ $field->id }}"
                                        placeholder="{{ __('Add a comment...') }}"
                                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 "
                                        rows="3"></textarea>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <input type="file"
                                               wire:model="uploadedFiles.{{ $field->id }}"
                                               multiple
                                               class="text-sm text-gray-600 dark:text-gray-400"
                                               wire:loading.remove
                                               wire:target="uploadedFiles.{{ $field->id }}"/>
                                        <div wire:loading wire:target="uploadedFiles.{{ $field->id }}" class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                                            <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            <span class="text-sm">{{ __('Uploading files...') }}</span>
                                        </div>
                                    </div>
                                    <button wire:click="addComment({{ $field->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="uploadedFiles.{{ $field->id }}"
                                            class="px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                        {{ __('Add Comment') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                    <!-- Admin Rejection Reason Form -->
                    @php
                        $isAdminView = method_exists($this, 'shouldDisableFields');
                        $showRejectionForm = false;
                        if ($isAdminView) {
                            foreach ($this->getFieldComments($field->id) as $c) {
                                if (($c['status'] ?? null) === 'rejected' && ($c['commenter_type'] ?? null) !== 'App\Models\Admin') {
                                    $showRejectionForm = true;
                                    break;
                                }
                            }
                        }
                    @endphp
                    @if($showRejectionForm)
                        @php
                            // Check if there's already an admin comment after the rejected client comment
                            $hasAdminRejectionReason = false;
                            $rejectedCommentIndex = null;
                            foreach ($this->getFieldComments($field->id) as $idx => $c) {
                                if (($c['status'] ?? null) === 'rejected' && ($c['commenter_type'] ?? null) !== 'App\Models\Admin') {
                                    $rejectedCommentIndex = $idx;
                                    // Check if there's an admin comment after this rejected comment
                                    $remainingComments = array_slice($this->getFieldComments($field->id), $idx + 1);
                                    if (!empty($remainingComments)) {
                                        foreach ($remainingComments as $adminComment) {
                                            if (($adminComment['commenter_type'] ?? null) === 'App\Models\Admin') {
                                                $hasAdminRejectionReason = true;
                                                break;
                                            }
                                        }
                                    }
                                    break;
                                }
                            }
                        @endphp
                        @if(!$hasAdminRejectionReason)
                            <div class="border-t border-red-200 dark:border-red-500 pt-3 mt-3">
                                <p class="text-xs font-semibold text-red-700 dark:text-red-400 mb-2">{{ __('Add Rejection Reason') }}</p>
                                <div class="space-y-3">
                                    <textarea
                                            wire:model="newComment.{{ $field->id }}"
                                            placeholder="{{ __('Explain why this comment was rejected...') }}"
                                            class="w-full px-3 py-2 border border-red-300 dark:border-red-600 rounded-md bg-red-50 dark:bg-red-900/20 text-gray-900 dark:text-white focus:ring-2 focus:ring-red-500 focus:border-red-500"
                                            rows="2"></textarea>

                                    <div class="flex items-center justify-end">
                                        <button wire:click="addComment({{ $field->id }})"
                                                class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700">
                                            {{ __('Add Rejection Reason') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endif

                </div>
            </div>
        </div>
    </div>
@endif
