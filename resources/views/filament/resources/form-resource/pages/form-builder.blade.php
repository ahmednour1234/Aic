<x-filament-panels::page>
    <style>
        .field-label-truncate {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
    <div class="space-y-6">
        <!-- Form Header -->
        <x-filament::section>
            <x-slot name="heading">{{ __('Form Details') }}</x-slot>
            <div x-data="{ activeTab: '{{ $builderLanguage }}' }" 
                 x-init="
                    $wire.on('builder-language-changed', (event) => {
                        activeTab = event.language;
                    });
                 " 
                 class="space-y-6">
                <!-- Language Selection -->
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">{{ __('Form Languages') }}</h3>
                    <p class="text-xs text-gray-600 dark:text-gray-400 mb-4">{{ __('Select the languages this form will support') }}</p>
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        @foreach(config('translatable.locales', ['en']) as $name => $locale)
                            <label class="flex items-center space-x-2 p-2 rounded border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors">
                                <input 
                                    type="checkbox" 
                                    wire:model.live="formLanguages.{{ $locale }}"
                                    class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700"
                                />
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Pass/Fail Settings -->
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">{{ __('Form Settings') }}</h3>
                    
                    <div class="space-y-3">
                        <label class="flex items-center space-x-3 p-3 rounded border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors">
                            <input 
                                type="checkbox" 
                                wire:model.live="hasPassFail"
                                class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700"
                            />
                            <div class="flex-1">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Enable Pass/Fail Status') }}</div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ __('Allow users to mark submissions as Pass or Fail') }}</div>
                            </div>
                        </label>
                        
                        <label class="flex items-center space-x-3 p-3 rounded border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors">
                            <input 
                                type="checkbox" 
                                wire:model.live="showScoresInClientView"
                                class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700"
                            />
                            <div class="flex-1">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Show Number-Range Scores in Client View') }}</div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ __('When enabled, clients will see the scores for number-range fields') }}</div>
                            </div>
                        </label>
                        
                        <label class="flex items-center space-x-3 p-3 rounded border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors">
                            <input 
                                type="checkbox" 
                                wire:model.live="showSectionFieldScoresInClientView"
                                class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700"
                            />
                            <div class="flex-1">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Show Section & Field Deductions in Client View') }}</div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ __('When enabled, clients will see field deduction badges (D: XX%)') }}</div>
                            </div>
                        </label>
                        
                        <label class="flex items-center space-x-3 p-3 rounded border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors">
                            <input 
                                type="checkbox" 
                                wire:model.live="showAllFieldsInSubmission"
                                class="rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700"
                            />
                            <div class="flex-1">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Show All Fields in Submission') }}</div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ __('When checked, all fields will be displayed in submission views, not only fields with deductions, incomplete scores, or comments') }}</div>
                            </div>
                        </label>
                    </div>
                </div>
                <!-- Language Tabs -->
                <div class="border-b border-gray-200 dark:border-gray-700">
                    <nav class="-mb-px flex space-x-8">
                        @foreach(config('translatable.locales', ['en']) as $name => $locale)
                            @if($formLanguages[$locale] ?? false)
                                <button 
                                    @click="activeTab = '{{ $locale }}'"
                                    :class="activeTab === '{{ $locale }}' 
                                        ? 'border-primary-500 text-primary-600 dark:text-primary-400' 
                                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                                    class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200"
                                >
                                    {{ $name }}
                                </button>
                            @endif
                        @endforeach
                    </nav>
                </div>

                <!-- Tab Content -->
                @foreach(config('translatable.locales', ['en']) as $name => $locale)
                    @if($formLanguages[$locale] ?? false)
                        <div x-show="activeTab === '{{ $locale }}'" x-transition class="space-y-6">
                        <!-- Form Title -->
                        <div>
                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3 mb-3">
                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                    {{ __('Form Title') }} ({{ $name }})
                                </span>
                            </label>
                            <input 
                                type="text"
                                wire:model.live="formTitle.{{ $locale }}"
                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                placeholder="{{ __('Enter form title in') }} {{ $name }}..."
                            />
                        </div>
                        
                        <!-- Form Description -->
                        <div>
                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3 mb-3">
                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                    {{ __('Form Description') }} ({{ $name }})
                                </span>
                            </label>
                            <textarea 
                                wire:model.live="formDescription.{{ $locale }}"
                                rows="4"
                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                placeholder="{{ __('Enter form description in') }} {{ $name }}..."
                            ></textarea>
                        </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </x-filament::section>

        <!-- Main Layout: Field Types (Left) + Form Builder (Right) -->
        <div class="flex gap-6">
            <!-- Field Types Palette (Left - 1/4 width) -->
            <div class="w-1/4 flex-shrink-0">
                <div class="sticky" style="top: 4.5rem;">
                    <x-filament::section>
                        <x-slot name="heading">{{ __('Field Types') }}</x-slot>
                        <div class="space-y-3 max-h-[calc(100vh-180px)] overflow-y-auto">
                        @foreach($this->getFieldTypes() as $type => $fieldData)
                            <div 
                                class="p-3 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 cursor-grab active:cursor-grabbing transition-colors"
                                draggable="true" 
                                data-field-type="{{ $type }}"
                                ondragstart="event.dataTransfer.setData('fieldType', '{{ $type }}'); event.dataTransfer.setData('dragSource', 'fieldType')"
                            >
                                <div class="flex items-center space-x-3">
                                    <x-filament::icon 
                                        icon="{{ $fieldData['icon'] ?? 'heroicon-o-cog' }}" 
                                        class="h-5 w-5 text-{{ $fieldData['color'] ?? 'gray' }}-500"
                                    />
                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $fieldData['label'] ?? ucfirst($type) }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $fieldData['description'] ?? __('Field type') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        </div>
                    </x-filament::section>
                </div>
            </div>

            <!-- Form Builder Area (Right - 3/4 width) -->
            <div class="flex-1 flex flex-col">
                <x-filament::section class="h-full">
                    <x-slot name="heading">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <span>{{ __('Form Builder') }}</span>
                                <!-- Language Selector for Builder -->
                                @php
                                    $selectedLanguages = array_filter($formLanguages, function($selected) {
                                        return $selected === true;
                                    });
                                    $hasMultipleLanguages = count($selectedLanguages) > 1;
                                @endphp
                                
                                <div class="flex items-center gap-2">
                                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Builder Language') }}:</label>
                                    @if($hasMultipleLanguages)
                                        <select wire:model.live="builderLanguage" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm">
                                            @foreach(config('translatable.locales', ['en']) as $name => $locale)
                                                @if($formLanguages[$locale] ?? false)
                                                    <option value="{{ $locale }}">
                                                        {{ $name }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    @else
                                        <span class="text-sm text-gray-600 dark:text-gray-400">
                                            @foreach(config('translatable.locales', ['en']) as $name => $locale)
                                                @if($formLanguages[$locale] ?? false)
                                                    {{ $name }}
                                                    @break
                                                @endif
                                            @endforeach
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <x-filament::button 
                                wire:click="createSection"
                                icon="heroicon-o-plus"
                                color="primary"
                                size="sm"
                            >
                                {{ __('Add Section') }}
                            </x-filament::button>
                        </div>
                    </x-slot>
                    <div class="flex flex-col h-full">
                        <!-- Scrollable sections container -->
                        <div id="sections-container" class="flex-1 overflow-y-auto pr-2 space-y-4">
                            @if(count($sections) === 0)
                                <div 
                                    class="h-full flex items-center justify-center border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg"
                                    x-data="{ dragOver: false }"
                                    @dragover.prevent="dragOver = true"
                                    @dragleave.prevent="dragOver = false"
                                    @drop.prevent="dragOver = false; 
                                        if (@this.sections.length === 0) {
                                            @this.call('createSection').then(() => @this.call('addField', 0, $event.dataTransfer.getData('fieldType')));
                                        } else {
                                            @this.call('addField', @this.sections.length - 1, $event.dataTransfer.getData('fieldType'));
                                        }"
                                    :class="{ 'border-primary-400 bg-primary-50 dark:bg-primary-900/20': dragOver }"
                                >
                                    <div class="text-center py-12">
                                        <x-filament::icon 
                                            icon="heroicon-o-document-plus" 
                                            class="h-16 w-16 text-gray-400 dark:text-gray-500 mx-auto mb-4"
                                        />
                                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                                            {{ __('Start Building Your Form') }}
                                        </h3>
                                        <p class="text-gray-600 dark:text-gray-400 mb-6">
                                            {{ __('Drag field types from the left or add a section to get started') }}
                                        </p>
                                    </div>
                                </div>
                            @else
                                @foreach($sections as $sectionIndex => $section)
                                    <div 
                                        class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg"
                                        wire:key="section-{{ $sectionIndex }}"
                                        data-section-index="{{ $sectionIndex }}"
                                        x-data="{ 
                                            sectionDragOver: false,
                                            hasSubsections: {{ count($section['subsections'] ?? []) > 0 ? 'true' : 'false' }}
                                        }"
                                        @dragover.prevent="if (!hasSubsections) sectionDragOver = true"
                                        @dragleave.prevent="sectionDragOver = false"
                                        @drop.prevent.stop="sectionDragOver = false; 
                                            const dragSource = $event.dataTransfer.getData('dragSource');
                                            const fieldType = $event.dataTransfer.getData('fieldType');
                                            if (!hasSubsections && dragSource === 'fieldType' && fieldType && fieldType !== '') {
                                                @this.call('addField', {{ $sectionIndex }}, null, fieldType);
                                            }"
                                        :class="{ 'ring-2 ring-primary-500 bg-primary-50 dark:bg-primary-900/20': sectionDragOver && !hasSubsections }"
                                        class="transition-all duration-200"
                                    >
                                        <div class="flex items-center justify-between mb-4">
                                            <div class="flex items-center space-x-3">
                                                {{-- Temporarily disabled for field reordering focus
                                                <div class="section-drag-handle cursor-move p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded">
                                                    <x-filament::icon 
                                                        icon="heroicon-o-bars-3" 
                                                        class="h-4 w-4 text-gray-400"
                                                    />
                                                </div>
                                                --}}
                                                <x-filament::icon 
                                                    icon="heroicon-o-document-text" 
                                                    class="h-5 w-5 text-primary-500"
                                                />
                                                <div>
                                                    <div class="font-semibold text-gray-900 dark:text-white">
                                                        @if(is_array($section['title'] ?? null))
                                                            {{ $section['title'][$builderLanguage] ?? $section['title']['en'] ?? __('Untitled Section') }}
                                                        @else
                                                            {{ __('Untitled Section') }}
                                                        @endif
                                                    </div>
                                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                                        @if(is_array($section['description'] ?? null))
                                                            {{ !empty($section['description'][$builderLanguage]) ? $section['description'][$builderLanguage] : (!empty($section['description']['en']) ? $section['description']['en'] : __('No description')) }}
                                                        @else
                                                            {{ __('No description') }}
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <div class="flex flex-col space-y-1">
                                                    <button 
                                                        type="button"
                                                        wire:click="moveSectionUp({{ $sectionIndex }})"
                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $sectionIndex === 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                        @if($sectionIndex === 0) disabled @endif
                                                        title="{{ __('Move Section Up') }}"
                                                    >
                                                        <x-filament::icon 
                                                            icon="heroicon-o-chevron-up" 
                                                            class="h-3 w-3 text-gray-400"
                                                        />
                                                    </button>
                                                    <button 
                                                        type="button"
                                                        wire:click="moveSectionDown({{ $sectionIndex }})"
                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $sectionIndex === count($sections) - 1 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                        @if($sectionIndex === count($sections) - 1) disabled @endif
                                                        title="{{ __('Move Section Down') }}"
                                                    >
                                                        <x-filament::icon 
                                                            icon="heroicon-o-chevron-down" 
                                                            class="h-3 w-3 text-gray-400"
                                                        />
                                                    </button>
                                                </div>
                                                <div class="flex items-center space-x-2">
                                                    <x-filament::badge color="warning">
                                                        Score: {{ $this->getSectionScore($sectionIndex) }}/100
                                                    </x-filament::badge>
                                                    <x-filament::badge color="success">
                                                        W: {{ number_format((float)($section['weight'] ?? 0), 1) }}%
                                                        @if($section['weight_manually_set'] ?? false)
                                                            <x-filament::icon icon="heroicon-m-lock-closed" class="inline h-3 w-3 ml-1" />
                                                        @endif
                                                    </x-filament::badge>
                                                    <x-filament::badge color="primary">
                                                        D: {{ number_format($section['deduction'] ?? 0, 1) }}%
                                                    </x-filament::badge>
                                                </div>
                                                @if(isset($section['subsections']) && count($section['subsections']) > 0)
                                                    <x-filament::icon-button 
                                                        wire:click="redistributeSubsectionWeightsByScore({{ $sectionIndex }})"
                                                        icon="heroicon-o-calculator"
                                                        color="info"
                                                        size="sm"
                                                        tooltip="{{ __('Redistribute Subsection Weights by Field Scores') }}"
                                                    />
                                                @endif
                                                <x-filament::icon-button 
                                                    wire:click="editSection({{ $sectionIndex }})"
                                                    icon="heroicon-o-pencil"
                                                    color="gray"
                                                    size="sm"
                                                />
                                                <x-filament::icon-button 
                                                    wire:click="createSubsection({{ $sectionIndex }})"
                                                    wire:loading.attr="disabled"
                                                    icon="heroicon-o-plus-circle"
                                                    color="success"
                                                    size="sm"
                                                    tooltip="{{ __('Add Subsection') }}"
                                                />
                                                <x-filament::icon-button 
                                                    wire:click="duplicateSection({{ $sectionIndex }})"
                                                    icon="heroicon-o-document-duplicate"
                                                    color="success"
                                                    size="sm"
                                                />
                                                <x-filament::icon-button 
                                                    wire:click="deleteSection({{ $sectionIndex }})"
                                                    icon="heroicon-o-trash"
                                                    color="danger"
                                                    size="sm"
                                                />
                                            </div>
                                        </div>

                                        <!-- Subsections -->
                                        @if(count($section['subsections'] ?? []) > 0)
                                            <div class="space-y-4 mt-6">
                                                @foreach($section['subsections'] as $subsectionIndex => $subsection)
                                                    <div class="relative border-l-4 border-primary-500 pl-6 py-6 bg-gray-50/50 dark:bg-gray-800/30 rounded-lg shadow-sm hover:shadow-md transition-all duration-200"
                                                         wire:key="subsection-{{ $sectionIndex }}-{{ $subsectionIndex }}-{{ $subsection['_uid'] ?? 'uid_' . $subsectionIndex . '_' . ($subsection['id'] ?? 'null') }}-{{ $subsection['id'] ?? 'new' }}"
                                                         data-subsection-id="{{ $subsection['id'] ?? 'new' }}"
                                                         data-subsection-uid="{{ $subsection['_uid'] ?? 'uid_' . $subsectionIndex }}"
                                                         data-subsection-index="{{ $subsectionIndex }}">
                                                        <!-- Vertical line connector -->
                                                        <div class="absolute -left-[2px] top-0 bottom-0 w-1 bg-primary-100 dark:bg-primary-900/20"></div>
                                                        <!-- Horizontal line connector -->
                                                        <div class="absolute -left-[2px] top-8 w-4 h-[2px] bg-primary-200 dark:bg-primary-800"></div>
                                                        {{-- Debug: {{ json_encode(['subsectionIndex' => $subsectionIndex, 'subsection' => $subsection, 'wireKey' => 'subsection-' . $sectionIndex . '-' . $subsectionIndex . '-' . ($subsection['_uid'] ?? 'uid_' . $subsectionIndex . '_' . ($subsection['id'] ?? 'null')) . '-' . ($subsection['id'] ?? 'new')]) }} --}}
                                                        <div class="flex items-center justify-between mb-4">
                                                            <div class="flex items-center space-x-3">
                                                                <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-primary-100 dark:bg-primary-900/20">
                                                                    <x-filament::icon 
                                                                        icon="heroicon-o-square-2-stack" 
                                                                        class="h-5 w-5 text-primary-600 dark:text-primary-400"
                                                                    />
                                                                </div>
                                                                <div>
                                                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                                                        {{ is_array($subsection['title'] ?? null) ? ($subsection['title'][$builderLanguage] ?? $subsection['title']['en']) : __('Untitled Subsection') }}
                                                                    </h3>
                                                                </div>
                                                            </div>
                                                            <div class="flex items-center space-x-2">
                                                                <div class="flex items-center space-x-2">
                                                                    <x-filament::badge color="warning">
                                                                        Score: {{ $this->getSubsectionScore($sectionIndex, $subsectionIndex) }}/100
                                                                    </x-filament::badge>
                                                                    <x-filament::badge color="success">
                                                                        W: {{ number_format((float)($subsection['weight'] ?? 0), 1) }}%
                                                                        @if($subsection['weight_manually_set'] ?? false)
                                                                            <x-filament::icon icon="heroicon-m-lock-closed" class="inline h-3 w-3 ml-1" />
                                                                        @endif
                                                                    </x-filament::badge>
                                                                    <x-filament::badge color="primary">
                                                                        D: {{ number_format($subsection['deduction'] ?? 0, 1) }}%
                                                                    </x-filament::badge>
                                                                </div>
                                                                
                                                                <!-- Subsection ordering buttons -->
                                                                <div class="flex items-center space-x-1 border-r border-gray-200 dark:border-gray-700 pr-2 mr-1">
                                                                    <button 
                                                                        type="button"
                                                                        wire:click="moveSubsectionUp({{ $sectionIndex }}, {{ $subsectionIndex }})"
                                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $subsectionIndex === 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                                        @if($subsectionIndex === 0) disabled @endif
                                                                    >
                                                                        <x-filament::icon 
                                                                            icon="heroicon-o-chevron-up" 
                                                                            class="h-4 w-4 text-gray-500 dark:text-gray-400"
                                                                        />
                                                                    </button>
                                                                    <button 
                                                                        type="button"
                                                                        wire:click="moveSubsectionDown({{ $sectionIndex }}, {{ $subsectionIndex }})"
                                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $subsectionIndex === count($section['subsections']) - 1 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                                        @if($subsectionIndex === count($section['subsections']) - 1) disabled @endif
                                                                    >
                                                                        <x-filament::icon 
                                                                            icon="heroicon-o-chevron-down" 
                                                                            class="h-4 w-4 text-gray-500 dark:text-gray-400"
                                                                        />
                                                                    </button>
                                                                </div>
                                                                
                                                                <x-filament::icon-button 
                                                                    wire:click="editSubsection({{ $sectionIndex }}, {{ $subsectionIndex }})"
                                                                    icon="heroicon-o-pencil"
                                                                    color="gray"
                                                                    size="sm"
                                                                />
                                                                <x-filament::icon-button 
                                                                    wire:click="duplicateSubsection({{ $sectionIndex }}, {{ $subsectionIndex }})"
                                                                    icon="heroicon-o-document-duplicate"
                                                                    color="info"
                                                                    size="sm"
                                                                />
                                                                <x-filament::icon-button 
                                                                    wire:click="deleteSubsection({{ $sectionIndex }}, {{ $subsectionIndex }})"
                                                                    icon="heroicon-o-trash"
                                                                    color="danger"
                                                                    size="sm"
                                                                />
                                                            </div>
                                                        </div>
                                                        @if(is_array($subsection['description'] ?? null) && (!empty($subsection['description'][app()->getLocale()]) || !empty($subsection['description']['en'])))
                                                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                                                {{ is_array($subsection['description']) ? ($subsection['description'][app()->getLocale()] ?? $subsection['description']['en']) : '' }}
                                                            </p>
                                                        @endif
                                                        @if(count($subsection['fields'] ?? []) > 0)
                                                            <div class="space-y-4"
                                                                x-data="{ subsectionDragOver: false }"
                                                                @dragover.prevent="subsectionDragOver = true"
                                                                @dragleave.prevent="subsectionDragOver = false"
                                                                @drop.prevent.stop="subsectionDragOver = false; 
                                                                    const dragSource = $event.dataTransfer.getData('dragSource');
                                                                    const fieldType = $event.dataTransfer.getData('fieldType');
                                                                    if (dragSource === 'fieldType' && fieldType && fieldType !== '') {
                                                                        @this.call('addField', {{ $sectionIndex }}, {{ $subsectionIndex }}, fieldType);
                                                                    }"
                                                                :class="{ 'ring-2 ring-primary-500 bg-primary-50 dark:bg-primary-900/20': subsectionDragOver }"
                                                            >
                                                                @foreach($subsection['fields'] as $fieldIndex => $field)
                                                                    <div class="p-4 bg-white dark:bg-gray-800/80 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-all duration-200" 
                                                                         style="{{ ($field['color'] ?? null) ? 'background-color: ' . $field['color'] . '20; border-left: 4px solid ' . $field['color'] . '; padding-left: 12px;' : '' }}"
                                                                         wire:key="subsection-field-{{ $sectionIndex }}-{{ $subsectionIndex }}-{{ $fieldIndex }}-{{ $field['_uid'] ?? ($field['id'] ?? 'new_' . $fieldIndex) }}"
                                                                         data-field-id="{{ $field['id'] ?? 'new' }}"
                                                                         data-field-index="{{ $fieldIndex }}"
                                                                         data-subsection-index="{{ $subsectionIndex }}">
                                                                        <div class="flex items-center justify-between">
                                                                            <div class="flex items-center space-x-3">
                                                                                <div class="flex flex-col space-y-1">
                                                                                    <button 
                                                                                        type="button"
                                                                                        wire:click="moveFieldUp({{ $sectionIndex }}, {{ $fieldIndex }}, {{ $subsectionIndex }})"
                                                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $fieldIndex === 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                                                        @if($fieldIndex === 0) disabled @endif
                                                                                        title="{{ __('Move Up') }}"
                                                                                    >
                                                                                        <x-filament::icon 
                                                                                            icon="heroicon-o-chevron-up" 
                                                                                            class="h-3 w-3 text-gray-400"
                                                                                        />
                                                                                    </button>
                                                                                    <button 
                                                                                        type="button"
                                                                                        wire:click="moveFieldDown({{ $sectionIndex }}, {{ $fieldIndex }}, {{ $subsectionIndex }})"
                                                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $fieldIndex === count($subsection['fields']) - 1 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                                                        @if($fieldIndex === count($subsection['fields']) - 1) disabled @endif
                                                                                        title="{{ __('Move Down') }}"
                                                                                    >
                                                                                        <x-filament::icon 
                                                                                            icon="heroicon-o-chevron-down" 
                                                                                            class="h-3 w-3 text-gray-400"
                                                                                        />
                                                                                    </button>
                                                                                </div>
                                                                                @php
                                                                                    $fieldType = $field['type'] ?? 'text';
                                                                                    $fieldTypeData = $this->getFieldTypes()[$fieldType] ?? ['icon' => 'heroicon-o-cog', 'color' => 'gray', 'label' => ucfirst($fieldType)];
                                                                                @endphp
                                                                                <x-filament::icon 
                                                                                    icon="{{ $fieldTypeData['icon'] }}" 
                                                                                    class="h-5 w-5 text-{{ $fieldTypeData['color'] }}-500"
                                                                                />
                                                                                <div>
                                                                                    <div class="font-medium text-gray-900 dark:text-white field-label-truncate">
                                                                                        {{ is_array($field['label'] ?? []) ? ($field['label'][$builderLanguage] ?? $field['label']['en'] ?? __('Untitled Field')) : ($field['label'] ?? __('Untitled Field')) }}
                                                                                    </div>
                                                                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                                                                        {{ $fieldTypeData['label'] }}
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <div class="flex items-center space-x-2">
                                                                                @if($field['is_required'] ?? false)
                                                                                    <x-filament::badge color="danger" size="sm">{{ __('Required') }}</x-filament::badge>
                                                                                @endif
                                                                                <x-filament::badge color="success" size="sm">
                                                                                    Score: {{ round($field['score'] ?? 0) }} → FW: {{ number_format($field['weight'] ?? 0, 2) }}
                                                                                </x-filament::badge>
                                                                                <x-filament::badge color="primary" size="sm">
                                                                                    D: {{ number_format($field['deduction'] ?? 0, 1) }}%
                                                                                </x-filament::badge>
                                                                                <x-filament::icon-button 
                                                                                    wire:click="editFieldByUid('{{ $field['_uid'] ?? 'field_' . $fieldIndex }}')"
                                                                                    icon="heroicon-o-pencil"
                                                                                    color="gray"
                                                                                    size="sm"
                                                                                />
                                                                                <x-filament::icon-button 
                                                                                    wire:click="duplicateField({{ $sectionIndex }}, {{ $fieldIndex }}, {{ $subsectionIndex }})"
                                                                                    icon="heroicon-o-document-duplicate"
                                                                                    color="info"
                                                                                    size="sm"
                                                                                />
                                                                                <x-filament::icon-button 
                                                                                    wire:click="deleteField({{ $sectionIndex }}, {{ $fieldIndex }}, {{ $subsectionIndex }})"
                                                                                    icon="heroicon-o-trash"
                                                                                    color="danger"
                                                                                    size="sm"
                                                                                />
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <div class="text-center py-6 text-gray-500 dark:text-gray-400 border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-lg"
                                                                x-data="{ subsectionDragOver: false }"
                                                                @dragover.prevent="subsectionDragOver = true"
                                                                @dragleave.prevent="subsectionDragOver = false"
                                                                @drop.prevent.stop="subsectionDragOver = false; 
                                                                    const dragSource = $event.dataTransfer.getData('dragSource');
                                                                    const fieldType = $event.dataTransfer.getData('fieldType');
                                                                    if (dragSource === 'fieldType' && fieldType && fieldType !== '') {
                                                                        @this.call('addField', {{ $sectionIndex }}, {{ $subsectionIndex }}, fieldType);
                                                                    }"
                                                                :class="{ 'border-primary-500 bg-primary-50 dark:bg-primary-900/20': subsectionDragOver }"
                                                            >
                                                                <x-filament::icon 
                                                                    icon="heroicon-o-plus" 
                                                                    class="h-8 w-8 mx-auto mb-3 opacity-40"
                                                                />
                                                                <p class="text-sm font-medium">{{ __('No fields in this subsection') }}</p>
                                                                <p class="text-xs mt-1">{{ __('Drag field types from the left to add them here') }}</p>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        <!-- Fields -->
                                        @if(count($section['fields'] ?? []) === 0 && count($section['subsections'] ?? []) === 0)
                                            <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                                                <x-filament::icon 
                                                    icon="heroicon-o-plus" 
                                                    class="h-12 w-12 mx-auto mb-4 opacity-50"
                                                />
                                                <p class="mb-4">{{ __('No fields in this section') }}</p>
                                                <p class="text-sm">{{ __('Drag field types from the left to add them here') }}</p>
                                            </div>
                                        @elseif(count($section['fields'] ?? []) > 0)
                                            <div class="space-y-4">
                                                @foreach($section['fields'] ?? [] as $fIndex => $field)
                                                    <div class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700" 
                                                         style="{{ ($field['color'] ?? null) ? 'background-color: ' . $field['color'] . '20; border-left: 4px solid ' . $field['color'] . '; padding-left: 12px;' : '' }}"
                                                         wire:key="section-field-{{ $sectionIndex }}-{{ $fIndex }}-{{ $field['_uid'] ?? ($field['id'] ?? 'new_' . $fIndex) }}">
                                                        <div class="flex items-center justify-between">
                                                            <div class="flex items-center space-x-3">
                                                                <div class="flex flex-col space-y-1">
                                                                    <button 
                                                                        type="button"
                                                                        wire:click="moveFieldUp({{ $sectionIndex }}, {{ $fIndex }})"
                                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $fIndex === 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                                        @if($fIndex === 0) disabled @endif
                                                                        title="{{ __('Move Up') }}"
                                                                    >
                                                                        <x-filament::icon 
                                                                            icon="heroicon-o-chevron-up" 
                                                                            class="h-3 w-3 text-gray-400"
                                                                        />
                                                                    </button>
                                                                    <button 
                                                                        type="button"
                                                                        wire:click="moveFieldDown({{ $sectionIndex }}, {{ $fIndex }})"
                                                                        class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded transition-colors duration-150 {{ $fIndex === count($section['fields']) - 1 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                                                                        @if($fIndex === count($section['fields']) - 1) disabled @endif
                                                                        title="{{ __('Move Down') }}"
                                                                    >
                                                                        <x-filament::icon 
                                                                            icon="heroicon-o-chevron-down" 
                                                                            class="h-3 w-3 text-gray-400"
                                                                        />
                                                                    </button>
                                                                </div>
                                                                @php
                                                                    $fieldType = $field['type'] ?? 'text';
                                                                    $fieldTypeData = $this->getFieldTypes()[$fieldType] ?? ['icon' => 'heroicon-o-cog', 'color' => 'gray', 'label' => ucfirst($fieldType)];
                                                                @endphp
                                                                <x-filament::icon 
                                                                    icon="{{ $fieldTypeData['icon'] }}" 
                                                                    class="h-5 w-5 text-{{ $fieldTypeData['color'] }}-500"
                                                                />
                                                                <div>
                                                                    <div class="font-medium text-gray-900 dark:text-white field-label-truncate">
                                                                        {{ is_array($field['label'] ?? []) ? ($field['label'][$builderLanguage] ?? $field['label']['en'] ?? __('Untitled Field')) : ($field['label'] ?? __('Untitled Field')) }}
                                                                    </div>
                                                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                                                        {{ $fieldTypeData['label'] }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="flex items-center space-x-2">
                                                                @if($field['is_required'] ?? false)
                                                                    <x-filament::badge color="danger" size="sm">{{ __('Required') }}</x-filament::badge>
                                                                @endif
                                                                <x-filament::badge color="success" size="sm">
                                                                    Score: {{ round($field['score'] ?? 0) }} → FW: {{ number_format($field['weight'] ?? 0, 2) }}
                                                                </x-filament::badge>
                                                                <x-filament::badge color="primary" size="sm">
                                                                    D: {{ number_format($field['deduction'] ?? 0, 1) }}%
                                                                </x-filament::badge>
                                                                <x-filament::icon-button 
                                                                    wire:click="editFieldByUid('{{ $field['_uid'] ?? 'field_' . $fIndex }}')"
                                                                    icon="heroicon-o-pencil"
                                                                    color="gray"
                                                                    size="sm"
                                                                />
                                                                <x-filament::icon-button 
                                                                    wire:click="duplicateField({{ $sectionIndex }}, {{ $fIndex }})"
                                                                    icon="heroicon-o-document-duplicate"
                                                                    color="info"
                                                                    size="sm"
                                                                />
                                                                <x-filament::icon-button 
                                                                    wire:click="deleteField({{ $sectionIndex }}, {{ $fIndex }})"
                                                                    icon="heroicon-o-trash"
                                                                    color="danger"
                                                                    size="sm"
                                                                />
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </x-filament::section>
            </div>
        </div>
    </div>

    <!-- Section Edit Modal -->
    @if($showSectionModal && $editingSectionIndex !== null)
        <div 
            class="fixed inset-0 z-50" 
            style="display: block; background-color: rgba(0, 0, 0, 0.5);"
            x-data="{ show: @entangle('showSectionModal') }"
            x-show="show"
            x-on:keydown.escape.window="show = false"
            x-effect="document.body.style.overflow = show ? 'hidden' : 'auto'"
        >
            <!-- Background overlay -->
            <div 
                class="fixed inset-0 bg-black bg-opacity-50" 
                wire:click="closeSectionModal"
                @click="show = false"
            ></div>
            
            <!-- Modal container -->
            <div class="flex min-h-full items-center justify-center" style="padding: 5px;">
                <!-- Modal panel -->
                <div 
                    class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 text-left shadow-xl transition-all w-full" 
                    style="max-width: 90vw; max-height: 90vh; width: 800px;"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                >
                    <!-- Modal header -->
                    <div class="bg-white dark:bg-gray-800 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">
                                {{ __('Edit Section') }}
                            </h3>
                            <button 
                                wire:click="closeSectionModal"
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                            >
                                <x-filament::icon icon="heroicon-o-x-mark" class="h-6 w-6" />
                            </button>
                        </div>
                    </div>

                    <!-- Modal body -->
                    <div class="bg-white dark:bg-gray-800 px-6 py-4 overflow-y-auto" style="max-height: calc(90vh - 120px);">
                        <form wire:submit.prevent="saveSection" class="space-y-6">
                            <div x-data="{ activeSectionTab: '{{ $builderLanguage }}' }" class="space-y-6">
                                <!-- Language Tabs -->
                                <div class="border-b border-gray-200 dark:border-gray-700">
                                    <nav class="-mb-px flex space-x-8">
                                        @foreach(config('app.locales') as $locale => $language)
                                            <button 
                                                type="button"
                                                @click="activeSectionTab = '{{ $locale }}'"
                                                :class="activeSectionTab === '{{ $locale }}' 
                                                    ? 'border-primary-500 text-primary-600 dark:text-primary-400' 
                                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200"
                                            >
                                                {{ $language }}
                                            </button>
                                        @endforeach
                                    </nav>
                                </div>

                                <!-- Tab Content -->
                                @foreach(config('app.locales') as $locale => $language)
                                    <div x-show="activeSectionTab === '{{ $locale }}'" x-transition class="space-y-6">
                                        <!-- Section Title -->
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Section Title') }} ({{ $language }})
                                                </span>
                                            </label>
                                            <input 
                                                type="text"
                                                wire:model.live="{{ $editingSubsectionIndex !== null ? 'sections.' . $editingSectionIndex . '.subsections.' . $editingSubsectionIndex . '.title.' . $locale : 'sections.' . $editingSectionIndex . '.title.' . $locale }}"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                placeholder="{{ __('Enter section title in') }} {{ $language }}..."
                                                required
                                            />
                                        </div>
                                        
                                        <!-- Section Description -->
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Description') }} ({{ $language }})
                                                </span>
                                            </label>
                                            <textarea 
                                                wire:model.live="{{ $editingSubsectionIndex !== null ? 'sections.' . $editingSectionIndex . '.subsections.' . $editingSubsectionIndex . '.description.' . $locale : 'sections.' . $editingSectionIndex . '.description.' . $locale }}"
                                                rows="3"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                placeholder="{{ __('Enter section description in') }} {{ $language }}..."
                                            ></textarea>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                                <div>
                                                    <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                            {{ __('Weight') }} (%)
                                                        </span>
                                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                                            ({{ __('Auto-distributed equally unless changed') }})
                                                        </span>
                                                    </label>
                                                    <input 
                                                        type="number"
                                                        wire:model="{{ $editingSubsectionIndex !== null ? 'sections.' . $editingSectionIndex . '.subsections.' . $editingSubsectionIndex . '.weight' : 'sections.' . $editingSectionIndex . '.weight' }}"
                                                        wire:change="{{ $editingSubsectionIndex !== null ? 'updateSubsectionWeight(' . $editingSectionIndex . ', ' . $editingSubsectionIndex . ', $event.target.value)' : 'updateSectionWeight(' . $editingSectionIndex . ', $event.target.value)' }}"
                                                        min="0" 
                                                        max="100" 
                                                        step="0.1"
                                                        class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                        required
                                                    />
                                                    
                                                    <!-- Lock Weight Checkbox -->
                                                    <div class="mt-3">
                                                        <label class="flex items-center cursor-pointer">
                                                            <input 
                                                                type="checkbox"
                                                                wire:model="{{ $editingSubsectionIndex !== null ? 'sections.' . $editingSectionIndex . '.subsections.' . $editingSubsectionIndex . '.weight_manually_set' : 'sections.' . $editingSectionIndex . '.weight_manually_set' }}"
                                                                class="fi-checkbox-input rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:checked:border-primary-600 dark:checked:bg-primary-600"
                                                            />
                                                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300 flex items-center gap-1">
                                                                <x-filament::icon icon="heroicon-m-lock-closed" class="h-4 w-4" />
                                                                {{ __('Lock weight (prevent auto-distribution)') }}
                                                            </span>
                                                        </label>
                                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                            {{ __('When locked, this weight will stay fixed when other sections/subsections are added or removed') }}
                                                        </p>
                                                    </div>
                                                    
                                                    <div class="mt-2 flex items-center justify-between text-sm">
                                                        <span class="text-gray-500 dark:text-gray-400">
                                                            {{ __('Total weight') }}: {{ $this->getTotalWeight() }}%
                                                        </span>
                                                        @if(abs($this->getTotalWeight() - 100) > 0.01)
                                                            <span class="text-amber-600 dark:text-amber-400 font-medium">
                                                                ⚠️ {{ __('Must equal exactly 100%') }}
                                                            </span>
                                                        @else
                                                            <span class="text-green-600 dark:text-green-400 font-medium">
                                                                ✅ {{ __('Perfect distribution') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div>
                                                    <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                            {{ __('Deduction') }} (%)
                                                        </span>
                                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                                            ({{ __('Optional deduction from total weight') }})
                                                        </span>
                                                    </label>
                                                    <input 
                                                        type="number"
                                                        wire:model="{{ $editingSubsectionIndex !== null ? 'sections.' . $editingSectionIndex . '.subsections.' . $editingSubsectionIndex . '.deduction' : 'sections.' . $editingSectionIndex . '.deduction' }}"
                                                        min="0" 
                                                        max="{{ $this->getSectionWeight($editingSectionIndex) }}" 
                                                        step="0.1"
                                                        class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                    />
                                                    <div class="mt-2 flex items-center justify-between text-sm">
                                                        <span class="text-gray-500 dark:text-gray-400">
                                                            {{ __('Maximum deduction') }}: {{ number_format($this->getSectionWeight($editingSectionIndex), 1) }}%
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                        </form>
                    </div>

                    <!-- Modal footer -->
                    <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 flex justify-end space-x-3">
                        <x-filament::button 
                            wire:click="closeSectionModal"
                            color="gray"
                        >
                            {{ __('Cancel') }}
                        </x-filament::button>
                        <x-filament::button 
                            wire:click="saveSection"
                            color="primary"
                        >
                            {{ __('Save Changes') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Field Edit Modal -->
    @if($showFieldModal && $editingFieldSectionIndex !== null && $editingFieldIndex !== null)
        <div 
            class="fixed inset-0 z-50" 
            style="display: block; background-color: rgba(0, 0, 0, 0.5);"
            x-data="{ show: @entangle('showFieldModal') }"
            x-show="show"
            x-on:keydown.escape.window="show = false"
            x-effect="document.body.style.overflow = show ? 'hidden' : 'auto'"
        >
            <!-- Background overlay -->
            <div 
                class="fixed inset-0 bg-black bg-opacity-50" 
                wire:click="closeFieldModal"
                @click="show = false"
            ></div>
            
            <!-- Modal container -->
            <div class="flex min-h-full items-center justify-center" style="padding: 5px;">
                <!-- Modal panel -->
                <div 
                    class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 text-left shadow-xl transition-all w-full" 
                    style="max-width: 90vw; max-height: 90vh; width: 1000px;"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                >
                    <!-- Modal header -->
                    <div class="bg-white dark:bg-gray-800 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">
                                {{ __('Edit Field') }}
                            </h3>
                            <button 
                                wire:click="closeFieldModal"
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                            >
                                <x-filament::icon icon="heroicon-o-x-mark" class="h-6 w-6" />
                            </button>
                        </div>
                    </div>

                    <!-- Modal body -->
                    <div class="bg-white dark:bg-gray-800 px-6 py-4 overflow-y-auto" style="max-height: calc(90vh - 120px);">
                        <form wire:submit.prevent="saveField" class="space-y-6">
                            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                                <!-- Basic Field Properties -->
                                <div class="space-y-6">
                                    <div>
                                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                {{ __('Field Label') }}
                                            </span>
                                        </label>
                                        
                                        <!-- Language Tabs for Field Label -->
                                        <div x-data="{ activeFieldTab: '{{ $builderLanguage ?? 'en' }}' }" class="space-y-4">
                                            <div class="border-b border-gray-200 dark:border-gray-700">
                                                <nav class="-mb-px flex space-x-8">
                                                    @foreach(config('app.locales') as $locale => $language)
                                                        <button 
                                                            type="button"
                                                            @click="activeFieldTab = '{{ $locale }}'"
                                                            :class="activeFieldTab === '{{ $locale }}' ? 'border-primary-500 text-primary-600 dark:text-primary-400' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                                                            class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm"
                                                        >
                                                            {{ $language }}
                                                        </button>
                                                    @endforeach
                                                </nav>
                                            </div>
                                            
                                            @foreach(config('app.locales') as $locale => $language)
                                                <div x-show="activeFieldTab === '{{ $locale }}'" class="space-y-3">
                                                    <!-- Field Label Input -->
                                                    <div>
                                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                            {{ __('Field Label') }} ({{ $language }})
                                                        </label>
                                                        <input 
                                                            type="text"
                                                            wire:model="editingFieldLabel.{{ $locale }}"
                                                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                            placeholder="{{ __('Enter field label') }}..."
                                                            required
                                                        />
                                                    </div>
                                                    
                                                    <!-- Helper Text Input -->
                                                    <div>
                                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                                            {{ __('Helper Text') }} ({{ $language }})
                                                        </label>
                                                        <input 
                                                            type="text"
                                                            wire:model="editingFieldHelperText.{{ $locale }}"
                                                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                            placeholder="{{ __('Enter helper text') }}..."
                                                        />
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div>
                                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                {{ __('Field Type') }}
                                            </span>
                                        </label>
                                        <select 
                                            wire:model.live="editingFieldType"
                                            wire:change="handleFieldTypeChange({{ $editingFieldSectionIndex }}, {{ $editingFieldIndex }})"
                                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                            required
                                        >
                                            @foreach($this->getFieldTypes() as $type => $fieldData)
                                                <option value="{{ $type }}">{{ $fieldData['label'] ?? ucfirst($type) }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Range/Number-Range Field Options -->
                                    @php $fieldType = $editingFieldType; @endphp
                                    @if($fieldType !== null && in_array($fieldType, ['range', 'number-range']))
                                    <div class="space-y-4">
                                        <!-- Min Value -->
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Minimum Value') }}
                                                </span>
                                            </label>
                                            <input 
                                                type="number"
                                                wire:model.live="editingFieldMin"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                placeholder="0"
                                            />
                                        </div>

                                        <!-- Max Value -->
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Maximum Value') }}
                                                </span>
                                            </label>
                                            <input 
                                                type="number"
                                                wire:model.live="editingFieldMax"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                placeholder="100"
                                            />
                                        </div>

                                        <!-- Step Value -->
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Step Value') }}
                                                </span>
                                            </label>
                                            <input 
                                                type="number"
                                                step="0.1"
                                                wire:model.live="editingFieldStep"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                placeholder="1"
                                            />
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {{ __('Increment value for the slider') }}
                                            </p>
                                        </div>
                                    </div>
                                    @endif

                                    @if($editingFieldSectionIndex !== null && $editingFieldIndex !== null)
                                        @php
                                            $editFieldType = $editingSubsectionIndex !== null 
                                                ? ($this->sections[$editingFieldSectionIndex]['subsections'][$editingSubsectionIndex]['fields'][$editingFieldIndex]['type'] ?? 'text')
                                                : ($this->sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex]['type'] ?? 'text');
                                        @endphp
                                    @endif

                                    <!-- Field Color Picker -->
                                    <div>
                                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                {{ __('Field Color') }}
                                            </span>
                                        </label>
                                        <div class="mt-2">
                                            <input 
                                                type="color"
                                                wire:model.live="editingFieldColor"
                                                value="{{ $editingFieldColor ?? '' }}"
                                                class="h-10 w-20 rounded border border-gray-300 cursor-pointer"
                                                title="{{ __('Select a color for this field') }}"
                                            />
                                            <button 
                                                type="button"
                                                wire:click="editingFieldColor = null"
                                                class="ml-2 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300"
                                            >
                                                {{ __('Clear Color') }}
                                            </button>
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {{ __('Optional color to highlight this field in the form') }}
                                        </p>
                                    </div>

                                    @php
                                        $currentField = null;
                                        if ($editingFieldSectionIndex !== null && $editingFieldIndex !== null) {
                                            if ($editingSubsectionIndex !== null && isset($sections[$editingFieldSectionIndex]['subsections'][$editingSubsectionIndex]['fields'][$editingFieldIndex])) {
                                                $currentField = $sections[$editingFieldSectionIndex]['subsections'][$editingSubsectionIndex]['fields'][$editingFieldIndex];
                                            } elseif (isset($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex])) {
                                                $currentField = $sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex];
                                            }
                                        }
                                        $currentFieldType = $currentField['type'] ?? null;
                                    @endphp
                                    
                                    @if(!in_array($currentFieldType, ['title', 'subtitle']))
                                        <div class="flex items-center space-x-2">
                                            <input 
                                                type="checkbox"
                                                wire:model.live="editingFieldIsRequired"
                                                class="fi-checkbox-input h-4 w-4 rounded border-gray-300 bg-white text-primary-600 shadow-sm transition duration-75 focus:ring-primary-600 disabled:opacity-70 dark:border-gray-700 dark:bg-gray-900 dark:checked:bg-primary-500 dark:focus:checked:bg-primary-500"
                                            />
                                            <label class="text-sm font-medium text-gray-950 dark:text-white">
                                                {{ __('Required Field') }}
                                            </label>
                                        </div>
                                    @endif
                                    
                                    @if(!in_array($currentFieldType, ['title', 'subtitle']))
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Field Deduction') }} (%)
                                                </span>
                                            </label>
                                            <input 
                                                type="number"
                                                wire:model="editingFieldDeduction"
                                                min="0" 
                                                max="{{ $this->getSectionWeight($editingFieldSectionIndex) }}" 
                                                step="0.1"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                            />
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {{ __('Cannot exceed section weight') }} ({{ number_format($this->getSectionWeight($editingFieldSectionIndex), 1) }}%)
                                            </p>
                                        </div>

                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Field Score') }}
                                                </span>
                                            </label>
                                            <input 
                                                type="number"
                                                wire:model="editingFieldScore"
                                                min="0" 
                                                step="0.1"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                            />
                                            <div class="mt-1">
                                                @php
                                                    $currentFieldData = $editingSubsectionIndex !== null
                                                        ? ($sections[$editingFieldSectionIndex]['subsections'][$editingSubsectionIndex]['fields'][$editingFieldIndex] ?? null)
                                                        : ($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex] ?? null);
                                                    $calculatedWeight = $currentFieldData['weight'] ?? 0;
                                                @endphp
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    {{ __('Calculated Weight') }}: 
                                                    <span class="font-semibold text-primary-600">
                                                        {{ number_format((float)$calculatedWeight, 2) }}%
                                                    </span>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex items-center space-x-2">
                                            <input 
                                                type="checkbox"
                                                wire:model.live="editingFieldIsWeightManual"
                                                class="fi-checkbox-input h-4 w-4 rounded border-gray-300 bg-white text-primary-600 shadow-sm transition duration-75 focus:ring-primary-600 disabled:opacity-70 dark:border-gray-700 dark:bg-gray-900 dark:checked:bg-primary-500 dark:focus:checked:bg-primary-500"
                                            />
                                            <label class="text-sm font-medium text-gray-950 dark:text-white">
                                                {{ __('Use Manual Weight Assignment') }}
                                            </label>
                                        </div>

                                        @if($editingFieldIsWeightManual)
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Field Weight') }} (%)
                                                </span>
                                            </label>
                                            <input 
                                                type="number"
                                                wire:model="editingFieldWeight"
                                                min="0" 
                                                max="100"
                                                step="0.1"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                            />
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {{ __('Direct weight assignment (overrides score-based calculation)') }}
                                            </p>
                                        </div>
                                        @endif
                                    @endif
                                </div>
                                
                                <!-- Field Options (for select/radio/checkbox) -->
                                @if($editingFieldSectionIndex !== null && $editingFieldIndex !== null)
                                    @php $fieldType = $editingFieldType ?? 'text'; @endphp
                                    @if(in_array($fieldType, ['select', 'radio', 'checkbox', 'checklist']))
                                    <div class="space-y-4">
                                        <div>
                                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                    {{ __('Field Options') }}
                                                </span>
                                            </label>
                                            <div class="space-y-3">
                                                    @foreach(($editingFieldOptions ?? []) as $optionIndex => $option)
                                                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                                                        <div class="flex items-center justify-between mb-3">
                                                            <h4 class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Option') }} {{ (int)$optionIndex + 1 }}</h4>
                                                            <x-filament::icon-button
                                                                icon="heroicon-o-trash"
                                                                wire:click="removeOption({{ $editingFieldSectionIndex }}, {{ $editingFieldIndex }}, {{ $optionIndex }}, {{ $editingSubsectionIndex ?? 'null' }})"
                                                                color="danger"
                                                                size="sm"
                                                                label="{{ __('Remove Option') }}"
                                                                tooltip="{{ __('Remove Option') }}"
                                                            />
                                                        </div>
                                                        
                                                        <!-- Language Tabs for Option Label -->
                                                        <div x-data="{ activeOptionTab: '{{ $builderLanguage ?? 'en' }}' }" class="space-y-4">
                                                            <div class="border-b border-gray-200 dark:border-gray-700">
                                                                <nav class="-mb-px flex space-x-8">
                                                                    @foreach(config('app.locales') as $locale => $language)
                                                                        <button 
                                                                            type="button"
                                                                            @click="activeOptionTab = '{{ $locale }}'"
                                                                            :class="activeOptionTab === '{{ $locale }}' ? 'border-primary-500 text-primary-600 dark:text-primary-400' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                                                                            class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm"
                                                                        >
                                                                            {{ $language }}
                                                                        </button>
                                                                    @endforeach
                                                                </nav>
                                                            </div>
                                                            
                                                            @foreach(config('app.locales') as $locale => $language)
                                                                <div x-show="activeOptionTab === '{{ $locale }}'" class="space-y-2">
                                                                    <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                                                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                                            {{ __('Option Label') }} ({{ $language }})
                                                                        </span>
                                                                    </label>
                                                                    <input 
                                                                        type="text"
                                                                        wire:model="editingFieldOptions.{{ $optionIndex }}.label.{{ $locale }}"
                                                                        placeholder="{{ __('Enter option label') }}..."
                                                                        class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                                    />
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endforeach
                                                <x-filament::button
                                                    type="button"
                                                    wire:click="addOption({{ $editingFieldSectionIndex }}, {{ $editingFieldIndex }}, {{ $editingSubsectionIndex ?? 'null' }})"
                                                    size="sm"
                                                    icon="heroicon-o-plus"
                                                >
                                                    {{ __('Add Option') }}
                                                </x-filament::button>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                @endif
                            </div>
                        </form>
                    </div>

                    <!-- Modal footer -->
                    <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 flex justify-end space-x-3">
                        <x-filament::button 
                            wire:click="closeFieldModal"
                            color="gray"
                        >
                            {{ __('Cancel') }}
                        </x-filament::button>
                        <x-filament::button 
                            wire:click="saveField"
                            color="primary"
                        >
                            {{ __('Save Changes') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Preview Modal -->
    @if($showPreviewModal)
        <div 
            class="fixed inset-0 z-50" 
            style="display: block; background-color: rgba(0, 0, 0, 0.5);"
            x-data="{ show: @entangle('showPreviewModal') }"
            x-show="show"
            x-on:keydown.escape.window="show = false"
            x-effect="document.body.style.overflow = show ? 'hidden' : 'auto'"
        >
            <!-- Background overlay -->
            <div 
                class="fixed inset-0 bg-black bg-opacity-50" 
                wire:click="closePreviewModal"
                @click="show = false"
            ></div>
            
            <!-- Modal container -->
            <div class="flex min-h-full items-center justify-center" style="padding: 5px;">
                <!-- Modal panel -->
                <div 
                    class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 text-left shadow-xl transition-all w-full" 
                    style="max-width: 95vw; max-height: 95vh; width: 1200px;"
                >
                    <!-- Modal header -->
                    <div class="bg-white dark:bg-gray-800 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">
                                {{ __('Form Preview') }}
                            </h3>
                            <button 
                                wire:click="closePreviewModal"
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                            >
                                <x-filament::icon icon="heroicon-o-x-mark" class="h-6 w-6" />
                            </button>
                        </div>
                        
                        <!-- Language Selector for Preview -->
                        <div class="px-6 py-3 bg-gray-100 dark:bg-gray-700 border-t border-b border-gray-200 dark:border-gray-600">
                            @php
                                $selectedLanguages = array_filter($formLanguages, function($selected) {
                                    return $selected === true;
                                });
                                $hasMultipleLanguages = count($selectedLanguages) > 1;
                            @endphp
                            
                            <div class="flex items-center gap-3">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Preview Language') }}:</label>
                                @if($hasMultipleLanguages)
                                    <select wire:model.live="previewLanguage" class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm">
                                        @foreach(config('translatable.locales', ['en']) as $name => $locale)
                                            @if($formLanguages[$locale] ?? false)
                                                <option value="{{ $locale }}">
                                                    {{ $name }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                @else
                                    <span class="text-sm text-gray-600 dark:text-gray-400">
                                        @foreach(config('translatable.locales', ['en']) as $name => $locale)
                                            @if($formLanguages[$locale] ?? false)
                                                {{ $name }}
                                                @break
                                            @endif
                                        @endforeach
                                    </span>
                                @endif
                                <!-- Debug: Current language is {{ $previewLanguage }} -->
                            </div>
                        </div>
                    </div>
                    
                    <style>
                        /* RTL Support for Arabic - More specific selectors */
                        [dir="rtl"] * {
                            direction: rtl !important;
                        }
                        
                        [dir="rtl"] .text-left {
                            text-align: right !important;
                        }
                        
                        [dir="rtl"] .text-right {
                            text-align: left !important;
                        }
                        
                        [dir="rtl"] .ml-8 {
                            margin-left: 0 !important;
                            margin-right: 2rem !important;
                        }
                        
                        [dir="rtl"] .ml-7 {
                            margin-left: 0 !important;
                            margin-right: 1.75rem !important;
                        }
                        
                        [dir="rtl"] .ml-2 {
                            margin-left: 0 !important;
                            margin-right: 0.5rem !important;
                        }
                        
                        [dir="rtl"] .border-l-2 {
                            border-left: none !important;
                            border-right: 2px solid !important;
                        }
                        
                        [dir="rtl"] .border-l-3 {
                            border-left: none !important;
                            border-right: 3px solid !important;
                        }
                        
                        [dir="rtl"] .pl-8 {
                            padding-left: 0 !important;
                            padding-right: 2rem !important;
                        }
                        
                        [dir="rtl"] .pl-3 {
                            padding-left: 0 !important;
                            padding-right: 0.75rem !important;
                        }
                        
                        [dir="rtl"] .space-x-3 > * + * {
                            margin-left: 0 !important;
                            margin-right: 0.75rem !important;
                        }
                        
                        [dir="rtl"] .space-x-1\.5 > * + * {
                            margin-left: 0 !important;
                            margin-right: 0.375rem !important;
                        }
                        
                        [dir="rtl"] .gap-2 {
                            gap: 0.5rem !important;
                        }
                        
                        [dir="rtl"] .gap-3 {
                            gap: 0.75rem !important;
                        }
                        
                        [dir="rtl"] .gap-1\.5 {
                            gap: 0.375rem !important;
                        }
                        
                        [dir="rtl"] .justify-between {
                            justify-content: space-between !important;
                        }
                        
                        [dir="rtl"] .items-center {
                            align-items: center !important;
                        }
                        
                        [dir="rtl"] .flex-1 {
                            flex: 1 1 0% !important;
                        }
                        
                        [dir="rtl"] .flex-shrink-0 {
                            flex-shrink: 0 !important;
                        }
                        
                        /* Force RTL for all text elements */
                        [dir="rtl"] h1, [dir="rtl"] h2, [dir="rtl"] h3, [dir="rtl"] h4, [dir="rtl"] h5, [dir="rtl"] h6,
                        [dir="rtl"] p, [dir="rtl"] span, [dir="rtl"] div, [dir="rtl"] label {
                            text-align: right !important;
                            direction: rtl !important;
                        }
                        
                        /* RTL for form elements */
                        [dir="rtl"] input, [dir="rtl"] textarea, [dir="rtl"] select {
                            text-align: right !important;
                            direction: rtl !important;
                        }
                    </style>

                    <!-- Modal body -->
                    <div class="bg-gray-50 dark:bg-gray-900 px-6 py-4 overflow-y-auto" style="max-height: calc(100vh - 180px);">
                        <div class="max-w-4xl mx-auto space-y-4" dir="{{ $previewLanguage === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ $previewLanguage }}">
                            <!-- Compact Form Header -->
                            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                                <h1 class="text-lg font-bold text-gray-900 dark:text-white">
                                    {{ !empty($formTitle[$previewLanguage]) ? $formTitle[$previewLanguage] : ($formTitle['en'] ?? __('Untitled Form')) }}
                                    <!-- Debug: {{ $previewLanguage }} -->
                                </h1>
                                @if(is_array($formDescription) && (!empty($formDescription[$previewLanguage]) || !empty($formDescription['en'])))
                                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                                        {{ !empty($formDescription[$previewLanguage]) ? $formDescription[$previewLanguage] : $formDescription['en'] }}
                                    </p>
                                @endif
                            </div>

                            <!-- Form Sections -->
                            @if(count($sections) > 0)
                                @foreach($sections as $sectionIndex => $section)
                                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700" style="{{ $previewLanguage === 'ar' ? 'direction: rtl;' : 'direction: ltr;' }}">
                                        <!-- Compact Section Header -->
                                        <div class="mb-3 pb-2 border-b border-gray-100 dark:border-gray-700">
                                            <div class="flex items-center justify-between {{ $previewLanguage === 'ar' ? 'rtl' : 'ltr' }}">
                                                <div class="flex items-center gap-2 flex-1 {{ $previewLanguage === 'ar' ? 'rtl' : 'ltr' }}">
                                                    <div class="w-6 h-6 bg-gray-900 dark:bg-white rounded flex items-center justify-center flex-shrink-0">
                                                        <span class="text-xs font-bold text-white dark:text-gray-900">{{ (int)$sectionIndex + 1 }}</span>
                                                    </div>
                                                    <h2 class="text-sm font-bold text-gray-900 dark:text-white" style="{{ $previewLanguage === 'ar' ? 'text-align: right;' : 'text-align: left;' }}">
                                                        {{ is_array($section['title'] ?? null) ? (!empty($section['title'][$previewLanguage]) ? $section['title'][$previewLanguage] : ($section['title']['en'] ?? __('Untitled Section'))) : __('Untitled Section') }}
                                                    </h2>
                                                </div>
                                                <div class="flex items-center gap-1.5 flex-shrink-0 {{ $previewLanguage === 'ar' ? 'rtl' : 'ltr' }}">
                                                    <span class="px-2 py-0.5 bg-yellow-100 dark:bg-yellow-900/30 rounded text-xs font-semibold text-yellow-700 dark:text-yellow-400">
                                                        Score: {{ $this->getSectionScore($sectionIndex) }}/100
                                                    </span>
                                                    <span class="px-2 py-0.5 bg-green-100 dark:bg-green-900/30 rounded text-xs font-semibold text-green-700 dark:text-green-400">
                                                        FW: {{ number_format((float)($section['weight'] ?? 0), 1) }}%
                                                        @if($section['weight_manually_set'] ?? false)
                                                            <x-filament::icon icon="heroicon-m-lock-closed" class="inline h-3 w-3 ml-0.5" />
                                                        @endif
                                                    </span>
                                                    @if(($section['deduction'] ?? 0) > 0)
                                                        <span class="px-2 py-0.5 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                                                            D: {{ number_format($section['deduction'] ?? 0, 1) }}%
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                            @if(is_array($section['description'] ?? null) && (!empty($section['description'][$previewLanguage]) || !empty($section['description']['en'])))
                                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 {{ $previewLanguage === 'ar' ? 'mr-8' : 'ml-8' }}" style="{{ $previewLanguage === 'ar' ? 'text-align: right;' : 'text-align: left;' }}">
                                                    {{ !empty($section['description'][$previewLanguage]) ? $section['description'][$previewLanguage] : $section['description']['en'] }}
                                                </p>
                                            @endif
                                        </div>

                                        <!-- Subsections -->
                                        @if(count($section['subsections'] ?? []) > 0)
                                            <div class="space-y-3">
                                                @foreach($section['subsections'] as $subsectionIndex => $subsection)
                                                    {{-- Simple Separator between subsections --}}
                                                    @if($subsectionIndex > 0)
                                                        <div class="border-t border-gray-200 dark:border-gray-700"></div>
                                                    @endif
                                                    
                                                    <div class="bg-gray-50 dark:bg-gray-900/50 rounded p-3 {{ $previewLanguage === 'ar' ? 'border-r-2' : 'border-l-2' }} border-gray-400 dark:border-gray-600" style="{{ $previewLanguage === 'ar' ? 'direction: rtl;' : 'direction: ltr;' }}">
                                                        <div class="mb-2">
                                                            <div class="flex items-center justify-between {{ $previewLanguage === 'ar' ? 'rtl' : 'ltr' }}">
                                                                <div class="flex items-center gap-2 flex-1 {{ $previewLanguage === 'ar' ? 'rtl' : 'ltr' }}">
                                                                    <div class="w-5 h-5 bg-gray-700 dark:bg-gray-300 rounded flex items-center justify-center flex-shrink-0">
                                                                        <span class="text-xs font-bold text-white dark:text-gray-900">{{ (int)$sectionIndex + 1 }}.{{ (int)$subsectionIndex + 1 }}</span>
                                                                    </div>
                                                                    <h3 class="text-xs font-bold text-gray-900 dark:text-white" style="{{ $previewLanguage === 'ar' ? 'text-align: right;' : 'text-align: left;' }}">
                                                                        {{ is_array($subsection['title'] ?? null) ? (!empty($subsection['title'][$previewLanguage]) ? $subsection['title'][$previewLanguage] : ($subsection['title']['en'] ?? __('Untitled Subsection'))) : __('Untitled Subsection') }}
                                                                    </h3>
                                                                </div>
                                                                <div class="flex items-center gap-1.5 flex-shrink-0 {{ $previewLanguage === 'ar' ? 'rtl' : 'ltr' }}">
                                                                    <span class="px-1.5 py-0.5 bg-yellow-100 dark:bg-yellow-900/30 rounded text-xs font-semibold text-yellow-700 dark:text-yellow-400">
                                                                        Score: {{ $this->getSubsectionScore($sectionIndex, $subsectionIndex) }}/100
                                                                    </span>
                                                                    <span class="px-1.5 py-0.5 bg-green-100 dark:bg-green-900/30 rounded text-xs font-semibold text-green-700 dark:text-green-400">
                                                                        FW: {{ number_format((float)($subsection['weight'] ?? 0), 1) }}%
                                                                        @if($subsection['weight_manually_set'] ?? false)
                                                                            <x-filament::icon icon="heroicon-m-lock-closed" class="inline h-3 w-3 ml-0.5" />
                                                                        @endif
                                                                    </span>
                                                                    @if(($subsection['deduction'] ?? 0) > 0)
                                                                        <span class="px-1.5 py-0.5 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                                                                            D: {{ number_format($subsection['deduction'] ?? 0, 1) }}%
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                            @if(is_array($subsection['description'] ?? null) && (!empty($subsection['description'][$previewLanguage]) || !empty($subsection['description']['en'])))
                                                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 {{ $previewLanguage === 'ar' ? 'mr-7' : 'ml-7' }}" style="{{ $previewLanguage === 'ar' ? 'text-align: right;' : 'text-align: left;' }}">
                                                                    {{ !empty($subsection['description'][$previewLanguage]) ? $subsection['description'][$previewLanguage] : $subsection['description']['en'] }}
                                                                </p>
                                                            @endif
                                                        </div>
                                                        
                                                        @if(count($subsection['fields'] ?? []) > 0)
                                                            <div class="space-y-2">
                                                                @foreach($subsection['fields'] as $fieldIndex => $field)
                                                                    @include('filament.resources.form-resource.pages.partials.field', [
                                                                        'field' => $field,
                                                                        'sectionIndex' => $sectionIndex,
                                                                        'fieldIndex' => $fieldIndex,
                                                                        'previewLanguage' => $previewLanguage
                                                                    ])
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        <!-- Section-level Fields -->
                                        @if(count($section['fields'] ?? []) > 0)
                                            <div class="space-y-2">
                                                @foreach($section['fields'] as $fieldIndex => $field)
                                                    @include('filament.resources.form-resource.pages.partials.field', [
                                                        'field' => $field,
                                                        'sectionIndex' => $sectionIndex,
                                                        'fieldIndex' => $fieldIndex,
                                                        'previewLanguage' => $previewLanguage
                                                    ])
                                                @endforeach
                                            </div>
                                        @elseif(count($section['subsections'] ?? []) === 0)
                                            {{-- Only show "no fields" message if there are also no subsections --}}
                                            <div class="text-center py-4 text-gray-500 dark:text-gray-400 text-xs">
                                                <p>{{ __('No fields in this section') }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center py-12">
                                    <svg class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-600 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="text-gray-600 dark:text-gray-400 font-medium">{{ __('No sections created yet') }}</p>
                                    <p class="text-gray-500 dark:text-gray-500 text-sm mt-1">{{ __('Add sections to build your report form') }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Subsection Edit Modal -->
    @if($showSubsectionModal && $editingSectionIndex !== null && $editingSubsectionIndex !== null)
        <div 
            class="fixed inset-0 z-50" 
            style="display: block; background-color: rgba(0, 0, 0, 0.5);"
            x-data="{ show: @entangle('showSubsectionModal') }"
            x-show="show"
            x-on:keydown.escape.window="show = false"
            x-effect="document.body.style.overflow = show ? 'hidden' : 'auto'"
        >
            <!-- Background overlay -->
            <div 
                class="fixed inset-0 bg-black bg-opacity-50" 
                wire:click="closeSubsectionModal"
                @click="show = false"
            ></div>
            
            <!-- Modal container -->
            <div class="flex min-h-full items-center justify-center" style="padding: 5px;">
                <!-- Modal panel -->
                <div 
                    class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 text-left shadow-xl transition-all w-full" 
                    style="max-width: 90vw; max-height: 90vh; width: 800px;"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                >
                    <!-- Modal header -->
                    <div class="bg-white dark:bg-gray-800 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">
                                {{ __('Edit Subsection') }}
                            </h3>
                            <button 
                                wire:click="closeSubsectionModal"
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                            >
                                <x-filament::icon icon="heroicon-o-x-mark" class="h-6 w-6" />
                            </button>
                        </div>
                    </div>

                    <!-- Modal body -->
                    <div class="bg-white dark:bg-gray-800 px-6 py-4 overflow-y-auto" style="max-height: calc(90vh - 120px);" x-data="{ activeSubsectionTab: '{{ $builderLanguage }}' }">
                        <form wire:submit.prevent="saveSubsectionChanges" class="space-y-6">
                            <div class="space-y-6">
                                <!-- Language tabs -->
                                <div class="border-b border-gray-200 dark:border-gray-700">
                                    <nav class="-mb-px flex space-x-8">
                                        @foreach(config('app.locales') as $locale => $language)
                                            <button 
                                                type="button"
                                                @click="activeSubsectionTab = '{{ $locale }}'"
                                                :class="activeSubsectionTab === '{{ $locale }}' 
                                                    ? 'border-primary-500 text-primary-600 dark:text-primary-400' 
                                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300'"
                                                class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200"
                                            >
                                                {{ $language }}
                                            </button>
                                        @endforeach
                                    </nav>
                                </div>

                                <!-- Form fields for each language -->
                                @foreach(config('app.locales') as $locale => $language)
                                    <div x-show="activeSubsectionTab === '{{ $locale }}'" class="space-y-4">
                                        <!-- Title -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                {{ __('Subsection Title') }} ({{ $language }})
                                                <span class="text-red-500">*</span>
                                            </label>
                                            <input 
                                                type="text"
                                                wire:model.live="editingSubsectionTitle.{{ $locale }}"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                placeholder="{{ __('Enter subsection title in') }} {{ $language }}..."
                                                required
                                            />
                                        </div>

                                        <!-- Description -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                {{ __('Subsection Description') }} ({{ $language }})
                                            </label>
                                            <textarea 
                                                wire:model.live="editingSubsectionDescription.{{ $locale }}"
                                                rows="3"
                                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                placeholder="{{ __('Enter subsection description in') }} {{ $language }}..."
                                            ></textarea>
                                        </div>
                                    </div>
                                @endforeach

                                <!-- Weight and Deduction -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                {{ __('Weight') }} (%)
                                            </span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                                ({{ __('Auto-distributed equally unless changed') }})
                                            </span>
                                        </label>
                                        <input 
                                            type="number"
                                            wire:model.live="editingSubsectionWeight"
                                            wire:change="updateSubsectionWeight({{ $editingSectionIndex }}, {{ $editingSubsectionIndex }}, $event.target.value)"
                                            min="0" 
                                            max="100" 
                                            step="0.1"
                                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                            required
                                        />
                                        
                                        <!-- Lock Weight Checkbox -->
                                        <div class="mt-3">
                                            <label class="flex items-center cursor-pointer">
                                                <input 
                                                    type="checkbox"
                                                    wire:model.live="editingSubsectionWeightManuallySet"
                                                    class="fi-checkbox-input rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:checked:border-primary-600 dark:checked:bg-primary-600"
                                                />
                                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300 flex items-center gap-1">
                                                    <x-filament::icon icon="heroicon-m-lock-closed" class="h-4 w-4" />
                                                    {{ __('Lock weight (prevent auto-distribution)') }}
                                                </span>
                                            </label>
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {{ __('When locked, this weight will stay fixed when other subsections are added or removed') }}
                                            </p>
                                        </div>
                                        
                                        <div class="mt-2 flex items-center justify-between text-sm">
                                            <span class="text-gray-500 dark:text-gray-400">
                                                {{ __('Total subsection weight') }}: {{ $this->getSubsectionTotalWeight($editingSectionIndex) }}%
                                            </span>
                                            @if(abs($this->getSubsectionTotalWeight($editingSectionIndex) - 100) > 0.01)
                                                <span class="text-amber-600 dark:text-amber-400 font-medium">
                                                    ⚠️ {{ __('Must equal exactly 100%') }}
                                                </span>
                                            @else
                                                <span class="text-green-600 dark:text-green-400 font-medium">
                                                    ✅ {{ __('Perfect distribution') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                {{ __('Deduction') }} (%)
                                            </span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                                ({{ __('Optional deduction from total weight') }})
                                            </span>
                                        </label>
                                        <input 
                                            type="number"
                                            wire:model.live="editingSubsectionDeduction"
                                            min="0" 
                                            max="{{ $this->getSubsectionWeight($editingSectionIndex, $editingSubsectionIndex) }}" 
                                            step="0.1"
                                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                        />
                                        <div class="mt-2 flex items-center justify-between text-sm">
                                            <span class="text-gray-500 dark:text-gray-400">
                                                {{ __('Maximum deduction') }}: {{ number_format($this->getSubsectionWeight($editingSectionIndex, $editingSubsectionIndex), 1) }}%
                                            </span>
                                        </div>
                                        
                                        <!-- Display as Individual Section -->
                                        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 border border-blue-200 dark:border-blue-800 mt-4">
                                            <label class="flex items-start space-x-3 cursor-pointer">
                                                <input 
                                                    type="checkbox" 
                                                    wire:model="editingSubsectionDisplayAsIndividual"
                                                    class="mt-1 rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700"
                                                />
                                                <div class="flex-1">
                                                    <div class="text-sm font-medium text-blue-900 dark:text-blue-100">
                                                        {{ __('Display as Individual Section') }}
                                                    </div>
                                                    <div class="text-xs text-blue-700 dark:text-blue-300 mt-1">
                                                        {{ __('When checked, this subsection will appear as a standalone section in the form submission view, separate from its parent section.') }}
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Modal footer -->
                    <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 flex justify-end space-x-3">
                        <x-filament::button 
                            wire:click="closeSubsectionModal"
                            color="gray"
                        >
                            {{ __('Cancel') }}
                        </x-filament::button>
                        <x-filament::button 
                            wire:click="updateSubsection({{ $editingSectionIndex }}, {{ $editingSubsectionIndex }})"
                            color="primary"
                        >
                            {{ __('Save Changes') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</x-filament-panels::page>
