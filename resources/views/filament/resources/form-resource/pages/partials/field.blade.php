@php
    $defaultLanguage = config('app.locale', 'en');
    $previewLang = $previewLanguage ?? $defaultLanguage;
    $fieldType = $field['type'] ?? null;
    $fieldLabel = $field['label'] ?? '';
    $fieldLabelText = is_array($fieldLabel) ? ($fieldLabel[$previewLang] ?? $fieldLabel[$defaultLanguage] ?? '') : $fieldLabel;
@endphp

@if($fieldType === 'title')
    {{-- Title Field - Section Divider --}}
    <div class="py-2" style="{{ ($field['color'] ?? null) ? 'border-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 3px solid ' . $field['color'] . '; padding-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 8px; background-color: ' . $field['color'] . '10;' : '' }}">
        <h4 class="text-sm font-bold text-gray-900 dark:text-white border-b-2 border-gray-900 dark:border-white pb-1">
            {{ $fieldLabelText }}
        </h4>
        @if(!empty($field['helper_text']))
            <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                {{ is_array($field['helper_text']) ? ($field['helper_text'][$previewLang] ?? $field['helper_text'][$defaultLanguage] ?? '') : $field['helper_text'] }}
            </p>
        @endif
    </div>

@elseif($fieldType === 'subtitle')
    {{-- Subtitle Field - Sub Divider (no helper text) --}}
    <div class="py-1.5" style="{{ ($field['color'] ?? null) ? 'border-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 3px solid ' . $field['color'] . '; padding-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 8px; background-color: ' . $field['color'] . '10;' : '' }}">
        <h5 class="text-xs font-semibold text-gray-700 dark:text-gray-300 border-b border-gray-400 dark:border-gray-600 pb-0.5">
            {{ $fieldLabelText }}
        </h5>
    </div>

@elseif($fieldType === 'boolean' || $fieldType === 'number-range')
    {{-- Compact Boolean and Number Range --}}
    <div class="bg-white dark:bg-gray-800 rounded p-3 border border-gray-200 dark:border-gray-700" style="{{ ($field['color'] ?? null) ? 'border-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 3px solid ' . $field['color'] . '; padding-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 8px; background-color: ' . $field['color'] . '10;' : '' }}">
        <!-- Single container with label (75%) and controls (25%) -->
        <div class="flex items-start gap-3 mb-2 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
            <!-- Label section - 75% width -->
            <div class="flex-1 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}" style="width: 75%; {{ $previewLang === 'ar' ? 'text-align: right;' : 'text-align: left;' }}">
                <label class="text-xs font-semibold text-gray-900 dark:text-white">
                    {{ $fieldLabelText }}
                    @if($field['is_required'] ?? false)
                        <span class="text-red-600">*</span>
                    @endif
                </label>
            </div>

            <!-- Controls section - 25% width, always justified to end -->
            <div class="flex-shrink-0 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}" style="width: 25%; display: flex; flex-direction: column; align-items: {{ $previewLang === 'ar' ? 'flex-start' : 'flex-end' }};">
                <!-- FW + Deduction on one line -->
                <div class="flex items-center gap-1.5 mb-2 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
                    <span class="px-1.5 py-0.5 bg-green-100 dark:bg-green-900/30 rounded text-xs font-semibold text-green-700 dark:text-green-400">
                        FW: {{ number_format((float)($field['weight'] ?? 0), 2) }}%
                    </span>
                    @if(($field['deduction'] ?? 0) > 0)
                        <span class="px-1.5 py-0.5 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                            D: {{ number_format((float)($field['deduction'] ?? 0), 1) }}%
                        </span>
                    @endif
                </div>
                <!-- Input field below FW indicators -->
                @if($fieldType === 'boolean')
                    {{-- Compact Boolean Toggle --}}
                    <div class="grid grid-cols-2 gap-1" x-data="{ selected: 'yes' }">
                        <button type="button"
                                @click="selected = 'yes'"
                                :class="selected === 'yes' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300'"
                                class="px-3 py-1 rounded text-xs font-medium transition-colors">
                            {{ __('Yes') }}
                        </button>
                        <button type="button"
                                @click="selected = 'no'"
                                :class="selected === 'no' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300'"
                                class="px-3 py-1 rounded text-xs font-medium transition-colors">
                            {{ __('No') }}
                        </button>
                    </div>
                @elseif($fieldType === 'number-range')
                    {{-- Compact Number Input with Validation --}}
                    @php
                        $fieldMin = isset($field['min']) && $field['min'] !== '' ? $field['min'] : 0;
                        $fieldMax = isset($field['max']) && $field['max'] !== '' ? $field['max'] : 100;
                        $fieldStep = isset($field['step']) && $field['step'] !== '' ? $field['step'] : 1;
                        // Default value should be the max value - ignore the stored value field, always use max
                        $fieldValue = $fieldMax;
                    @endphp
                    <div x-data="{
                        value: {{ $fieldValue }},
                        min: {{ $fieldMin }},
                        max: {{ $fieldMax }},
                        step: {{ $fieldStep }},
                        validateValue() {
                            if (this.value < this.min) this.value = this.min;
                            if (this.value > this.max) this.value = this.max;
                        }
                    }" class="w-24">
                        <input type="number"
                               x-model.number="value"
                               @input="validateValue()"
                               @change="validateValue()"
                               :min="min"
                               :max="max"
                               :step="step"
                               class="w-full px-2 py-1 text-center text-sm font-bold border border-gray-300 dark:border-gray-600 rounded focus:ring-1 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="0" />
                    </div>
                @endif
            </div>
        </div>
        @if(!empty($field['helper_text']))
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                {{ is_array($field['helper_text']) ? ($field['helper_text'][$previewLang] ?? $field['helper_text'][$defaultLanguage] ?? '') : $field['helper_text'] }}
            </p>
        @endif
    </div>

@elseif($fieldType === 'checklist')
    {{-- Compact Checklist --}}
    <div class="bg-white dark:bg-gray-800 rounded p-3 border border-gray-200 dark:border-gray-700" style="{{ ($field['color'] ?? null) ? 'border-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 3px solid ' . $field['color'] . '; padding-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 8px; background-color: ' . $field['color'] . '10;' : '' }}">
        <!-- Single container with label (75%) and controls (25%) -->
        <div class="flex items-start gap-3 mb-2 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
            <!-- Label section - 75% width -->
            <div class="flex-1 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}" style="width: 75%; {{ $previewLang === 'ar' ? 'text-align: right;' : 'text-align: left;' }}">
                <label class="text-xs font-semibold text-gray-900 dark:text-white {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
                    {{ $fieldLabelText }}
                    @if($field['is_required'] ?? false)
                        <span class="text-red-600">*</span>
                    @endif
                </label>
            </div>

            <!-- Controls section - 25% width, always justified to end -->
            <div class="flex-shrink-0 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}" style="width: 25%; display: flex; flex-direction: column; align-items: {{ $previewLang === 'ar' ? 'flex-start' : 'flex-end' }};">
                <!-- FW + Deduction on one line -->
                <div class="flex items-center gap-1.5 mb-2 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
                    <span class="px-1.5 py-0.5 bg-green-100 dark:bg-green-900/30 rounded text-xs font-semibold text-green-700 dark:text-green-400">
                        FW: {{ number_format((float)($field['weight'] ?? 0), 2) }}%
                    </span>
                    @if(($field['deduction'] ?? 0) > 0)
                        <span class="px-1.5 py-0.5 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                            D: {{ number_format((float)($field['deduction'] ?? 0), 1) }}%
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-1.5">
            @foreach($field['options'] ?? [] as $optionIndex => $option)
                <label class="flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors has-[:checked]:bg-blue-50 has-[:checked]:border-blue-300 dark:has-[:checked]:bg-blue-900/20 dark:has-[:checked]:border-blue-700">
                    <input type="checkbox"
                           name="field_{{ $sectionIndex ?? 0 }}_{{ $fieldIndex ?? 0 }}[]"
                           value="{{ is_array($option['label']) ? ($option['label'][$previewLang] ?? $option['label'][$defaultLanguage] ?? '') : $option['label'] }}"
                           checked
                           class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 flex-shrink-0" />

                    <div class="flex-1 min-w-0">
                        <span class="text-xs font-medium text-gray-900 dark:text-white">
                            {{ is_array($option['label']) ? ($option['label'][$previewLang] ?? $option['label'][$defaultLanguage] ?? '') : $option['label'] }}
                        </span>
                    </div>

                    <svg class="h-4 w-4 text-green-600 opacity-0 has-[:checked]:opacity-100 transition-opacity flex-shrink-0"
                         fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </label>
            @endforeach
        </div>

        @if(!empty($field['helper_text']))
            <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                {{ is_array($field['helper_text']) ? ($field['helper_text'][$previewLang] ?? $field['helper_text'][$defaultLanguage] ?? '') : $field['helper_text'] }}
            </p>
        @endif
    </div>

@else
    {{-- Default Field Type (text, number, date, etc.) --}}
    <div class="bg-white dark:bg-gray-800 rounded p-3 border border-gray-200 dark:border-gray-700" style="{{ ($field['color'] ?? null) ? 'border-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 3px solid ' . $field['color'] . '; padding-' . ($previewLang === 'ar' ? 'right' : 'left') . ': 8px; background-color: ' . $field['color'] . '10;' : '' }}">
        <!-- Single container with label (75%) and controls (25%) -->
        <div class="flex items-start gap-3 mb-2 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
            <!-- Label section - 75% width -->
            <div class="flex-1 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}" style="width: 75%; {{ $previewLang === 'ar' ? 'text-align: right;' : 'text-align: left;' }}">
                <label class="text-xs font-semibold text-gray-900 dark:text-white {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
                    {{ $fieldLabelText }}
                    @if($field['is_required'] ?? false)
                        <span class="text-red-600">*</span>
                    @endif
                </label>
            </div>

            <!-- Controls section - 25% width, always justified to end -->
            <div class="flex-shrink-0 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}" style="width: 25%; display: flex; flex-direction: column; align-items: {{ $previewLang === 'ar' ? 'flex-start' : 'flex-end' }};">
                <!-- FW + Deduction on one line -->
                <div class="flex items-center gap-1.5 mb-2 {{ $previewLang === 'ar' ? 'rtl' : 'ltr' }}">
                    <span class="px-1.5 py-0.5 bg-green-100 dark:bg-green-900/30 rounded text-xs font-semibold text-green-700 dark:text-green-400">
                        FW: {{ number_format((float)($field['weight'] ?? 0), 2) }}%
                    </span>
                    @if(($field['deduction'] ?? 0) > 0)
                        <span class="px-1.5 py-0.5 bg-red-100 dark:bg-red-900/30 rounded text-xs font-semibold text-red-700 dark:text-red-400">
                            D: {{ number_format((float)($field['deduction'] ?? 0), 1) }}%
                        </span>
                    @endif
                </div>

                <!-- Input field below FW indicators -->
                <input type="text"
                       name="field_{{ $sectionIndex ?? 0 }}_{{ $fieldIndex ?? 0 }}"
                       value="Sample input value"
                       class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:focus:ring-blue-400 dark:focus:border-blue-400"
                       readonly />
            </div>
        </div>

        @if(!empty($field['helper_text']))
            <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                {{ is_array($field['helper_text']) ? ($field['helper_text'][$previewLang] ?? $field['helper_text'][$defaultLanguage] ?? '') : $field['helper_text'] }}
            </p>
        @endif
    </div>
@endif
