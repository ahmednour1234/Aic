@php use Carbon\Carbon; @endphp
        
@push('styles')
        <style>
            /* RTL Support for Arabic - More specific selectors */
            [dir="rtl"] * {
                direction: rtl !important;
            }
            
            [dir="rtl"] .text-left {
                text-align: right !important;
            }
            
            [dir="rtl"] .text-right {
                text-align: right !important;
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
@endpush

<x-filament-panels::page>
    <div class="my-3" dir="ltr">
        <div class="content-wrapper">
            <!-- Language Switcher (if multiple languages) -->
            @if($this->hasMultipleLanguages())
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 mb-6">
            <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('Language') }}</h3>
                        <div class="flex items-center gap-2">
                                @foreach($this->availableLanguages as $langCode => $langName)
                                    <button type="button"
                                            wire:click="switchLanguage('{{ $langCode }}')"
                                            class="px-3 py-2 text-sm font-medium rounded-md transition-colors {{ $selectedLanguage === $langCode ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600' }}">
                                        {{ $langName }}
                                    </button>
                                @endforeach
    </div>
                        </div>
                </div>
            @endif

            <!-- Client Information Card -->
            @php
                // Determine language for RTL support
                $formLanguages = $record->form->languages ?? [];
                $enabledLanguages = [];
                foreach ($formLanguages as $langCode => $enabled) {
                    if ($enabled) {
                        $enabledLanguages[] = $langCode;
                    }
                }
                $displayLanguage = (count($enabledLanguages) === 1) ? $enabledLanguages[0] : app()->getLocale();
                $isRTL = $displayLanguage === 'ar';
            @endphp
            <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg shadow p-6 border border-gray-200 dark:border-gray-700" dir="{{ $isRTL ? 'rtl' : 'ltr' }}">
                <div class="mb-4 pb-3 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ __('Client Information') }}
                    </h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Client Name') }}
                        </div>
                        <div class="text-base text-gray-900 dark:text-white">
                            {{ $record->client->name ?? 'N/A' }}
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Visit Type') }}
                        </div>
                        <div class="text-base text-gray-900 dark:text-white">
                            {{ $record->form ? $record->form->getLocalizedTitle() : 'N/A' }}
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Inspector') }}
                        </div>
                        <div class="text-base text-gray-900 dark:text-white">
                            {{ $record->admin ? ($record->admin->first_name . ' ' . $record->admin->last_name) : 'N/A' }}
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Visit Date') }}
                        </div>
                        <div class="text-base text-gray-900 dark:text-white">
                            {{ $record->check_in ? $record->check_in->format('Y-m-d') : 'N/A' }}
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Branch') }}
                        </div>
                        <div class="text-base text-gray-900 dark:text-white">
                            {{ $record->branch->name ?? 'N/A' }}
                        </div>
                    </div>
                    @php
                        $totalScore = $record->formSubmission->total_score ?? $this->calculatedScore ?? null;
                        $scoreColorClass = '';
                        if ($totalScore !== null) {
                            if ($totalScore >= 95) {
                                $scoreColorClass = 'bg-gray-500 dark:bg-gray-600 text-white';
                            } elseif ($totalScore >= 90) {
                                $scoreColorClass = 'bg-green-500 dark:bg-green-600 text-white';
                            } elseif ($totalScore >= 80) {
                                $scoreColorClass = 'bg-orange-500 dark:bg-orange-600 text-white';
                            } else {
                                $scoreColorClass = 'bg-red-500 dark:bg-red-600 text-white';
                            }
                        }
                    @endphp
                    <div class="space-y-1">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Total Score') }}
                        </div>
                        <div class="text-base font-semibold {{ $totalScore !== null ? $scoreColorClass : 'text-gray-900 dark:text-white' }} px-3 py-1.5 rounded inline-block">
                            {{ $totalScore !== null ? number_format($totalScore, 2) . '%' : 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comment Distribution Statistics -->
            @php
                $commentStats = $this->getCommentDistribution();
                $passFailStatus = null;
                if ($record->form && $record->form->has_pass_fail && $record->status === 'completed' && $record->hasSubmission() && $record->formSubmission) {
                    $passFailStatus = $record->formSubmission->pass_fail_status ?? null;
                }
            @endphp
            <div class="bg-gradient-to-br from-indigo-50 to-purple-50 dark:from-indigo-900/20 dark:to-purple-900/20 rounded-lg shadow-md p-6 mb-4 border border-indigo-200 dark:border-indigo-700">
                <div class="flex items-center gap-2 mb-4">
                    <x-heroicon-o-chat-bubble-left-ellipsis class="h-6 w-6 text-indigo-600 dark:text-indigo-400"/>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('Comment Distribution') }}</h3>
                </div>
                <div class="flex gap-3 flex-wrap">
                    <!-- Total Admin Comments -->
                    <div class="flex-1 min-w-[150px] bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-lg p-4 text-center border border-blue-200 dark:border-blue-700">
                        <div class="text-3xl font-bold text-blue-600 dark:text-blue-400 mb-1">{{ $commentStats->total_admin }}</div>
                        <div class="text-xs font-medium text-blue-700 dark:text-blue-300">{{ __('Admin Comments') }}</div>
                    </div>

                    <!-- Total Client Comments -->
                    <div class="flex-1 min-w-[150px] bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-lg p-4 text-center border border-green-200 dark:border-green-700">
                        <div class="text-3xl font-bold text-green-600 dark:text-green-400 mb-1">{{ $commentStats->total_client }}</div>
                        <div class="text-xs font-medium text-green-700 dark:text-green-300">{{ __('Client Comments') }}</div>
                    </div>

                    <!-- Accepted Comments -->
                    <div class="flex-1 min-w-[150px] bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-lg p-4 text-center border border-emerald-200 dark:border-emerald-700">
                        <div class="text-3xl font-bold text-emerald-600 dark:text-emerald-400 mb-1">{{ $commentStats->total_accepted }}</div>
                        <div class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ __('Accepted') }}</div>
                    </div>

                    <!-- Rejected Comments -->
                    <div class="flex-1 min-w-[150px] bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-lg p-4 text-center border border-red-200 dark:border-red-700">
                        <div class="text-3xl font-bold text-red-600 dark:text-red-400 mb-1">{{ $commentStats->total_rejected }}</div>
                        <div class="text-xs font-medium text-red-700 dark:text-red-300">{{ __('Rejected') }}</div>
                    </div>

                    <!-- Not Replied by Client -->
                    <div class="flex-1 min-w-[150px] bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-lg p-4 text-center border border-orange-200 dark:border-orange-700">
                        <div class="text-3xl font-bold text-orange-600 dark:text-orange-400 mb-1">{{ $commentStats->total_not_replied }}</div>
                        <div class="text-xs font-medium text-orange-700 dark:text-orange-300">{{ __('Awaiting Reply') }}</div>
                    </div>

                    <!-- Pass/Fail Status -->
                    @if($passFailStatus !== null)
                        <div class="flex-1 min-w-[150px] bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-lg p-4 text-center border {{ $passFailStatus === 'pass' ? 'border-green-200 dark:border-green-700' : ($passFailStatus === 'fail' ? 'border-red-200 dark:border-red-700' : 'border-gray-200 dark:border-gray-700') }}">
                            <div class="text-3xl font-bold mb-1 {{ $passFailStatus === 'pass' ? 'text-green-600 dark:text-green-400' : ($passFailStatus === 'fail' ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400') }}">
                                {{ $passFailStatus === 'pass' ? '✓' : ($passFailStatus === 'fail' ? '✗' : '—') }}
                            </div>
                            <div class="text-xs font-medium {{ $passFailStatus === 'pass' ? 'text-green-700 dark:text-green-300' : ($passFailStatus === 'fail' ? 'text-red-700 dark:text-red-300' : 'text-gray-700 dark:text-gray-300') }}">
                                {{ $passFailStatus === 'pass' ? __('Pass') : ($passFailStatus === 'fail' ? __('Fail') : __('Not Set')) }}
                            </div>
                        </div>
                    @endif
                </div>
                                                    </div>

            <!-- Score Analysis Table -->
            @if($record->status === 'completed')
                @php
                    $scoreAnalysis = $this->getScoreAnalysisData();
                    // Determine language for RTL and translations: use form's single language if available, otherwise app locale
                    $formLanguages = $record->form->languages ?? [];
                    $enabledLanguages = [];
                    foreach ($formLanguages as $langCode => $enabled) {
                        if ($enabled) {
                            $enabledLanguages[] = $langCode;
                        }
                    }
                    $displayLanguage = (count($enabledLanguages) === 1) ? $enabledLanguages[0] : app()->getLocale();
                    $isRTL = $displayLanguage === 'ar';
                    // Set locale context for translations
                    $originalLocale = app()->getLocale();
                    app()->setLocale($displayLanguage);
                @endphp
                @if(!empty($scoreAnalysis))
                    <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700" dir="{{ $isRTL ? 'rtl' : 'ltr' }}">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ __('Score Analysis') }}
                            </h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full divide-y divide-gray-200 dark:divide-gray-700" dir="{{ $isRTL ? 'rtl' : 'ltr' }}">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            {{ __('Section Name') }}
                                        </th>
                                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            {{ __('Score') }}
                                        </th>
                                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                            {{ __('Deduction') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($scoreAnalysis as $item)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white {{ $isRTL ? 'text-right' : 'text-left' }}">
                                                {{ $item['section_name'] }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-white text-center
                                                {{ $item['score'] >= 95 ? 'bg-gray-500 dark:bg-gray-600' : 
                                                   ($item['score'] >= 90 ? 'bg-green-500 dark:bg-green-600' : 
                                                   ($item['score'] >= 80 ? 'bg-orange-500 dark:bg-orange-600' : 
                                                   'bg-red-500 dark:bg-red-600')) }}">
                                                {{ number_format($item['score'], 2) }}%
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white text-center font-semibold">
                                                {{ number_format($item['deduction'] ?? 0, 2) }}%
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
                @php
                    // Restore original locale
                    app()->setLocale($originalLocale);
                @endphp
                
                <!-- Color Guide Table - Always show when visit is completed -->
                <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700" dir="{{ $isRTL ? 'rtl' : 'ltr' }}">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ __('Color Guide') }}
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full divide-y divide-gray-200 dark:divide-gray-700" dir="{{ $isRTL ? 'rtl' : 'ltr' }}">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider w-1/2">
                                        {{ __('Color') }}
                                    </th>
                                    <th scope="col" class="px-6 py-3 {{ $isRTL ? 'text-right' : 'text-left' }} text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider w-1/2">
                                        {{ __('Score Range') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-6 py-4 bg-gray-500 dark:bg-gray-600"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white {{ $isRTL ? 'text-right' : 'text-left' }} font-semibold">
                                        95% - 100%
                                    </td>
                                </tr>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-6 py-4 bg-green-500 dark:bg-green-600"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white {{ $isRTL ? 'text-right' : 'text-left' }} font-semibold">
                                        90% - 94%
                                    </td>
                                </tr>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-6 py-4 bg-orange-500 dark:bg-orange-600"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white {{ $isRTL ? 'text-right' : 'text-left' }} font-semibold">
                                        80% - 89%
                                    </td>
                                </tr>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-6 py-4 bg-red-500 dark:bg-red-600"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white {{ $isRTL ? 'text-right' : 'text-left' }} font-semibold">
                                        {{ __('Below 80%') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
                                                    
        <!-- Form Content -->
        <div class="grid grid-cols-1 gap-6">
                <!-- Main Form (100% width) -->
            <div class="space-y-6">
                    @if($this->getSectionsForRendering()->count() > 0)
                @php
                    // Get sections (from snapshot if submitted, or current form structure)
                    $allSections = $this->getSectionsForRendering();
                    
                    // Separate regular sections and individual subsections
                    $regularSections = $allSections->filter(fn($s) => !isset($s->parent_section_id) || $s->parent_section_id === null);
                    $individualSubsections = $allSections->filter(fn($s) => ($s->display_as_individual ?? false) === true);

                    // Combine and sort by order
                    $allDisplaySections = $regularSections->concat($individualSubsections)->sortBy('order');
                @endphp

                        @foreach($allDisplaySections as $sectionIndex => $section)
                            @if($this->sectionHasVisibleContent($section))
                                @php $displaySectionIndex = $loop->iteration; @endphp
                                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 mt-3 {{ $section->parent_section_id ? 'mt-6' : '' }}"
                                     style="{{ $this->isRTL() ? 'direction: rtl;' : 'direction: ltr;' }}">
                                    <!-- Compact Section Header -->
                            <div class="mb-3 pb-2 border-b border-gray-100 dark:border-gray-700">
                                <div class="flex items-center justify-between {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                                    <div class="flex items-center gap-2 flex-1 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                                        <div class="w-6 h-6 bg-gray-900 dark:bg-white rounded flex items-center justify-center flex-shrink-0">
                                                    <span class="text-xs font-bold text-white dark:text-gray-900">{{ (int)$displaySectionIndex }}</span>
                                                                                </div>
                                                <h2 class="text-sm font-bold text-gray-900 dark:text-white"
                                                    style="{{ $this->isRTL() ? 'text-align: right;' : 'text-align: left;' }}">
                                            {{ is_array($section->title) ? ($section->title[$selectedLanguage] ?? $section->title['en'] ?? __('Untitled Section')) : $section->title }}
                                        </h2>
                                            </div>
                                                                    </div>
                                @if(is_array($section->description) && !empty($section->description[$selectedLanguage] ?? $section->description['en']))
                                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 {{ $this->isRTL() ? 'mr-8' : 'ml-8' }}"
                                               style="{{ $this->isRTL() ? 'text-align: right;' : 'text-align: left;' }}">
                                        {{ $section->description[$selectedLanguage] ?? $section->description['en'] }}
                                    </p>
                                                                @endif
                                                    </div>

                                    <!-- Subsections -->
                                    @if($section->subsections->where('display_as_individual', false)->count() > 0)
                                                        <div class="space-y-3">
                                            @foreach($section->subsections->where('display_as_individual', false) as $subsectionIndex => $subsection)
                                                @if($this->subsectionHasVisibleFields($subsection))
                                                    {{-- Simple Separator between subsections --}}
                                        @if($subsectionIndex > 0)
                                            <div class="border-t border-gray-200 dark:border-gray-700"></div>
                                                    @endif
                                                    
                                                    <div class="bg-gray-50 dark:bg-gray-900/50 rounded p-3 {{ $this->isRTL() ? 'border-r-2' : 'border-l-2' }} border-gray-400 dark:border-gray-600"
                                                         style="{{ $this->isRTL() ? 'direction: rtl;' : 'direction: ltr;' }}">
                                            <div class="mb-2">
                                                <div class="flex items-center justify-between {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                                                    <div class="flex items-center gap-2 flex-1 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                                                        <div class="w-5 h-5 bg-gray-700 dark:bg-gray-300 rounded flex items-center justify-center flex-shrink-0">
                                                                        <span class="text-xs font-bold text-white dark:text-gray-900">{{ (int)$displaySectionIndex }}.{{ (int)$subsectionIndex + 1 }}</span>
                                                        </div>
                                                                    <h3 class="text-xs font-bold text-gray-900 dark:text-white"
                                                                        style="{{ $this->isRTL() ? 'text-align: right;' : 'text-align: left;' }}">
                                                            {{ is_array($subsection->title) ? ($subsection->title[$selectedLanguage] ?? $subsection->title['en'] ?? __('Untitled Subsection')) : $subsection->title }}
                                                        </h3>
                                                    </div>
                                                </div>
                                                @if(is_array($subsection->description) && !empty($subsection->description[$selectedLanguage] ?? $subsection->description['en']))
                                                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 {{ $this->isRTL() ? 'mr-7' : 'ml-7' }}"
                                                                   style="{{ $this->isRTL() ? 'text-align: right;' : 'text-align: left;' }}">
                                                        {{ $subsection->description[$selectedLanguage] ?? $subsection->description['en'] }}
                                                    </p>
                @endif
                                </div>
                                
                                            @if($subsection->fields->count() > 0)
                                    <div class="space-y-2">
                                                        @php
                                                            $filteredFields = $this->filterConsecutiveTitles($subsection->fields);
                                                        @endphp
                                                    @foreach($filteredFields as $fieldIndex => $field)
                                                        @if($field->type === 'title' || $field->type === 'subtitle')
                                                                        {{-- Title/Subtitle fields - no comments --}}
                                                                        @include('filament.resources.form-resource.pages.partials.field', [
                                                                            'field' => (array) $field,
                                                                            'sectionIndex' => $sectionIndex,
                                                                            'fieldIndex' => $fieldIndex,
                                                                            'previewLanguage' => $selectedLanguage
                                                                        ])
                                                        @else
                                                                        {{-- Other fields with comments inside (already filtered by shouldShowField in filterConsecutiveTitles) --}}
                                                                            <div class="bg-white dark:bg-gray-800 rounded p-3 border border-gray-200 dark:border-gray-700"
                                                                                 style="{{ ($field->color ?? null) ? 'border-' . ($this->isRTL() ? 'right' : 'left') . ': 3px solid ' . $field->color . '; padding-' . ($this->isRTL() ? 'right' : 'left') . ': 8px; background-color: ' . $field->color . '10;' : '' }}">

                                                                                @include('filament.resources.visit-resource.pages.partials.field', [
                                                                                    'field' => $field,
                                                                                    'selectedLanguage' => $selectedLanguage
                                                                                ])
                                                                                        </div>
                                                                        @endif
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif
                                                                                        @endforeach
                                                                                    </div>
                                                                                @endif
                                                                                
                                    <!-- Section-level Fields -->
                                    @if($section->fields->count() > 0)
                                        <div class="space-y-2">
                                            @php
                                                $filteredFields = $this->filterConsecutiveTitles($section->fields);
                                            @endphp
                                            @foreach($filteredFields as $fieldIndex => $field)
                                                <div class="field-container">
                                                    @if($field->type === 'title' || $field->type === 'subtitle')
                                                        {{-- Title/Subtitle fields - no comments --}}
                                                        @include('filament.resources.form-resource.pages.partials.field', [
                                                            'field' => (array) $field,
                                                            'sectionIndex' => $sectionIndex,
                                                            'fieldIndex' => $fieldIndex,
                                                            'previewLanguage' => $selectedLanguage
                                                        ])
                                                    @else

                                                        {{-- Other fields with comments inside (already filtered by shouldShowField in filterConsecutiveTitles) --}}
                                                        <div class="bg-white dark:bg-gray-800 rounded p-3 border border-gray-200 dark:border-gray-700"
                                                             style="{{ ($field->color ?? null) ? 'border-' . ($this->isRTL() ? 'right' : 'left') . ': 3px solid ' . $field->color . '; padding-' . ($this->isRTL() ? 'right' : 'left') . ': 8px; background-color: ' . $field->color . '10;' : '' }}">

                                                            @include('filament.resources.visit-resource.pages.partials.field', [
                                                                'field' => $field,
                                                                'selectedLanguage' => $selectedLanguage
                                                            ])
                                                            </div>
                                                    @endif
                                                </div>
                                        @endforeach
                                    </div>
                                    @elseif($section->fields->count() === 0 && $section->subsections->count() === 0)
                                        {{-- Show "no fields" message if section has no fields and no subsections --}}
                                        <div class="text-center py-4 text-gray-500 dark:text-gray-400 text-xs">
                                            <p>{{ __('No fields in this section') }}</p>
                                                                        </div>
                                                                            @endif
                                                            </div>
                                                            @endif
                                                    @endforeach
                                                </div>
                                                                    </div>
            @else
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 text-center">
                    <x-heroicon-o-document-text
                            class="h-16 w-16 mx-auto text-gray-400 dark:text-gray-600 mb-4"/>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">{{ __('No Form Attached') }}</h3>
                    <p class="text-gray-600 dark:text-gray-400">{{ __('This visit does not have a form attached.') }}</p>
                    @if($record->form_id)
                        <p class="text-sm text-gray-500 dark:text-gray-500 mt-2">
                            {{ __('Form ID') }}: {{ $record->form_id }}
                            - {{ __('Form not found or has no sections') }}
                        </p>
                    @endif
                </div>
    @endif
        </div>
    </div>
</x-filament-panels::page>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check for auto-scroll parameters in URL
    const urlParams = new URLSearchParams(window.location.search);
    const commentField = urlParams.get('comment_field');
    const commentOption = urlParams.get('comment_option');
    const autoScroll = urlParams.get('auto_scroll');
    
    console.log('URL params:', { commentField, commentOption, autoScroll });
    
    if (autoScroll && commentField) {
        // Wait a bit for the page to fully load
        setTimeout(() => {
            performAutoScroll(commentField, commentOption);
        }, 1000);
    }
});

function performAutoScroll(fieldId, optionKey) {
    console.log('Performing auto-scroll for:', { fieldId, optionKey });
    
    // Find the comment element - try multiple approaches
    let commentElement = null;
    
    // First, try to find any element with the field ID
    const allFieldElements = document.querySelectorAll(`[data-field-id="${fieldId}"]`);
    console.log('All elements with field ID:', allFieldElements);
    
    if (optionKey) {
        // Checklist option comment
        commentElement = document.querySelector(`[data-field-id="${fieldId}"][data-option-key="${optionKey}"] .comment-section`);
        console.log('Looking for checklist option comment:', commentElement);
        
        // If not found, try without the .comment-section class
        if (!commentElement) {
            commentElement = document.querySelector(`[data-field-id="${fieldId}"][data-option-key="${optionKey}"]`);
            console.log('Found without .comment-section:', commentElement);
        }
    } else {
        // Regular field comment
        commentElement = document.querySelector(`[data-field-id="${fieldId}"] .comment-section`);
        console.log('Looking for regular field comment:', commentElement);
        
        // If not found, try without the .comment-section class
        if (!commentElement) {
            commentElement = document.querySelector(`[data-field-id="${fieldId}"]`);
            console.log('Found without .comment-section:', commentElement);
        }
    }
    
    console.log('Final comment element found:', commentElement);
    
    if (commentElement) {
        // Scroll to the comment
        commentElement.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'center' 
        });
        
        // Highlight the comment
        commentElement.classList.add('highlight-comment');
        
        // Wait for scroll to complete, then focus on textarea
        setTimeout(() => {
            // Find the textarea within this comment section
            let textarea = null;
            
            // Try multiple selectors to find the textarea
            if (optionKey) {
                // For checklist options, try different approaches
                const optionIndex = optionKey.replace('option_', '');
                
                // Try exact wire:model match
                textarea = commentElement.querySelector(`textarea[wire\\:model="newComment.${fieldId}.${optionIndex}"]`);
                
                // If not found, try without escaping
                if (!textarea) {
                    textarea = commentElement.querySelector(`textarea[wire:model="newComment.${fieldId}.${optionIndex}"]`);
                }
                
                // If still not found, try finding any textarea in this section
                if (!textarea) {
                    textarea = commentElement.querySelector('textarea');
                }
            } else {
                // For regular fields, try different approaches
                textarea = commentElement.querySelector(`textarea[wire\\:model="newComment.${fieldId}"]`);
                
                // If not found, try without escaping
                if (!textarea) {
                    textarea = commentElement.querySelector(`textarea[wire:model="newComment.${fieldId}"]`);
                }
                
                // If still not found, try finding any textarea in this section
                if (!textarea) {
                    textarea = commentElement.querySelector('textarea');
                }
            }
            
            console.log('Textarea found:', textarea);
            
            if (textarea) {
                // Ensure textarea is visible and focusable
                textarea.style.display = 'block';
                textarea.style.visibility = 'visible';
                
                // Focus the textarea
                textarea.focus();
                
                // Add visual feedback
                textarea.style.border = '2px solid #3b82f6';
                textarea.style.boxShadow = '0 0 0 3px rgba(59, 130, 246, 0.1)';
                
                // Remove visual feedback after 2 seconds
                setTimeout(() => {
                    textarea.style.border = '';
                    textarea.style.boxShadow = '';
                }, 2000);
                
                console.log('Textarea focused successfully');
            } else {
                console.log('No textarea found in comment section');
            }
        }, 1500); // Wait 1.5 seconds for scroll to complete
        
        // Remove highlight after 4 seconds
        setTimeout(() => {
            commentElement.classList.remove('highlight-comment');
        }, 4000);
    } else {
        console.log('Comment element not found');
        console.log('Available data-field-id elements:', document.querySelectorAll('[data-field-id]'));
    }
}

// Also listen for Livewire events as backup
document.addEventListener('livewire:init', () => {
    Livewire.on('scroll-to-comment', (data) => {
        console.log('Livewire event received:', data);
        performAutoScroll(data.field_id, data.option_key);
    });
});
</script>

<style>
.highlight-comment {
    animation: highlight-pulse 1s ease-in-out;
    border: 2px solid #3b82f6 !important;
    border-radius: 8px;
}

@keyframes highlight-pulse {
    0% { background-color: rgba(59, 130, 246, 0.1); }
    50% { background-color: rgba(59, 130, 246, 0.3); }
    100% { background-color: rgba(59, 130, 246, 0.1); }
}
</style>
@endpush