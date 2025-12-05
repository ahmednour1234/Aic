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
                </div>
            </div>

            <!-- Score Display (Admin Only) -->
            @php
                $isClientView = !method_exists($this, 'shouldDisableFields');
            @endphp
            @if(!$isClientView)
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-4">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">{{ __('Submission') }}</h2>
                        <div class="flex items-center gap-4">
                            <div class="text-center">
                                <div class="text-3xl font-bold text-gray-900 dark:text-white">{{ round($this->calculatedScore) }}
                                    /100
                                </div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">{{ __('Total Score') }}</div>
                            </div>
                            <div class="text-center">
                                <div class="text-lg font-semibold text-{{ $this->getScoreColor() }}-600 dark:text-{{ $this->getScoreColor() }}-400">
                                    {{ $this->getScoreLabel() }}
                                </div>
                                <div class="text-sm text-gray-600 dark:text-gray-400">{{ __('Rating') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4 text-sm">
                        <div class="bg-gray-50 dark:bg-gray-700 rounded p-3 flex-1 min-w-[200px]">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ __('Submission Status') }}</div>
                            <div class="text-lg font-bold {{ $record->status === 'completed' ? 'text-green-600 dark:text-green-400' : ($record->status === 'in_progress' ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400') }}">
                                {{ $record->status === 'completed' ? __('Completed') : ($record->status === 'in_progress' ? __('In Progress') : __('Not Started')) }}
                            </div>
                        </div>
                        
                        {{-- Check In DateTime --}}
                        <div class="bg-gray-50 dark:bg-gray-700 rounded p-3 flex-1 min-w-[200px]">
                            <label for="checkIn" class="block font-semibold text-gray-900 dark:text-white mb-2">
                                {{ __('Check In') }} <span class="text-red-600">*</span>
                            </label>
                            <input type="datetime-local"
                                   id="checkIn"
                                   wire:model="checkIn"
                                   {{ $this->shouldDisableFields() ? 'disabled' : '' }}
                                   required
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                            />
                        </div>
                        
                        {{-- Check Out DateTime --}}
                        <div class="bg-gray-50 dark:bg-gray-700 rounded p-3 flex-1 min-w-[200px]">
                            <label for="checkOut" class="block font-semibold text-gray-900 dark:text-white mb-2">
                                {{ __('Check Out') }} <span class="text-red-600">*</span>
                            </label>
                            <input type="datetime-local"
                                   id="checkOut"
                                   wire:model="checkOut"
                                   {{ $this->shouldDisableFields() ? 'disabled' : '' }}
                                   required
                                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                            />
                        </div>
                        
                        @if($record->form && $record->form->has_pass_fail)
                            <div class="bg-gray-50 dark:bg-gray-700 rounded p-3 flex-1 min-w-[200px]">
                                <div class="font-semibold text-gray-900 dark:text-white mb-2">{{ __('Pass/Fail Status') }}</div>
                                @if($record->hasSubmission() && $record->formSubmission)
                                    {{-- Show status badge for submitted forms --}}
                                    <div class="text-lg font-bold {{ $record->formSubmission->pass_fail_status === 'pass' ? 'text-green-600 dark:text-green-400' : ($record->formSubmission->pass_fail_status === 'fail' ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400') }}">
                                        {{ $record->formSubmission->pass_fail_status === 'pass' ? __('Pass') : ($record->formSubmission->pass_fail_status === 'fail' ? __('Fail') : __('Not Set')) }}
                                    </div>
                                @else
                                    {{-- Show elegant buttons for non-submitted forms with Pass selected by default --}}
                                    <div class="flex gap-1.5">
                                        <button
                                                type="button"
                                                wire:click="setPassStatus"
                                                @if($this->isLocked) disabled @endif
                                                class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200 {{ $passFailStatus === 'pass' || $passFailStatus === null ? 'bg-green-600 text-white shadow-lg border-2 border-green-500' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-2 border-gray-300 dark:border-gray-600 hover:bg-green-50 dark:hover:bg-green-900/20 hover:border-green-400 hover:text-green-600 dark:hover:text-green-400' }} {{ $this->isLocked ? 'opacity-50 cursor-not-allowed' : '' }}"
                                        >
                                            ✓ {{ __('Pass') }}
                                        </button>
                                        <button
                                                type="button"
                                                wire:click="setFailStatus"
                                                @if($this->isLocked) disabled @endif
                                                class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200 {{ $passFailStatus === 'fail' ? 'bg-red-600 text-white shadow-lg border-2 border-red-500' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-2 border-gray-300 dark:border-gray-600 hover:bg-red-50 dark:hover:bg-red-900/20 hover:border-red-400 hover:text-red-600 dark:hover:text-red-400' }} {{ $this->isLocked ? 'opacity-50 cursor-not-allowed' : '' }}"
                                        >
                                            ✗ {{ __('Fail') }}
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Super Admin Override Warning -->
            @if($record->status === 'completed' && (auth()->user()->is_super_admin ?? false))
                <div class="mb-4 p-4 bg-yellow-50 dark:bg-yellow-900/20 border-l-4 border-yellow-400 dark:border-yellow-600 rounded-r-lg">
                    <div class="flex items-center">
                        <x-filament::icon
                            icon="heroicon-o-exclamation-triangle"
                            class="h-5 w-5 text-yellow-400 mr-3"
                        />
                        <div>
                            <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                                {{ __('Super Admin Override') }}
                            </h3>
                            <p class="text-sm text-yellow-700 dark:text-yellow-300 mt-1">
                                {{ __('You are editing a completed submission. Changes will be saved but may affect final reports.') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif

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
                @php
                    // Restore original locale
                    app()->setLocale($originalLocale);
                @endphp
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
                                        @php
                                            $isClientView = !method_exists($this, 'shouldDisableFields');
                                        @endphp
                                        @if(!$isClientView)
                                            <div class="flex items-center gap-1.5 flex-shrink-0 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                                                <span class="px-2 py-0.5 bg-yellow-100 dark:bg-yellow-900/30 rounded text-xs font-semibold text-yellow-700 dark:text-yellow-400">
                                                    @lang('Score'): {{ round($this->getSectionScore($section)) }}%
                                                </span>

                                                {{-- Additional Section Deduction Input --}}
                                                @if(($section->deduction ?? 0) > 0)
                                                    <div class="flex items-center justify-center gap-2 {{ $this->isRTL() ? 'rtl' : 'ltr' }}">
                                                        <input type="number"
                                                               wire:model.live="sectionAdditionalDeductions.{{ $section->id }}"
                                                               min="0"
                                                               max="{{ $section->deduction ?? 0 }}"
                                                               step="0.1"
                                                               class="w-20 px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded focus:ring-1 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                               placeholder="0"
                                                               @if($this->shouldDisableFields()) disabled @endif />
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                    @if(is_array($section->description) && !empty($section->description[$selectedLanguage] ?? $section->description['en']))
                                        <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 {{ $this->isRTL() ? 'mr-8' : 'ml-8' }}"
                                           style="{{ $this->isRTL() ? 'text-align: right;' : 'text-align: left;' }}">
                                            {{ $section->description[$selectedLanguage] ?? $section->description['en'] }}
                                        </p>
                                    @endif
                                </div>

                                <!-- Subsections (excluding individual subsections as they're shown separately) -->
                                @php
                                    $nonIndividualSubsections = $section->subsections->filter(fn($s) => ($s->display_as_individual ?? false) === false);
                                @endphp
                                @if($nonIndividualSubsections->count() > 0)
                                    <div class="space-y-3">
                                        @foreach($nonIndividualSubsections as $subsectionIndex => $subsection)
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
                                                                    'field' => is_object($field) && method_exists($field, 'toArray') ? $field->toArray() : (array) $field,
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
                                                        'field' => is_object($field) && method_exists($field, 'toArray') ? $field->toArray() : (array) $field,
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
// Sync Alpine.js stored answers to Livewire before calculation/save
document.addEventListener('livewire:init', () => {
    function syncAlpineAnswers() {
        // Collect all Alpine answer values from Alpine.js components
        const answerFields = document.querySelectorAll('.alpine-answer-field');
        const answers = {};
        
        answerFields.forEach(field => {
            const fieldId = parseInt(field.getAttribute('data-field-id'));
            const fieldType = field.getAttribute('data-field-type');
            
            // Get Alpine.js component data
            const alpineData = Alpine.$data(field);
            let value = null;
            
            if (fieldType === 'boolean') {
                // Get value from Alpine component's selected property
                value = alpineData?.selected === 'yes' ? '1' : '0';
            } else {
                // For other field types, try to get value from input
                const input = field.querySelector('input');
                value = input ? input.value : null;
            }
            
            if (value !== null) {
                answers[fieldId] = value;
            }
        });
        
        return answers;
    }
    
    Livewire.on('sync-alpine-answers-and-calculate', () => {
        const answers = syncAlpineAnswers();
        const calculatePromise = Object.keys(answers).length > 0
            ? @this.call('syncAlpineAnswers', answers).then(() => @this.call('recalculateScoreWithNotification'))
            : @this.call('recalculateScoreWithNotification');
    });
    
    Livewire.on('sync-alpine-answers-and-save', (data) => {
        const answers = syncAlpineAnswers();
        const complete = data && data[0] && data[0].complete !== undefined ? data[0].complete : true;
        const syncPromise = Object.keys(answers).length > 0
            ? @this.call('syncAlpineAnswers', answers)
            : Promise.resolve();
        
        // Always recalculate score before saving
        syncPromise.then(() => {
            @this.call('recalculateScore').then(() => {
                @this.call('saveFormSubmission', complete);
            });
        });
    });
});

document.addEventListener('livewire:init', () => {
    // Listen for Livewire event dispatched after component sets showComments
    Livewire.on('scroll-to-comment', (data) => {
        console.log('Livewire scroll-to-comment event received:', data);
        
        // Wait a bit for Livewire to finish rendering
        setTimeout(() => {
            performAutoScroll(data[0].field_id, data[0].option_key);
        }, 500);
    });
});

function performAutoScroll(fieldId, optionKey) {
    console.log('Performing auto-scroll for:', { fieldId, optionKey });
    
    let commentElement = null;
    
    if (optionKey) {
        // Checklist option comment
        commentElement = document.querySelector(`[data-field-id="${fieldId}"][data-option-key="${optionKey}"]`);
        console.log('Looking for checklist option:', commentElement);
    } else {
        // Regular field comment
        commentElement = document.querySelector(`[data-field-id="${fieldId}"]`);
        console.log('Looking for regular field:', commentElement);
    }
    
    console.log('Comment element found:', commentElement);
    console.log('All data-field-id elements:', document.querySelectorAll('[data-field-id]'));
    
    if (commentElement) {
        // Scroll to the comment
        commentElement.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'center' 
        });
        
        // Highlight the comment
        commentElement.classList.add('highlight-comment');
        
        // Remove highlight after 3 seconds
        setTimeout(() => {
            commentElement.classList.remove('highlight-comment');
        }, 3000);
        
        console.log('Scrolled to comment');
    } else {
        console.log('Comment element not found');
    }
}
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
