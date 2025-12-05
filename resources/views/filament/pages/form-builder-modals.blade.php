<!-- Section Edit Modal -->
@if($showSectionModal && $editingSectionIndex !== null)
    <div 
        class="fixed inset-0 z-50" 
        style="display: block; background-color: rgba(0, 0, 0, 0.5);"
        x-data="{ show: @entangle('showSectionModal') }"
        x-show="show"
        x-on:keydown.escape.window="show = false"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-effect="document.body.style.overflow = show ? 'hidden' : 'auto'"
    >
        <!-- Background overlay -->
        <div 
            class="fixed inset-0 bg-black bg-opacity-50" 
            wire:click="closeSectionModal"
            @click="show = false"
        ></div>
        
        <!-- Modal container -->
        <div class="flex min-h-full items-center justify-center" style="padding-top: 5px; padding-bottom: 5px; padding-left: 5px; padding-right: 5px;">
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
                <div class="bg-white dark:bg-gray-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">
                            Edit Section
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
                <div class="bg-white dark:bg-gray-800 px-4 pb-4 sm:p-6 overflow-y-auto" style="max-height: calc(90vh - 120px);">
                    <form wire:submit.prevent="saveSection" class="space-y-6">
                        <div>
                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                    Section Title
                                </span>
                            </label>
                            <input 
                                type="text"
                                wire:model="sections.{{ $editingSectionIndex }}.title"
                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                placeholder="Enter section title..."
                                required
                            />
                        </div>
                        
                        <div>
                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                    Description
                                </span>
                            </label>
                            <textarea 
                                wire:model="sections.{{ $editingSectionIndex }}.description"
                                rows="3"
                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                placeholder="Enter section description..."
                            ></textarea>
                        </div>
                        
                        <div>
                            <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                    Weight (%)
                                </span>
                            </label>
                            <input 
                                type="number"
                                wire:model="sections.{{ $editingSectionIndex }}.weight"
                                min="0" 
                                max="100" 
                                step="0.1"
                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                required
                            />
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Total weight: {{ $this->getTotalWeight() }}%
                            </p>
                        </div>
                    </form>
                </div>

                <!-- Modal footer -->
                <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                    <x-filament::button 
                        wire:click="saveSection"
                        color="primary"
                        class="w-full sm:ml-3 sm:w-auto"
                    >
                        Save Changes
                    </x-filament::button>
                    <x-filament::button 
                        wire:click="closeSectionModal"
                        color="gray"
                        class="mt-3 w-full sm:mt-0 sm:w-auto"
                    >
                        Cancel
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
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-effect="document.body.style.overflow = show ? 'hidden' : 'auto'"
    >
        <!-- Background overlay -->
        <div 
            class="fixed inset-0 bg-black bg-opacity-50" 
            wire:click="closeFieldModal"
            @click="show = false"
        ></div>
        
        <!-- Modal container -->
        <div class="flex min-h-full items-center justify-center" style="padding-top: 5px; padding-bottom: 5px; padding-left: 5px; padding-right: 5px;">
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
                <div class="bg-white dark:bg-gray-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-white">
                            Edit Field
                        </h3>
                        <button 
                            wire:click="closeFieldModal"
                            @click="show = false"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                        >
                            <x-filament::icon icon="heroicon-o-x-mark" class="h-6 w-6" />
                        </button>
                    </div>
                </div>

                <!-- Modal body -->
                <div class="bg-white dark:bg-gray-800 px-4 pb-4 sm:p-6 overflow-y-auto" style="max-height: calc(90vh - 120px);">
                    <form wire:submit.prevent="saveField" class="space-y-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Basic Field Properties -->
                <div class="space-y-6">
                    <div>
                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                Field Label
                            </span>
                        </label>
                        <input 
                            type="text"
                            wire:model="sections.{{ $editingFieldSectionIndex }}.fields.{{ $editingFieldIndex }}.label"
                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                            placeholder="Enter field label..."
                            required
                        />
                    </div>
                    
                    <div>
                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                Field Type
                            </span>
                        </label>
                        <select 
                            wire:model="sections.{{ $editingFieldSectionIndex }}.fields.{{ $editingFieldIndex }}.type"
                            wire:change="handleFieldTypeChange({{ $editingFieldSectionIndex }}, {{ $editingFieldIndex }})"
                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                        >
                        @foreach($fieldTypes as $type => $fieldData)
                            <option value="{{ $type }}">{{ $fieldData['label'] ?? ucfirst($type) }}</option>
                        @endforeach
                        </select>
                    </div>
                    
                    <div>
                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                Helper Text
                            </span>
                        </label>
                        <textarea 
                            wire:model="sections.{{ $editingFieldSectionIndex }}.fields.{{ $editingFieldIndex }}.helper_text"
                            rows="2"
                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                            placeholder="Enter helper text..."
                        ></textarea>
                    </div>
                    
                    <div class="flex items-center gap-x-3">
                        <input 
                            type="checkbox" 
                            wire:model="sections.{{ $editingFieldSectionIndex }}.fields.{{ $editingFieldIndex }}.is_required"
                            class="fi-checkbox-input rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:checked:border-primary-600 dark:checked:bg-primary-600 dark:focus:ring-primary-600"
                        />
                        <label class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            Required field
                        </label>
                    </div>
                    
                    <div>
                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                Weight (%)
                            </span>
                        </label>
                        <input 
                            type="number"
                            wire:model="sections.{{ $editingFieldSectionIndex }}.fields.{{ $editingFieldIndex }}.weight"
                            min="0" 
                            max="100" 
                            step="0.1"
                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                            required
                        />
                    </div>
                </div>
                
                <!-- Field Options (for select/radio/checkbox) -->
                <div>
                    @if(isset($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex]['type']) && in_array($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex]['type'], ['select', 'radio', 'checkbox']))
                        <x-filament::section>
                            <x-slot name="heading">
                                <div class="flex items-center justify-between">
                                    <span>Field Options</span>
                                    <x-filament::button 
                                        wire:click="addFieldOption({{ $editingFieldSectionIndex }}, {{ $editingFieldIndex }})"
                                        icon="heroicon-o-plus"
                                        color="success"
                                        size="sm"
                                        type="button"
                                    >
                                        Add Option
                                    </x-filament::button>
                                </div>
                            </x-slot>
                            
                            <div class="space-y-3 max-h-64 overflow-y-auto">
                                @if(isset($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex]['options']))
                                    @foreach($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex]['options'] as $optIndex => $option)
                                        <div class="flex items-center space-x-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                            <div class="flex-1 grid grid-cols-2 gap-3">
                                                <input 
                                                    type="text"
                                                    wire:model="sections.{{ $editingFieldSectionIndex }}.fields.{{ $editingFieldIndex }}.options.{{ $optIndex }}.label"
                                                    placeholder="Option Label"
                                                    class="fi-input block w-full rounded-lg border-gray-300 text-sm shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                />
                                                <input 
                                                    type="text"
                                                    wire:model="sections.{{ $editingFieldSectionIndex }}.fields.{{ $editingFieldIndex }}.options.{{ $optIndex }}.value"
                                                    placeholder="Option Value"
                                                    class="fi-input block w-full rounded-lg border-gray-300 text-sm shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                                />
                                            </div>
                                            <x-filament::icon-button 
                                                wire:click="removeFieldOption({{ $editingFieldSectionIndex }}, {{ $editingFieldIndex }}, {{ $optIndex }})"
                                                icon="heroicon-o-trash"
                                                color="danger"
                                                size="sm"
                                            />
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            
                            @if(!isset($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex]['options']) || count($sections[$editingFieldSectionIndex]['fields'][$editingFieldIndex]['options']) === 0)
                                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                                    <x-filament::icon 
                                        icon="heroicon-o-plus" 
                                        class="h-12 w-12 mx-auto mb-4 opacity-50"
                                    />
                                    <p class="text-sm">No options yet. Click "Add Option" to create one.</p>
                                </div>
                            @endif
                        </x-filament::section>
                    @endif
                </div>
            </div>
                    </form>
                </div>

                <!-- Modal footer -->
                <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                    <x-filament::button 
                        wire:click="saveField"
                        color="primary"
                        class="w-full sm:ml-3 sm:w-auto"
                    >
                        Save Changes
                    </x-filament::button>
                    <x-filament::button 
                        wire:click="closeFieldModal"
                        color="gray"
                        class="mt-3 w-full sm:mt-0 sm:w-auto"
                    >
                        Cancel
                    </x-filament::button>
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Preview Modal -->
@if($showPreviewModal)
    <x-filament::modal 
        id="preview-modal"
        wire:model="showPreviewModal"
        width="4xl"
    >
        <x-slot name="heading">
            Form Preview
        </x-slot>

        <div class="space-y-6">
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-6">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">{{ $formTitle }}</h2>
                @if($formDescription)
                    <p class="text-gray-600 dark:text-gray-400 mb-6">{{ $formDescription }}</p>
                @endif
                
                @if(count($sections) === 0)
                    <div class="text-center py-12 text-gray-500 dark:text-gray-400">
                        <x-filament::icon 
                            icon="heroicon-o-document-plus" 
                            class="h-16 w-16 mx-auto mb-4 opacity-50"
                        />
                        <p class="text-lg">No sections to preview</p>
                        <p class="text-sm">Add sections and fields to see the preview</p>
                    </div>
                @else
                    @foreach($sections as $section)
                        <div class="mb-8">
                            <h3 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">{{ $section['title'] ?? 'Untitled Section' }}</h3>
                            @if($section['description'] ?? null)
                                <p class="text-gray-600 dark:text-gray-400 mb-4">{{ $section['description'] }}</p>
                            @endif
                            
                            <div class="space-y-4">
                                @foreach($section['fields'] ?? [] as $field)
                                    <div>
                                        <label class="fi-fo-field-wrp-label inline-flex items-center gap-x-3">
                                            <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                                {{ $field['label'] ?? 'Untitled Field' }}{{ ($field['is_required'] ?? false) ? ' *' : '' }}
                                            </span>
                                        </label>
                                        @if($field['helper_text'] ?? null)
                                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">{{ $field['helper_text'] }}</p>
                                        @endif
                                        <input 
                                            type="{{ $field['type'] }}"
                                            class="fi-input block w-full rounded-lg border-gray-300 shadow-sm transition duration-75 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-primary-600"
                                            disabled
                                        />
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        <x-slot name="footerActions">
            <x-filament::button 
                wire:click="closePreviewModal"
                color="gray"
            >
                Close Preview
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
@endif