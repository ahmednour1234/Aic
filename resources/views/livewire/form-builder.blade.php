<div class="form-builder-wrapper h-screen flex flex-col overflow-hidden">
<script>
console.log('FormBuilder component loaded');
alert('FormBuilder component is loading');
</script>
<div class="flex gap-6 flex-1 overflow-hidden">
    <!-- Left Sidebar - Field Palette -->
    <div class="w-64 flex-shrink-0 overflow-y-auto">
            <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Field Types
                </h3>
                <div class="space-y-2">
                    @foreach($fieldTypes as $type => $label)
                        <div 
                            class="field-palette-item p-3 bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg cursor-grab hover:border-blue-400 hover:shadow-md transition-all flex items-center gap-3"
                            draggable="true"
                            data-field-type="{{ $type }}"
                            @dragstart="e => e.dataTransfer.setData('text/plain', '{{ $type }}')"
                        >
                            <div class="text-2xl">
                                @if($type === 'text')
                                    📝
                                @elseif($type === 'textarea')
                                    📄
                                @elseif($type === 'email')
                                    ✉️
                                @elseif($type === 'tel')
                                    📞
                                @elseif($type === 'number')
                                    🔢
                                @elseif($type === 'date')
                                    📅
                                @elseif($type === 'select')
                                    📋
                                @elseif($type === 'radio')
                                    🔘
                                @elseif($type === 'checkbox')
                                    ☑️
                                @endif
                            </div>
                            <div class="flex-1">
                                <div class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 min-w-0 overflow-y-auto p-4">
        <!-- Header with Form Title/Description -->
        <div class="form-header mb-6 p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Form Title</label>
                    <input 
                        type="text" 
                        wire:model.live="formTitle" 
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                        placeholder="Enter form title"
                    />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Form Description</label>
                    <textarea 
                        wire:model.live="formDescription" 
                        rows="2"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                        placeholder="Enter form description"
                    ></textarea>
                </div>
            </div>
        </div>
    
    <!-- Sections Weight Summary -->
    <div class="weight-summary-card mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 border-2 border-blue-200 dark:border-blue-800 rounded-lg">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-lg font-semibold text-blue-900 dark:text-blue-100">Section Weight Summary</h3>
            <span class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $this->totalSectionWeight }}%</span>
        </div>
        <div class="weight-bar">
            <div class="filled" style="width: {{ $this->totalSectionWeight }}%">
                {{ $this->totalSectionWeight }}%
            </div>
            <div class="remaining" style="width: {{ 100 - $this->totalSectionWeight }}%"></div>
        </div>
        @if($this->totalSectionWeight != 100)
            <p class="text-sm text-amber-600 dark:text-amber-400 mt-2">
                ⚠️ Section weights should total 100%. Current: {{ $this->totalSectionWeight }}%
            </p>
        @endif
    </div>

    <!-- Sections Container (Sortable) -->
    <div x-data="{
        init() {
            this.initSortable();
        },
        initSortable() {
            // Wait for SortableJS to be available
            const checkSortable = () => {
                if (typeof Sortable !== 'undefined') {
                    new Sortable(this.$el, {
                        handle: '.drag-handle',
                        animation: 150,
                        onEnd: (evt) => {
                            const newOrder = Array.from(this.$el.children).map((el) => {
                                return parseInt(el.dataset.sectionIndex);
                            });
                            $wire.updateSectionOrder(newOrder);
                        }
                    });
                } else {
                    setTimeout(checkSortable, 100);
                }
            };
            checkSortable();
        }
    }" class="sections-container space-y-4">
        @foreach($sections as $index => $section)
            <div class="section-card" data-section-index="{{ $index }}">
                <!-- Section Header -->
                <div class="section-header flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center space-x-3">
                        <div class="drag-handle cursor-grab text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M7 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM7 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM7 14a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM13 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM13 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM13 14a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $section['title'] }}</h3>
                            @if($section['description'])
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $section['description'] }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center space-x-3">
                        <div class="flex items-center space-x-2">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Weight:</label>
                            <input 
                                type="number" 
                                wire:model.live="sections.{{ $index }}.weight" 
                                min="0" 
                                max="100" 
                                class="w-20 px-2 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                            />
                            <span class="text-sm text-gray-500">%</span>
                        </div>
                        <button 
                            wire:click="editSection({{ $index }})" 
                            class="px-3 py-1 text-sm bg-blue-600 text-white rounded hover:bg-blue-700 focus:ring-2 focus:ring-blue-500"
                        >
                            Edit
                        </button>
                        <button 
                            wire:click="removeSection({{ $index }})" 
                            class="px-3 py-1 text-sm bg-red-600 text-white rounded hover:bg-red-700 focus:ring-2 focus:ring-red-500"
                        >
                            Delete
                        </button>
                    </div>
                </div>
                
                <!-- Fields Container (Sortable + Drop Zone) -->
                <div x-data="{
                    init() {
                        this.initSortable();
                        this.initDropZone();
                    },
                    initSortable() {
                        // Wait for SortableJS to be available
                        const checkSortable = () => {
                            if (typeof Sortable !== 'undefined') {
                                new Sortable(this.$el, {
                                    handle: '.drag-handle',
                                    animation: 150,
                                    group: {
                                        name: 'fields',
                                        pull: true,
                                        put: true
                                    },
                                    onEnd: (evt) => {
                                        const sectionIndex = parseInt(evt.from.closest('[data-section-index]').dataset.sectionIndex);
                                        const newOrder = Array.from(evt.from.children)
                                            .filter(el => el.dataset.fieldIndex)
                                            .map((el) => {
                                                return parseInt(el.dataset.fieldIndex);
                                            });
                                        $wire.updateFieldOrder(sectionIndex, newOrder);
                                    }
                                });
                            } else {
                                setTimeout(checkSortable, 100);
                            }
                        };
                        checkSortable();
                    },
                    initDropZone() {
                        this.$el.addEventListener('dragover', (e) => {
                            e.preventDefault();
                            this.$el.classList.add('drag-over');
                        });
                        
                        this.$el.addEventListener('dragleave', (e) => {
                            this.$el.classList.remove('drag-over');
                        });
                        
                        this.$el.addEventListener('drop', (e) => {
                            e.preventDefault();
                            this.$el.classList.remove('drag-over');
                            
                            const fieldType = e.dataTransfer.getData('text/plain');
                            if (fieldType) {
                                const sectionIndex = parseInt(this.$el.closest('[data-section-index]').dataset.sectionIndex);
                                $wire.addFieldFromPalette(sectionIndex, fieldType);
                            }
                        });
                    }
                }" class="fields-container p-4 space-y-2 min-h-[100px] border-2 border-dashed border-gray-200 dark:border-gray-600 rounded-lg transition-colors">
                    @foreach($section['fields'] as $fIndex => $field)
                        <div class="field-card" data-field-index="{{ $fIndex }}">
                            <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-600 shadow-sm">
                                <!-- Field Header -->
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center space-x-3">
                                        <div class="drag-handle cursor-grab text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M7 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM7 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM7 14a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM13 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM13 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM13 14a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"></path>
                                            </svg>
                                        </div>
                                        <span class="field-type-badge">{{ $fieldTypes[$field['type']] ?? $field['type'] }}</span>
                                        <span class="font-medium text-gray-900 dark:text-white">{{ $field['label'] }}</span>
                                        @if($field['is_required'])
                                            <span class="text-red-500 text-xs">*</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm text-gray-500">{{ number_format($field['weight'], 1) }}%</span>
                                        <button 
                                            wire:click="editField({{ $index }}, {{ $fIndex }})" 
                                            class="px-2 py-1 text-xs bg-blue-600 text-white rounded hover:bg-blue-700"
                                        >
                                            Edit
                                        </button>
                                        <button 
                                            wire:click="removeField({{ $index }}, {{ $fIndex }})" 
                                            class="px-2 py-1 text-xs bg-red-600 text-white rounded hover:bg-red-700"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Field Preview -->
                                <div class="field-preview">
                                    @if($field['type'] === 'text' || $field['type'] === 'email' || $field['type'] === 'tel' || $field['type'] === 'number')
                                        <input 
                                            type="{{ $field['type'] }}" 
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white" 
                                            placeholder="{{ $field['helper_text'] ?: 'Enter ' . strtolower($field['label']) }}"
                                            disabled
                                        >
                                    @elseif($field['type'] === 'textarea')
                                        <textarea 
                                            rows="3"
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white" 
                                            placeholder="{{ $field['helper_text'] ?: 'Enter ' . strtolower($field['label']) }}"
                                            disabled
                                        ></textarea>
                                    @elseif($field['type'] === 'date')
                                        <input 
                                            type="date" 
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white"
                                            disabled
                                        >
                                    @elseif($field['type'] === 'select')
                                        <select class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white" disabled>
                                            <option>Select an option...</option>
                                            @foreach($field['options'] as $option)
                                                <option>{{ $option['label'] }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($field['type'] === 'radio')
                                        <div class="space-y-2">
                                            @foreach($field['options'] as $option)
                                                <label class="flex items-center">
                                                    <input type="radio" class="mr-2" disabled>
                                                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $option['label'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif($field['type'] === 'checkbox')
                                        <div class="space-y-2">
                                            @foreach($field['options'] as $option)
                                                <label class="flex items-center">
                                                    <input type="checkbox" class="mr-2" disabled>
                                                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $option['label'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                    
                                    @if($field['helper_text'])
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">{{ $field['helper_text'] }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                    
                    <!-- Drop Zone Placeholder -->
                    @if(count($section['fields']) === 0)
                        <div class="text-center text-gray-500 dark:text-gray-400 py-8">
                            <div class="text-4xl mb-2">📝</div>
                            <p class="text-sm">Drag field types here from the palette above</p>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    
    <!-- Add Section Button -->
    <div class="mt-6">
        <button 
            wire:click="addSection()" 
            class="w-full p-4 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg text-gray-600 dark:text-gray-400 hover:border-blue-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
        >
            + Add New Section
        </button>
    </div>
    
    
    <!-- Test and Preview Buttons -->
    <div class="mt-6 flex justify-between">
        <button 
            wire:click="testButton()" 
            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 focus:ring-2 focus:ring-red-500 font-medium"
        >
            Test Livewire
        </button>
        <button 
            wire:click="showPreview()" 
            class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 focus:ring-2 focus:ring-green-500 font-medium"
        >
            Preview Form
        </button>
    </div>
    </div>
    <!-- End Main Content Area -->
</div>
<!-- End Flex Wrapper -->

<!-- Section Edit Modal -->
<x-filament::modal wire:model.live="showSectionModal" width="lg">
    <x-slot name="heading">
        {{ $editingSection !== null ? 'Edit Section' : 'Add New Section' }}
    </x-slot>
    
    <div class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Section Title</label>
            <input 
                type="text" 
                wire:model="sectionForm.title" 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                placeholder="Enter section title"
            />
            @error('sectionForm.title') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
            <textarea 
                wire:model="sectionForm.description" 
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                placeholder="Enter section description"
            ></textarea>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Weight (%)</label>
            <input 
                type="number" 
                wire:model="sectionForm.weight" 
                min="0" 
                max="100" 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
            />
            @error('sectionForm.weight') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
        </div>
    </div>
    
    <x-slot name="footerActions">
        <x-filament::button wire:click="closeSectionModal" color="gray">
            Cancel
        </x-filament::button>
        <x-filament::button wire:click="saveSection" color="primary">
            {{ $editingSection !== null ? 'Update' : 'Create' }} Section
        </x-filament::button>
    </x-slot>
</x-filament::modal>

<!-- Field Edit Modal -->
<x-filament::modal wire:model.live="showFieldModal" width="2xl">
    <x-slot name="heading">
        {{ $editingField !== null ? 'Edit Field' : 'Add New Field' }}
    </x-slot>
    
    <div class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Field Label</label>
                <input 
                    type="text" 
                    wire:model="fieldForm.label" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                    placeholder="Enter field label"
                />
                @error('fieldForm.label') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Field Type</label>
                <select 
                    wire:model="fieldForm.type" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                >
                    @foreach($fieldTypes as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('fieldForm.type') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Helper Text</label>
            <textarea 
                wire:model="fieldForm.helper_text" 
                rows="2"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                placeholder="Enter helper text"
            ></textarea>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex items-center">
                <input 
                    type="checkbox" 
                    wire:model="fieldForm.is_required" 
                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                />
                <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Required field</label>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Weight (%)</label>
                <input 
                    type="number" 
                    wire:model="fieldForm.weight" 
                    min="0" 
                    max="100" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                />
                @error('fieldForm.weight') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>
        </div>
        
        <!-- Options for select/radio/checkbox -->
        @if(in_array($fieldForm['type'], ['select', 'radio', 'checkbox']))
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Options</label>
                <div class="space-y-2">
                    @foreach($fieldForm['options'] as $optionIndex => $option)
                        <div class="flex items-center space-x-2">
                            <input 
                                type="text" 
                                wire:model="fieldForm.options.{{ $optionIndex }}.label" 
                                placeholder="Option label"
                                class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                            />
                            <input 
                                type="text" 
                                wire:model="fieldForm.options.{{ $optionIndex }}.value" 
                                placeholder="Option value"
                                class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                            />
                            <button 
                                type="button" 
                                wire:click="removeOption({{ $optionIndex }})" 
                                class="px-2 py-1 text-red-600 hover:text-red-800"
                            >
                                Remove
                            </button>
                        </div>
                    @endforeach
                    <button 
                        type="button" 
                        wire:click="addOption" 
                        class="px-3 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700"
                    >
                        + Add Option
                    </button>
                </div>
            </div>
        @endif
    </div>
    
    <x-slot name="footerActions">
        <x-filament::button wire:click="closeFieldModal" color="gray">
            Cancel
        </x-filament::button>
        <x-filament::button wire:click="saveField" color="primary">
            {{ $editingField !== null ? 'Update' : 'Create' }} Field
        </x-filament::button>
    </x-slot>
</x-filament::modal>

<!-- Preview Modal -->
<x-filament::modal wire:model.live="showPreviewModal" width="4xl">
    <x-slot name="heading">
        Form Preview
    </x-slot>
    
    <div class="space-y-6">
        <div class="text-center">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $formTitle }}</h2>
            @if($formDescription)
                <p class="text-gray-600 dark:text-gray-400 mt-2">{{ $formDescription }}</p>
            @endif
        </div>
        
        @foreach($sections as $section)
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">{{ $section['title'] }}</h3>
                @if($section['description'])
                    <p class="text-gray-600 dark:text-gray-400 mb-4">{{ $section['description'] }}</p>
                @endif
                
                <div class="space-y-4">
                    @foreach($section['fields'] as $field)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                {{ $field['label'] }}
                                @if($field['is_required'])
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>
                            @if($field['helper_text'])
                                <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">{{ $field['helper_text'] }}</p>
                            @endif
                            
                            @if($field['type'] === 'text' || $field['type'] === 'email' || $field['type'] === 'tel' || $field['type'] === 'number')
                                <input 
                                    type="{{ $field['type'] }}" 
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    placeholder="Enter {{ strtolower($field['label']) }}"
                                />
                            @elseif($field['type'] === 'textarea')
                                <textarea 
                                    rows="3"
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                    placeholder="Enter {{ strtolower($field['label']) }}"
                                ></textarea>
                            @elseif($field['type'] === 'date')
                                <input 
                                    type="date" 
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                />
                            @elseif($field['type'] === 'select')
                                <select class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white">
                                    <option value="">Select an option</option>
                                    @foreach($field['options'] as $option)
                                        <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            @elseif($field['type'] === 'radio')
                                <div class="space-y-2">
                                    @foreach($field['options'] as $option)
                                        <label class="flex items-center">
                                            <input type="radio" name="field_{{ $field['id'] }}" value="{{ $option['value'] }}" class="mr-2">
                                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ $option['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif($field['type'] === 'checkbox')
                                <div class="space-y-2">
                                    @foreach($field['options'] as $option)
                                        <label class="flex items-center">
                                            <input type="checkbox" name="field_{{ $field['id'] }}[]" value="{{ $option['value'] }}" class="mr-2">
                                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ $option['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    
    <x-slot name="footerActions">
        <x-filament::button wire:click="closePreview" color="gray">
            Close
        </x-filament::button>
    </x-slot>
</x-filament::modal>

</div>
<!-- End Form Builder Wrapper -->