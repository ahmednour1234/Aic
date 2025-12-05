<?php
namespace App\Filament\Admin\Resources\VisitResource\Pages;
use App\Filament\Admin\Resources\VisitResource;
use App\Helpers\ImageCompressor;
use App\Models\FieldComment;
use App\Models\FormSubmission;
use App\Models\Manager\Manager;
use App\Notifications\FormSubmittedNotification;
use App\Notifications\AdminCommentAddedNotification;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\ActionSize;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
class FormSubmissionPage extends ViewRecord
{
    protected static string $resource = VisitResource::class;
    protected static string $view = 'filament.resources.visit-resource.pages.form-submission';
    public $answers = [];
    public $naFields = [];
    public $naChecklistOptions = []; // Structure: $naChecklistOptions[$fieldId][$optionIndex] = true/false
    public $showComments = [];
    public $newComment = [];
    public $fieldComments = [];
    public $replyTo = null;
    public $isLocked = false;
    public $calculatedScore = 0;
    public $scoreBreakdown = [];
    public $totalDeductions = 0;
    public $naFieldCount = 0;
    public $sectionAdditionalDeductions = [];
    public $isScoreCalculated = false;
    public $passFailStatus = 'pass';
    public $commentFiles = [];
    public $uploadedFiles = [];
    public $selectedLanguage = 'en';
    public $availableLanguages = [];
    public $editingCommentField = null;
    public $editingCommentIndex = null;
    public $editingCommentOption = null;
    public $editingCommentText = '';
    public $editingCommentFiles = [];
    public $checkIn = null;
    public $checkOut = null;
    protected $commenterCache = [];
    protected $listeners = [
        'answersUpdated' => 'resetCalculationFlag',
        'naToggled' => 'resetCalculationFlag',
    ];
    public function getTitle(): string
    {
        return __('Submission');
    }
    public function mount(int|string $record): void
    {
        parent::mount($record);
        
        // Initialize check_in and check_out first
        $this->checkIn = $this->record->check_in ? $this->record->check_in->format('Y-m-d\TH:i') : null;
        $this->checkOut = $this->record->check_out ? $this->record->check_out->format('Y-m-d\TH:i') : null;
        
        // Check if we have existing submission data
        if ($this->record->hasFormData()) {
            // Use snapshot data - no need to load form structure
            $this->initializeLanguages();
            $this->loadExistingSubmission();
        } else {
            // New submission - load form structure for initialization
            $this->record->load([
                'form.sections' => function($query) {
                    $query->orderBy('order');
                },
                'form.sections.subsections' => function($query) {
                    $query->orderBy('order');
                },
                'form.sections.subsections.fields' => function($query) {
                    $query->orderBy('order');
                },
                'form.sections.fields' => function($query) {
                    $query->orderBy('order');
                }
            ]);
            
            if (!$this->record->form) {
                NotificationFacade::make()
                    ->title(__('No Form Attached'))
                    ->body(__('This visit does not have a form attached.'))
                    ->warning()
                    ->send();
                return;
            }
            
            $this->initializeLanguages();
            $this->initializeSectionAdditionalDeductions();
            $this->isLocked = false;
            $this->initializeNaFields();
            $this->initializeChecklistAnswers();
            $this->initializeAllFieldAnswers();
            $this->calculatedScore = 100;
        }
        
        $this->preloadCommenters();
        $this->handleAutoScroll();
    }
    
    protected function preloadCommenters(): void
    {
        if (!$this->record->formSubmission) {
            return;
        }
        
        $submissionData = $this->record->formSubmission->submission_data;
        $fieldComments = $submissionData['field_comments'] ?? [];
        
        $adminIds = [];
        $managerIds = [];
        
        foreach ($fieldComments as $comments) {
            if (!is_array($comments)) continue;
            
            foreach ($comments as $commentData) {
                if (is_array($commentData)) {
                    // Handle both regular comments and option comments
                    $this->extractCommenterIds($commentData, $adminIds, $managerIds);
                }
            }
        }
        
        // Batch load all commenters
        if (!empty($adminIds)) {
            $admins = \App\Models\Admin::whereIn('id', array_unique($adminIds))->get()->keyBy('id');
            foreach ($admins as $admin) {
                $this->commenterCache['App\\Models\\Admin_' . $admin->id] = $admin->name;
            }
        }
        
        if (!empty($managerIds)) {
            $managers = \App\Models\Manager\Manager::whereIn('id', array_unique($managerIds))->get()->keyBy('id');
            foreach ($managers as $manager) {
                $this->commenterCache['App\\Models\\Manager\\Manager_' . $manager->id] = $manager->name;
            }
        }
    }
    
    protected function extractCommenterIds($data, &$adminIds, &$managerIds): void
    {
        if (isset($data['commenter_type']) && isset($data['commenter_id'])) {
            if ($data['commenter_type'] === 'App\\Models\\Admin') {
                $adminIds[] = $data['commenter_id'];
            } elseif ($data['commenter_type'] === 'App\\Models\\Manager\\Manager') {
                $managerIds[] = $data['commenter_id'];
            }
        }
        
        // Handle nested arrays (for checklist options)
        foreach ($data as $value) {
            if (is_array($value)) {
                $this->extractCommenterIds($value, $adminIds, $managerIds);
            }
        }
    }
    
    protected function handleAutoScroll(): void
    {
        $commentField = request()->get('comment_field');
        $commentOption = request()->get('comment_option');
        $autoScroll = request()->get('auto_scroll');
        
        if ($autoScroll && $commentField) {
            // Ensure the comment section is visible
            if ($commentOption) {
                // For checklist options
                $optionIndex = str_replace('option_', '', $commentOption);
                if (!isset($this->showComments[$commentField])) {
                    $this->showComments[$commentField] = [];
                }
                $this->showComments[$commentField][$optionIndex] = true;
            } else {
                // For regular fields
                $this->showComments[$commentField] = true;
            }
            
            // Dispatch event to JavaScript after Livewire renders
            $this->dispatch('scroll-to-comment', [
                'field_id' => $commentField,
                'option_key' => $commentOption
            ]);
        }
    }
    public function updated($propertyName)
    {
        if (str_starts_with($propertyName, 'answers.') || str_starts_with($propertyName, 'naFields.')) {
            $this->isScoreCalculated = false;
        }
    }
    protected function initializeLanguages(): void
    {
        if (!$this->record->form) {
            return;
        }
        $formLanguages = $this->record->form->languages ?? [];
        $this->availableLanguages = [];
        $enabledLanguageCodes = [];
        foreach ($formLanguages as $langCode => $enabled) {
            if ($enabled) {
                $enabledLanguageCodes[] = $langCode;
            }
        }
        if (!empty($enabledLanguageCodes)) {
            $languages = \App\Models\Language::whereIn('locale', $enabledLanguageCodes)
                ->where('status', 1)
                ->get()
                ->keyBy('locale');
            foreach ($enabledLanguageCodes as $langCode) {
                $language = $languages->get($langCode);
                if ($language) {
                    $this->availableLanguages[$langCode] = $language->language;
                } else {
                    $this->availableLanguages[$langCode] = strtoupper($langCode);
                }
            }
        }
        if (empty($this->availableLanguages) && !empty($enabledLanguageCodes)) {
            foreach ($enabledLanguageCodes as $langCode) {
                $this->availableLanguages[$langCode] = strtoupper($langCode);
            }
        }
        if (!empty($this->availableLanguages)) {
            $this->selectedLanguage = array_key_first($this->availableLanguages);
        } else {
            $this->selectedLanguage = 'en';
        }
    }
    public function switchLanguage(string $language): void
    {
        if (array_key_exists($language, $this->availableLanguages)) {
            $this->selectedLanguage = $language;
        }
    }
    public function hasMultipleLanguages(): bool
    {
        return count($this->availableLanguages) > 1;
    }
    public function getLocalizedContent($content, string $fallback = ''): string
    {
        if (is_array($content)) {
            return $content[$this->selectedLanguage] ?? $content['en'] ?? $fallback;
        }
        return $content ?: $fallback;
    }
    public function isRTL(): bool
    {
        return $this->selectedLanguage === 'ar';
    }
    protected function initializeNaFields(): void
    {
        foreach ($this->record->form->sections as $section) {
            foreach ($section->fields as $field) {
                if (in_array($field->type, ['boolean', 'number-range', 'checklist'])) {
                    $this->naFields[$field->id] = true;
                }
            }
            foreach ($section->subsections as $subsection) {
                foreach ($subsection->fields as $field) {
                    if (in_array($field->type, ['boolean', 'number-range', 'checklist'])) {
                        $this->naFields[$field->id] = true;
                    }
                }
            }
        }
    }
    protected function initializeAllFieldAnswers(): void
    {
        foreach ($this->record->form->sections as $section) {
            foreach ($section->fields as $field) {
                $this->initializeFieldToMaxValue($field);
            }
            foreach ($section->subsections as $subsection) {
                foreach ($subsection->fields as $field) {
                    $this->initializeFieldToMaxValue($field);
                }
            }
        }
    }
    protected function initializeChecklistAnswers(): void
    {
        foreach ($this->record->form->sections as $section) {
            foreach ($section->fields as $field) {
                if ($field->type === 'checklist' && !empty($field->options)) {
                    foreach ($field->options as $optionIndex => $option) {
                        $this->answers[$field->id][$optionIndex] = 1;
                        // Initialize N/A state for each option
                        if (!isset($this->naChecklistOptions[$field->id])) {
                            $this->naChecklistOptions[$field->id] = [];
                        }
                        $this->naChecklistOptions[$field->id][$optionIndex] = false;
                    }
                }
            }
            foreach ($section->subsections as $subsection) {
                foreach ($subsection->fields as $field) {
                    if ($field->type === 'checklist' && !empty($field->options)) {
                        foreach ($field->options as $optionIndex => $option) {
                            $this->answers[$field->id][$optionIndex] = 1;
                            // Initialize N/A state for each option
                            if (!isset($this->naChecklistOptions[$field->id])) {
                                $this->naChecklistOptions[$field->id] = [];
                            }
                            $this->naChecklistOptions[$field->id][$optionIndex] = false;
                        }
                    }
                }
            }
        }
    }
    protected function initializeFieldToMaxValue($field): void
    {
        switch ($field->type) {
            case 'boolean':
                $this->answers[$field->id] = true;
                break;
            case 'number-range':
                $this->answers[$field->id] = $field->max ?? 100;
                break;
            case 'text':
            case 'textarea':
                $this->answers[$field->id] = '';
                break;
            case 'select':
                if (!empty($field->options)) {
                    $this->answers[$field->id] = $field->options[0] ?? '';
                }
                break;
            case 'checklist':
                break;
            case 'title':
            case 'subtitle':
                break;
            default:
                $this->answers[$field->id] = '';
                break;
        }
    }
    protected function initializeSectionAdditionalDeductions(): void
    {
        foreach ($this->record->form->sections as $section) {
            if (($section->deduction ?? 0) > 0) {
                $this->sectionAdditionalDeductions[$section->id] = 0;
            }
        }
    }
    protected function loadExistingSubmission(): void
    {
        $submission = $this->record->formSubmission;
        if ($submission && $submission->submission_data) {
            $submissionData = $submission->submission_data;
            $this->showComments = [];
            $this->newComment = [];
            $this->fieldComments = [];
            $this->isLocked = $submissionData['is_locked'] ?? false;
            $this->passFailStatus = $submission->pass_fail_status;
            $this->calculatedScore = $submission->total_score ?? 100;
            foreach ($submissionData['sections'] ?? [] as $section) {
                if (isset($section['additional_deduction'])) {
                    $this->sectionAdditionalDeductions[$section['id']] = $section['additional_deduction'];
                }
                foreach ($section['subsections'] ?? [] as $subsection) {
                    foreach ($subsection['fields'] ?? [] as $field) {
                        $fieldId = $field['id'];
                        if (isset($field['answer'])) {
                            $this->answers[$fieldId] = $field['answer'];
                        }
                        if (isset($field['is_na'])) {
                            $this->naFields[$fieldId] = $field['is_na'];
                        }
                        if (isset($field['na_options'])) {
                            $this->naChecklistOptions[$fieldId] = $field['na_options'];
                        }
                    }
                }
                foreach ($section['fields'] ?? [] as $field) {
                    $fieldId = $field['id'];
                    if (isset($field['answer'])) {
                        $this->answers[$fieldId] = $field['answer'];
                    }
                    if (isset($field['is_na'])) {
                        $this->naFields[$fieldId] = $field['is_na'];
                    }
                    if (isset($field['na_options'])) {
                        $this->naChecklistOptions[$fieldId] = $field['na_options'];
                    }
                }
            }
            if (!empty($submissionData['field_comments'])) {
                $this->fieldComments = $submissionData['field_comments'];
                foreach ($this->fieldComments as $fieldId => $comments) {
                    if (!empty($comments) && is_array($comments)) {
                        $firstKey = array_key_first($comments);
                        if (is_string($firstKey) && str_starts_with($firstKey, 'option_')) {
                            $this->showComments[$fieldId] = [];
                            foreach ($comments as $optionKey => $optionComments) {
                                if (!empty($optionComments)) {
                                    $optionIndex = str_replace('option_', '', $optionKey);
                                    $this->showComments[$fieldId][$optionIndex] = true;
                                }
                            }
                        } else {
                            $this->showComments[$fieldId] = true;
                        }
                    }
                }
            }
        }
    }
    public function resetCalculationFlag(): void
    {
        $this->isScoreCalculated = false;
    }
    public function saveSubmission(bool $complete = true): void
    {
        if ($this->isLocked) {
            Notification::make()
                ->title(__('Form is Locked'))
                ->body(__('Cannot save locked form'))
                ->warning()
                ->send();
            return;
        }
        // Sync Alpine.js values first, then save
        $this->dispatch('sync-alpine-answers-and-save', ['complete' => $complete]);
    }
    public function saveFormSubmission(bool $complete = true): void
    {
        $submissionData = [
            'sections' => [],
            'field_comments' => $this->fieldComments, // Keep backward compatibility
            'is_locked' => $this->isLocked
        ];
        // Use sections from snapshot to preserve field IDs
        $sections = $this->getSectionsForRendering();
        
        // First, save individual subsections that are already at top level (from previous saves)
        foreach ($sections->where('parent_section_id', '!==', null)->where('display_as_individual', true) as $individualSection) {
            $sectionData = [
                'id' => $individualSection->id,
                'title' => $individualSection->title,
                'description' => $individualSection->description ?? ['en' => '', 'ar' => ''],
                'weight' => $individualSection->weight,
                'deduction' => 0,
                'additional_deduction' => 0,
                'parent_section_id' => $individualSection->parent_section_id,
                'display_as_individual' => true,
                'order' => $individualSection->order ?? 0,
                'subsections' => [],
                'fields' => []
            ];
            
            // Add fields
            foreach ($individualSection->fields as $field) {
                $fieldData = [
                    'id' => $field->id,
                    'label' => $field->label,
                    'type' => $field->type,
                    'helper_text' => $field->helper_text,
                    'is_required' => $field->is_required,
                    'score' => $field->score,
                    'weight' => $field->weight,
                    'deduction' => $field->deduction,
                    'options' => $field->options,
                    'min' => $field->min,
                    'max' => $field->max,
                    'step' => $field->step,
                    'color' => $field->color,
                    'order' => $field->order,
                    'answer' => $this->answers[$field->id] ?? null,
                    'is_na' => $this->naFields[$field->id] ?? true,
                    'na_options' => $this->naChecklistOptions[$field->id] ?? [],
                    'comments' => $this->fieldComments[$field->id] ?? []
                ];
                $sectionData['fields'][] = $fieldData;
            }
            
            $submissionData['sections'][] = $sectionData;
        }
        
        // Only process top-level sections (those without parent_section_id)
        foreach ($sections->whereNull('parent_section_id') as $section) {
            $sectionData = [
                'id' => $section->id,
                'title' => $section->title,
                'description' => $section->description,
                'weight' => $section->weight,
                'deduction' => $section->deduction,
                'additional_deduction' => $this->sectionAdditionalDeductions[$section->id] ?? 0,
                'parent_section_id' => $section->parent_section_id,
                'display_as_individual' => $section->display_as_individual ?? false,
                'order' => $section->order,
                'subsections' => []
            ];
            // Add section-level fields
            $sectionFields = [];
            if ($section->fields && $section->fields->count() > 0) {
                foreach ($section->fields as $field) {
                    $fieldData = [
                        'id' => $field->id,
                        'label' => $field->label,
                        'type' => $field->type,
                        'helper_text' => $field->helper_text,
                        'is_required' => $field->is_required,
                        'score' => $field->score,
                        'weight' => $field->weight,
                        'deduction' => $field->deduction,
                        'options' => $field->options,
                        'min' => $field->min,
                        'max' => $field->max,
                        'step' => $field->step,
                        'color' => $field->color,
                        'order' => $field->order,
                        'answer' => $this->answers[$field->id] ?? null,
                        'is_na' => $this->naFields[$field->id] ?? true,
                        'na_options' => $this->naChecklistOptions[$field->id] ?? [],
                        'comments' => $this->fieldComments[$field->id] ?? []
                    ];
                    $sectionFields[] = $fieldData;
                }
            }
            $sectionData['fields'] = $sectionFields;

            if ($section->subsections && $section->subsections->count() > 0) {
                $subsections = $section->subsections;
            } else {
                $subsections = collect([(object)[
                    'id' => $section->id . '_default',
                    'title' => $section->title,
                    'weight' => $section->weight,
                    'fields' => $section->fields
                ]]);
            }
            foreach ($subsections as $subsection) {
                $subsectionData = [
                    'id' => $subsection->id,
                    'title' => $subsection->title,
                    'weight' => $subsection->weight,
                    'display_as_individual' => $subsection->display_as_individual ?? false,
                    'order' => $subsection->order ?? 0,
                    'fields' => []
                ];
                foreach ($subsection->fields as $field) {
                    $fieldData = [
                        'id' => $field->id,
                        'label' => $field->label,
                        'type' => $field->type,
                        'helper_text' => $field->helper_text,
                        'is_required' => $field->is_required,
                        'score' => $field->score,
                        'weight' => $field->weight,
                        'deduction' => $field->deduction,
                        'options' => $field->options,
                        'min' => $field->min,
                        'max' => $field->max,
                        'step' => $field->step,
                        'color' => $field->color,
                        'order' => $field->order,
                        'answer' => $this->answers[$field->id] ?? null,
                        'is_na' => $this->naFields[$field->id] ?? true,
                        'na_options' => $this->naChecklistOptions[$field->id] ?? [],
                        'comments' => $this->fieldComments[$field->id] ?? []
                    ];
                    $subsectionData['fields'][] = $fieldData;
                }
                $sectionData['subsections'][] = $subsectionData;
            }
            $submissionData['sections'][] = $sectionData;
        }
        
        // After all sections are processed, add individual subsections as top-level sections
        foreach ($sections->whereNull('parent_section_id') as $section) {
            if ($section->subsections && $section->subsections->count() > 0) {
                foreach ($section->subsections as $subsection) {
                    if ($subsection->display_as_individual ?? false) {
                        // Save individual subsection as a top-level section
                        $individualSectionData = [
                            'id' => $subsection->id,
                            'title' => $subsection->title,
                            'description' => $subsection->description ?? ['en' => '', 'ar' => ''],
                            'weight' => $subsection->weight,
                            'deduction' => 0,
                            'additional_deduction' => 0,
                            'parent_section_id' => $section->id,
                            'display_as_individual' => true,
                            'order' => $subsection->order ?? 0,
                            'subsections' => [],
                            'fields' => []
                        ];
                        
                        // Add fields from the individual subsection
                        foreach ($subsection->fields as $field) {
                            $fieldData = [
                                'id' => $field->id,
                                'label' => $field->label,
                                'type' => $field->type,
                                'helper_text' => $field->helper_text,
                                'is_required' => $field->is_required,
                                'score' => $field->score,
                                'weight' => $field->weight,
                                'deduction' => $field->deduction,
                                'options' => $field->options,
                                'min' => $field->min,
                                'max' => $field->max,
                                'step' => $field->step,
                                'color' => $field->color,
                                'order' => $field->order,
                                'answer' => $this->answers[$field->id] ?? null,
                                'is_na' => $this->naFields[$field->id] ?? true,
                                'na_options' => $this->naChecklistOptions[$field->id] ?? [],
                                'comments' => $this->fieldComments[$field->id] ?? []
                            ];
                            $individualSectionData['fields'][] = $fieldData;
                        }
                        
                        $submissionData['sections'][] = $individualSectionData;
                    }
                }
            }
        }
        
        $submission = $this->record->formSubmission ?? new \App\Models\FormSubmission();
        $submission->visit_id = $this->record->id;
        $submission->form_id = $this->record->form->id;
        $submission->submission_data = $submissionData;
        $submission->total_score = $this->calculatedScore;
        $submission->pass_fail_status = $this->passFailStatus ?? 'pass'; // Default to 'pass' if not set
        $submission->total_deductions = $this->totalDeductions;
        $submission->na_field_count = $this->naFieldCount;
        $submission->submitted_by = auth()->id();
        $submission->submitted_at = $complete ? now() : ($submission->submitted_at ?? now());
        $submission->save();
        
        // Save check_in and check_out
        if ($this->checkIn) {
            $this->record->check_in = \Carbon\Carbon::parse($this->checkIn);
        }
        if ($this->checkOut) {
            $this->record->check_out = \Carbon\Carbon::parse($this->checkOut);
        }
        
        $status = $complete ? 'completed' : 'in_progress';
        $this->record->status = $status;
        $this->record->save();
        if ($complete) {
            $managers = Manager::with('branches')
                ->whereHas('branches', function ($query) {
                    $query->where('branch_id', $this->record->branch_id);
                })->get();
            NotificationFacade::send($managers, new FormSubmittedNotification($this->record));
            Notification::make()
                ->title(__('Form Submitted Successfully'))
                ->body(__('Total Score: ') . round($this->calculatedScore) . '/100')
                ->success()
                ->send();
            $this->isScoreCalculated = false;
        } else {
            Notification::make()
                ->title(__('Draft Saved'))
                ->body(__('Form saved as draft successfully. Status remains as In Progress.'))
                ->success()
                ->send();
        }
    }
    public function saveSubmissionAsDraft(): void
    {
        if ($this->isLocked) {
            Notification::make()
                ->title(__('Form is Locked'))
                ->body(__('Cannot save locked form'))
                ->warning()
                ->send();
            return;
        }
        // Sync Alpine.js values first, then save
        $this->dispatch('sync-alpine-answers-and-save', ['complete' => false]);
    }
    public function syncAlpineAnswers(array $answers): void
    {
        // Sync Alpine.js stored answers to Livewire
        foreach ($answers as $fieldId => $value) {
            $this->answers[$fieldId] = $value;
        }
    }
    
    public function recalculateScoreWithNotification(): void
    {
        $this->recalculateScore();
        Notification::make()
            ->title(__('Score Calculated'))
            ->body(__('Total Score: ') . number_format($this->calculatedScore, 2) . '%')
            ->success()
            ->send();
    }
    
    public function recalculateScore(): void
    {
        $sections = $this->getSectionsForRendering();
        $weightedSum = 0;
        $this->scoreBreakdown = [];
        $this->totalDeductions = 0;
        $this->naFieldCount = 0;
        foreach ($sections->whereNull('parent_section_id') as $section) {
            $sectionScore = $this->getSectionScore($section);
            $sectionWeight = $section->weight;
            $weightedContribution = ($sectionScore * $sectionWeight) / 100;
            $weightedSum += $weightedContribution;
            $this->scoreBreakdown[] = [
                'section_id' => $section->id,
                'section_name' => is_array($section->title) ? ($section->title[app()->getLocale()] ?? $section->title['en'] ?? 'Untitled Section') : $section->title,
                'section_score' => $sectionScore,
                'section_weight' => $sectionWeight,
                'weighted_contribution' => $weightedContribution,
            ];
        }
        $this->calculatedScore = round(max(0, min(100, $weightedSum)), 2);
    }
    private function getFieldAnswer($field)
    {
        $answer = $this->answers[$field->id] ?? null;
        if ($field->type === 'boolean') {
            // Normalize boolean answer: handle true/false, '1'/'0', 1/0, etc.
            if ($answer === null || $answer === '' || $answer === false || $answer === '0' || $answer === 0) {
                return 0;
            }
            return 1;
        }
        if ($answer === null || $answer === '') {
            return $this->getFieldMaxScore($field);
        }
        switch ($field->type) {
            case 'number-range':
                return (float)$answer;
            case 'checklist':
                $allOptions = collect($field->options);
                $selectedValues = is_array($answer) ? $answer : [];
                $naOptions = $this->naChecklistOptions[$field->id] ?? [];
                
                // Filter out N/A options
                $applicableOptions = $allOptions->filter(function($option, $index) use ($naOptions) {
                    return !($naOptions[$index] ?? false);
                });
                
                // If all options are N/A, give full score
                if ($applicableOptions->isEmpty()) {
                    return $field->score;
                }
                
                // Count only non-N/A checked options
                $checkedCount = 0;
                foreach ($selectedValues as $index => $value) {
                    if (!($naOptions[$index] ?? false) && $value == 1) {
                        $checkedCount++;
                    }
                }
                
                return ($checkedCount === $applicableOptions->count()) ? $field->score : 0;
            default:
                return 0;
        }
    }
    private function getFieldMaxScore($field)
    {
        switch ($field->type) {
            case 'boolean':
                return 1;
            case 'number-range':
                return (float)$field->max;
            case 'checklist':
                return $field->score;
            default:
                return 1;
        }
    }
    public function toggleComments($fieldId, $optionIndex = null): void
    {
        if ($optionIndex !== null) {
            if (!isset($this->showComments[$fieldId])) {
                $this->showComments[$fieldId] = [];
            }
            $this->showComments[$fieldId][$optionIndex] = 
                !($this->showComments[$fieldId][$optionIndex] ?? false);
        } else {
            $this->showComments[$fieldId] = !($this->showComments[$fieldId] ?? false);
        }
    }
    
    public function toggleChecklistOptionNA($fieldId, $optionIndex): void
    {
        if ($this->isLocked) {
            Notification::make()
                ->title(__('Form is Locked'))
                ->body(__('Cannot modify locked form'))
                ->warning()
                ->send();
            return;
        }
        
        if (!isset($this->naChecklistOptions[$fieldId])) {
            $this->naChecklistOptions[$fieldId] = [];
        }
        
        $this->naChecklistOptions[$fieldId][$optionIndex] = 
            !($this->naChecklistOptions[$fieldId][$optionIndex] ?? false);
        
        // If marking as N/A, uncheck the option
        if ($this->naChecklistOptions[$fieldId][$optionIndex]) {
            if (isset($this->answers[$fieldId][$optionIndex])) {
                $this->answers[$fieldId][$optionIndex] = 0;
            }
        }
        
        // Reset calculation flag
        $this->isScoreCalculated = false;
    }
    public function addComment($fieldId, $optionIndex = null): void
    {
        if (!$this->canComment()) {
            Notification::make()
                ->title(__('Permission Denied'))
                ->body(__('Cannot add comments to a locked form'))
                ->danger()
                ->send();
            return;
        }
        if ($optionIndex !== null) {
            $commentText = $this->newComment[$fieldId][$optionIndex] ?? '';
        } else {
            $commentText = $this->newComment[$fieldId] ?? '';
        }
        if (empty($commentText)) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Comment text is required'))
                ->warning()
                ->send();
            return;
        }
        try {
            $attachments = [];
            $fileKey = $optionIndex !== null ? "{$fieldId}.{$optionIndex}" : $fieldId;
            if (isset($this->uploadedFiles[$fieldId][$optionIndex]) && !empty($this->uploadedFiles[$fieldId][$optionIndex])) {
                foreach ($this->uploadedFiles[$fieldId][$optionIndex] as $file) {
                    // Compress image if it's an image file
                    if (ImageCompressor::isImage($file->getMimeType())) {
                        $compressed = ImageCompressor::compressAndStore($file, 'public', 'comment-attachments', 85, 1920, 1920);
                        $attachments[] = [
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $compressed['path'],
                            'file_size' => $compressed['file_size'],
                            'mime_type' => $compressed['mime_type'],
                            'uploaded_at' => now()->toISOString()
                        ];
                    } else {
                        // Store non-image files as-is
                        $path = $file->store('comment-attachments', 'public');
                        $attachments[] = [
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $path,
                            'file_size' => $file->getSize(),
                            'mime_type' => $file->getMimeType(),
                            'uploaded_at' => now()->toISOString()
                        ];
                    }
                }
            } elseif (isset($this->uploadedFiles[$fieldId]) && !empty($this->uploadedFiles[$fieldId]) && $optionIndex === null) {
                foreach ($this->uploadedFiles[$fieldId] as $file) {
                    // Compress image if it's an image file
                    if (ImageCompressor::isImage($file->getMimeType())) {
                        $compressed = ImageCompressor::compressAndStore($file, 'public', 'comment-attachments', 85, 1920, 1920);
                        $attachments[] = [
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $compressed['path'],
                            'file_size' => $compressed['file_size'],
                            'mime_type' => $compressed['mime_type'],
                            'uploaded_at' => now()->toISOString()
                        ];
                    } else {
                        // Store non-image files as-is
                        $path = $file->store('comment-attachments', 'public');
                        $attachments[] = [
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $path,
                            'file_size' => $file->getSize(),
                            'mime_type' => $file->getMimeType(),
                            'uploaded_at' => now()->toISOString()
                        ];
                    }
                }
            }
            if ($optionIndex !== null) {
                if (!isset($this->fieldComments[$fieldId])) {
                    $this->fieldComments[$fieldId] = [];
                }
                if (!isset($this->fieldComments[$fieldId]["option_{$optionIndex}"])) {
                    $this->fieldComments[$fieldId]["option_{$optionIndex}"] = [];
                }
                $comment = [
                    'text' => $commentText,
                    'commenter_id' => auth()->id(),
                    'commenter_type' => get_class(auth()->user()),
                    'timestamp' => now()->toISOString(),
                    'attachments' => $attachments
                ];
                $this->fieldComments[$fieldId]["option_{$optionIndex}"][] = $comment;
                $this->showComments[$fieldId][$optionIndex] = true;
                $this->newComment[$fieldId][$optionIndex] = ''; // Clear the input
                $this->uploadedFiles[$fieldId][$optionIndex] = []; // Clear uploaded files
            } else {
                if (!isset($this->fieldComments[$fieldId])) {
                    $this->fieldComments[$fieldId] = [];
                }
                $comment = [
                    'text' => $commentText,
                    'commenter_id' => auth()->id(),
                    'commenter_type' => get_class(auth()->user()),
                    'timestamp' => now()->toISOString(),
                    'attachments' => $attachments
                ];
                $this->fieldComments[$fieldId][] = $comment;
                $this->showComments[$fieldId] = true;
                $this->newComment[$fieldId] = ''; // Clear the input
                $this->uploadedFiles[$fieldId] = []; // Clear uploaded files
            }
            $this->saveCommentsToDatabase();
            $branchId = $this->record->branch_id;
            $adminName = auth()->user()->name ?? 'Admin';
            $managers = Manager::with('branches')
                ->whereHas('branches', function($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                })->get();
            NotificationFacade::send($managers, new AdminCommentAddedNotification($this->record, $commentText, $adminName, $fieldId, $optionIndex));
            Notification::make()
                ->title(__('Comment Added'))
                ->body(__('Comment has been added successfully'))
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Failed to add comment: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function acceptComment($fieldId, $commentIndex, $optionIndex = null): void
    {
        try {
            if ($optionIndex !== null) {
                if (isset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex])) {
                    $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['status'] = 'accepted';
                }
            } else {
                if (isset($this->fieldComments[$fieldId][$commentIndex])) {
                    $this->fieldComments[$fieldId][$commentIndex]['status'] = 'accepted';
                }
            }
            $this->saveCommentsToDatabase();
            Notification::make()
                ->title(__('Comment Accepted'))
                ->body(__('The comment has been marked as accepted'))
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Failed to accept comment: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function rejectComment($fieldId, $commentIndex, $optionIndex = null): void
    {
        try {
            if ($optionIndex !== null) {
                if (isset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex])) {
                    $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['status'] = 'rejected';
                }
            } else {
                if (isset($this->fieldComments[$fieldId][$commentIndex])) {
                    $this->fieldComments[$fieldId][$commentIndex]['status'] = 'rejected';
                }
            }
            $this->saveCommentsToDatabase();
            Notification::make()
                ->title(__('Comment Rejected'))
                ->body(__('The comment has been marked as rejected. Please add your reason.'))
                ->warning()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Failed to reject comment: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    public function editComment($fieldId, $commentIndex, $optionIndex = null): void
    {
        if ($this->isLocked || $this->record->status === 'completed') {
            Notification::make()
                ->title(__('Cannot Edit'))
                ->body(__('Comments cannot be edited when form is locked or submitted'))
                ->warning()
                ->send();
            return;
        }
        if ($optionIndex !== null) {
            if (isset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex])) {
                $comment = $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex];
                $this->editingCommentField = $fieldId;
                $this->editingCommentIndex = $commentIndex;
                $this->editingCommentOption = $optionIndex;
                $this->editingCommentText = $comment['text'];
            }
        } else {
            if (isset($this->fieldComments[$fieldId][$commentIndex])) {
                $comment = $this->fieldComments[$fieldId][$commentIndex];
                $this->editingCommentField = $fieldId;
                $this->editingCommentIndex = $commentIndex;
                $this->editingCommentOption = null;
                $this->editingCommentText = $comment['text'];
            }
        }
    }
    
    public function updateComment(): void
    {
        if ($this->isLocked || $this->record->status === 'completed') {
            Notification::make()
                ->title(__('Cannot Update'))
                ->body(__('Comments cannot be updated when form is locked or submitted'))
                ->warning()
                ->send();
            return;
        }
        if (empty($this->editingCommentText)) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Comment text is required'))
                ->warning()
                ->send();
            return;
        }
        try {
            $fieldId = $this->editingCommentField;
            $commentIndex = $this->editingCommentIndex;
            $optionIndex = $this->editingCommentOption;
            $attachments = [];
            if (!empty($this->editingCommentFiles)) {
                foreach ($this->editingCommentFiles as $file) {
                    // Compress image if it's an image file
                    if (ImageCompressor::isImage($file->getMimeType())) {
                        $compressed = ImageCompressor::compressAndStore($file, 'public', 'comment-attachments', 85, 1920, 1920);
                        $attachments[] = [
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $compressed['path'],
                            'file_size' => $compressed['file_size'],
                            'mime_type' => $compressed['mime_type'],
                            'uploaded_at' => now()->toISOString()
                        ];
                    } else {
                        // Store non-image files as-is
                        $path = $file->store('comment-attachments', 'public');
                        $attachments[] = [
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $path,
                            'file_size' => $file->getSize(),
                            'mime_type' => $file->getMimeType(),
                            'uploaded_at' => now()->toISOString()
                        ];
                    }
                }
            }
            if ($optionIndex !== null) {
                if (isset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex])) {
                    $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['text'] = $this->editingCommentText;
                    $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['updated_at'] = now()->toISOString();
                    if (!empty($attachments)) {
                        $existingAttachments = $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['attachments'] ?? [];
                        $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['attachments'] = array_merge($existingAttachments, $attachments);
                    }
                }
            } else {
                if (isset($this->fieldComments[$fieldId][$commentIndex])) {
                    $this->fieldComments[$fieldId][$commentIndex]['text'] = $this->editingCommentText;
                    $this->fieldComments[$fieldId][$commentIndex]['updated_at'] = now()->toISOString();
                    if (!empty($attachments)) {
                        $existingAttachments = $this->fieldComments[$fieldId][$commentIndex]['attachments'] ?? [];
                        $this->fieldComments[$fieldId][$commentIndex]['attachments'] = array_merge($existingAttachments, $attachments);
                    }
                }
            }
            $this->saveCommentsToDatabase();
            $this->cancelEditComment();
            Notification::make()
                ->title(__('Comment Updated'))
                ->body(__('The comment has been updated successfully'))
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Failed to update comment: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    public function deleteAttachment($fieldId, $commentIndex, $attachmentIndex, $optionIndex = null): void
    {
        if ($this->isLocked || $this->record->status === 'completed') {
            Notification::make()
                ->title(__('Cannot Delete'))
                ->body(__('Attachments cannot be deleted when form is locked or submitted'))
                ->warning()
                ->send();
            return;
        }
        try {
            if ($optionIndex !== null) {
                if (isset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['attachments'][$attachmentIndex])) {
                    $attachment = $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['attachments'][$attachmentIndex];
                    if (isset($attachment['file_path'])) {
                        Storage::disk('public')->delete($attachment['file_path']);
                    }
                    unset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['attachments'][$attachmentIndex]);
                    $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['attachments'] = array_values($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]['attachments']);
                }
            } else {
                if (isset($this->fieldComments[$fieldId][$commentIndex]['attachments'][$attachmentIndex])) {
                    $attachment = $this->fieldComments[$fieldId][$commentIndex]['attachments'][$attachmentIndex];
                    if (isset($attachment['file_path'])) {
                        Storage::disk('public')->delete($attachment['file_path']);
                    }
                    unset($this->fieldComments[$fieldId][$commentIndex]['attachments'][$attachmentIndex]);
                    $this->fieldComments[$fieldId][$commentIndex]['attachments'] = array_values($this->fieldComments[$fieldId][$commentIndex]['attachments']);
                }
            }
            $this->saveCommentsToDatabase();
            Notification::make()
                ->title(__('Attachment Deleted'))
                ->body(__('The attachment has been deleted successfully'))
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Failed to delete attachment'))
                ->danger()
                ->send();
        }
    }
    
    public function cancelEditComment(): void
    {
        $this->editingCommentField = null;
        $this->editingCommentIndex = null;
        $this->editingCommentOption = null;
        $this->editingCommentText = '';
        $this->editingCommentFiles = [];
    }

    protected function saveCommentsToDatabase(): void
    {
        $submission = $this->record->formSubmission;
        $submissionData = [
            'sections' => [],
            'field_comments' => $this->fieldComments,
            'is_locked' => $this->isLocked ?? false,
        ];
        // Use sections from snapshot to preserve field IDs
        $sections = $this->getSectionsForRendering();
        
        // First, save individual subsections that are already at top level (from previous saves)
        foreach ($sections->where('parent_section_id', '!==', null)->where('display_as_individual', true) as $individualSection) {
            $sectionData = [
                'id' => $individualSection->id,
                'title' => $individualSection->title,
                'description' => $individualSection->description ?? ['en' => '', 'ar' => ''],
                'weight' => $individualSection->weight,
                'deduction' => 0,
                'additional_deduction' => 0,
                'parent_section_id' => $individualSection->parent_section_id,
                'display_as_individual' => true,
                'order' => $individualSection->order ?? 0,
                'subsections' => [],
                'fields' => []
            ];
            
            // Add fields
            foreach ($individualSection->fields as $field) {
                $fieldData = [
                    'id' => $field->id,
                    'label' => $field->label,
                    'type' => $field->type,
                    'helper_text' => $field->helper_text,
                    'is_required' => $field->is_required,
                    'score' => $field->score,
                    'weight' => $field->weight,
                    'deduction' => $field->deduction,
                    'options' => $field->options,
                    'min' => $field->min,
                    'max' => $field->max,
                    'step' => $field->step,
                    'color' => $field->color,
                    'order' => $field->order,
                    'answer' => $this->answers[$field->id] ?? null,
                    'is_na' => $this->naFields[$field->id] ?? true,
                    'na_options' => $this->naChecklistOptions[$field->id] ?? [],
                ];
                $sectionData['fields'][] = $fieldData;
            }
            
            $submissionData['sections'][] = $sectionData;
        }
        
        // Only process top-level sections (those without parent_section_id)
        foreach ($sections->whereNull('parent_section_id') as $section) {
            $sectionData = [
                'id' => $section->id,
                'title' => $section->title,
                'description' => $section->description,
                'weight' => $section->weight,
                'deduction' => $section->deduction,
                'additional_deduction' => $this->sectionAdditionalDeductions[$section->id] ?? 0,
                'parent_section_id' => $section->parent_section_id,
                'display_as_individual' => $section->display_as_individual ?? false,
                'order' => $section->order,
                'subsections' => []
            ];
            if ($section->subsections && $section->subsections->count() > 0) {
                $subsections = $section->subsections;
            } else {
                $subsections = collect([(object)[
                    'id' => $section->id . '_default',
                    'title' => $section->title,
                    'weight' => $section->weight,
                    'fields' => $section->fields
                ]]);
            }
            foreach ($subsections as $subsection) {
                $subsectionData = [
                    'id' => $subsection->id,
                    'title' => $subsection->title,
                    'weight' => $subsection->weight,
                    'display_as_individual' => $subsection->display_as_individual ?? false,
                    'order' => $subsection->order ?? 0,
                    'fields' => []
                ];
                foreach ($subsection->fields as $field) {
                    $fieldData = [
                        'id' => $field->id,
                        'label' => $field->label,
                        'type' => $field->type,
                        'helper_text' => $field->helper_text,
                        'is_required' => $field->is_required,
                        'score' => $field->score,
                        'weight' => $field->weight,
                        'deduction' => $field->deduction,
                        'options' => $field->options,
                        'min' => $field->min,
                        'max' => $field->max,
                        'step' => $field->step,
                        'color' => $field->color,
                        'order' => $field->order,
                        'answer' => $this->answers[$field->id] ?? null,
                        'is_na' => $this->naFields[$field->id] ?? true,
                        'na_options' => $this->naChecklistOptions[$field->id] ?? [],
                    ];
                    $subsectionData['fields'][] = $fieldData;
                }
                $sectionData['subsections'][] = $subsectionData;
            }
            $submissionData['sections'][] = $sectionData;
        }
        
        // After all sections are processed, add individual subsections as top-level sections
        foreach ($sections->whereNull('parent_section_id') as $section) {
            if ($section->subsections && $section->subsections->count() > 0) {
                foreach ($section->subsections as $subsection) {
                    if ($subsection->display_as_individual ?? false) {
                        // Save individual subsection as a top-level section
                        $individualSectionData = [
                            'id' => $subsection->id,
                            'title' => $subsection->title,
                            'description' => $subsection->description ?? ['en' => '', 'ar' => ''],
                            'weight' => $subsection->weight,
                            'deduction' => 0,
                            'additional_deduction' => 0,
                            'parent_section_id' => $section->id,
                            'display_as_individual' => true,
                            'order' => $subsection->order ?? 0,
                            'subsections' => [],
                            'fields' => []
                        ];
                        
                        // Add fields from the individual subsection
                        foreach ($subsection->fields as $field) {
                            $fieldData = [
                                'id' => $field->id,
                                'label' => $field->label,
                                'type' => $field->type,
                                'helper_text' => $field->helper_text,
                                'is_required' => $field->is_required,
                                'score' => $field->score,
                                'weight' => $field->weight,
                                'deduction' => $field->deduction,
                                'options' => $field->options,
                                'min' => $field->min,
                                'max' => $field->max,
                                'step' => $field->step,
                                'color' => $field->color,
                                'order' => $field->order,
                                'answer' => $this->answers[$field->id] ?? null,
                                'is_na' => $this->naFields[$field->id] ?? true,
                                'na_options' => $this->naChecklistOptions[$field->id] ?? [],
                            ];
                            $individualSectionData['fields'][] = $fieldData;
                        }
                        
                        $submissionData['sections'][] = $individualSectionData;
                    }
                }
            }
        }
        
        if (empty($this->fieldComments) && !empty($submissionData['field_comments'])) {
            $this->fieldComments = $submissionData['field_comments'];
            foreach ($this->fieldComments as $fieldId => $comments) {
                if (!empty($comments)) {
                    $isChecklist = false;
                    foreach ($submissionData['sections'] ?? [] as $section) {
                        foreach ($section['subsections'] ?? [] as $subsection) {
                            foreach ($subsection['fields'] ?? [] as $field) {
                                if ($field['id'] == $fieldId && $field['type'] === 'checklist') {
                                    $isChecklist = true;
                                    break 3;
                                }
                            }
                        }
                    }
                    if ($isChecklist) {
                        $this->showComments[$fieldId] = [];
                        foreach ($comments as $optionKey => $optionComments) {
                            if (!empty($optionComments)) {
                                $optionIndex = str_replace('option_', '', $optionKey);
                                $this->showComments[$fieldId][$optionIndex] = true;
                            }
                        }
                    } else {
                        $this->showComments[$fieldId] = true;
                    }
                }
            }
        }
        if (!$submission) {
            $submission = FormSubmission::create([
                'visit_id' => $this->record->id,
                'form_id' => $this->record->form_id,
                'submission_data' => $submissionData,
                'total_score' => $this->calculatedScore,
            ]);
            if ($this->record->status !== 'completed') {
                $this->record->status = 'in_progress';
                $this->record->save();
            }
        } else {
            $submission->update([
                'submission_data' => $submissionData,
                'total_score' => $this->calculatedScore,
            ]);
        }
    }
    public function canEdit(): bool
    {
        // Cannot edit if locked
        if ($this->isLocked) {
            return false;
        }
        
        // Cannot edit if completed and not super admin
        if ($this->record->status === 'completed') {
            $user = Auth::user();
            return ($user->is_super_admin ?? false);
        }
        
        return true;
    }
    public function canComment(): bool
    {
        if ($this->isLocked) {
            return false;
        }
        // All authenticated admins can comment
        return Auth::check();
    }
    public function isFormSubmitted(): bool
    {
        return $this->record->status === 'completed';
    }
    public function isFormDisabled(): bool
    {
        return $this->isLocked;
    }
    public function isCommentDisabled(): bool
    {
        return $this->isLocked;
    }
    public function isSubmissionStatusSubmitted(): bool
    {
        return $this->record->status === 'completed';
    }
    public function shouldDisableFields(): bool
    {
        // Disable if locked OR if completed and not super admin
        if ($this->isLocked) {
            return true;
        }
        
        if ($this->record->status === 'completed') {
            $user = Auth::user();
            return !($user->is_super_admin ?? false);
        }
        
        return false;
    }
    public function canView(): bool
    {
        return true; // All admins can view
    }
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('downloadPdf')
                ->label(__('Download as PDF'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn () => route('admin.visit.pdf', ['visit' => $this->record->id]))
                ->openUrlInNewTab(),
            Actions\Action::make('calculate')
                ->label(__('Calculate'))
                ->icon('heroicon-o-calculator')
                ->color('info')
                ->action(function () {
                    // Sync Alpine.js values first, then calculate
                    $this->dispatch('sync-alpine-answers-and-calculate');
                    $this->isScoreCalculated = true;
                })
                ->visible(fn () => !$this->isLocked && $this->canEdit()),
            Actions\Action::make('saveAndComplete')
                ->label(__('Save & Complete'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->action('saveSubmission')
                ->visible(fn () => !$this->isLocked && $this->canEdit()),
            Actions\Action::make('saveAsDraft')
                ->label(__('Save as Draft'))
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->action('saveSubmissionAsDraft')
                ->visible(fn () => !$this->isLocked && $this->canEdit()),
            Actions\Action::make('lock')
                ->label(__('Lock Form'))
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->action('lockForm')
                ->requiresConfirmation()
                ->modalHeading(__('Lock Form'))
                ->modalDescription(__('Are you sure you want to lock this form? No one will be able to edit it after locking.'))
                ->visible(fn () => !$this->isLocked && $this->record->status === 'completed')
                ->authorize('lock', arguments: $this->record),
            Actions\Action::make('unlock')
                ->label(__('Unlock Form'))
                ->icon('heroicon-o-lock-open')
                ->color('warning')
                ->action('unlockForm')
                ->requiresConfirmation()
                ->modalHeading(__('Unlock Form'))
                ->modalDescription(__('Are you sure you want to unlock this form? It will become editable again.'))
                ->visible(fn () => $this->isLocked)
                ->authorize('unlock', arguments: $this->record),
        ];
    }
    public function getScoreColor(): string
    {
        if ($this->calculatedScore >= 90) return 'success';
        if ($this->calculatedScore >= 80) return 'info';
        if ($this->calculatedScore >= 70) return 'warning';
        return 'danger';
    }
    public function getSectionScore($section)
    {
        $achievedScore = 0;
        $maxPossibleScore = 0;
        $deductionGroups = [];
        foreach ($section->fields as $field) {
            if (in_array($field->type, ['title', 'subtitle'])) continue;
            if (!($this->naFields[$field->id] ?? true)) continue;
            $answer = $this->getFieldAnswer($field);
            $max = $this->getFieldMaxScore($field);
            $fieldWeight = $field->weight;
            $maxPossibleScore += $fieldWeight;
            $fieldScore = ($max > 0) ? (($answer / $max) * $fieldWeight) : 0;
            $achievedScore += $fieldScore;
            $deduction = $field->deduction ?? 0;
            if ($deduction > 0) {
                if (!isset($deductionGroups[$deduction])) {
                    $deductionGroups[$deduction] = [];
                }
                if (isset($subsectionDeductions[$deduction]))
                    continue;
                if ($answer < $max) {
                    $deductionGroups[$deduction][] = [
                        'answer' => $answer,
                        'max' => $max,
                    ];
                }
            }
        }
        foreach ($section->subsections as $subsection) {
            $subsectionDeductions = [];
            foreach ($subsection->fields as $field) {
                if (in_array($field->type, ['title', 'subtitle'])) continue;
                if (!($this->naFields[$field->id] ?? true)) continue;
                $answer = $this->getFieldAnswer($field);
                $max = $this->getFieldMaxScore($field);
                $fieldWeight = $field->weight;
                $maxPossibleScore += $fieldWeight;
                $fieldScore = ($max > 0) ? (($answer / $max) * $fieldWeight) : 0;
                $achievedScore += $fieldScore;
                $deduction = $field->deduction ?? 0;
                if ($deduction > 0) {
                    if (isset($subsectionDeductions[$deduction]))
                        continue;
                    if (!isset($deductionGroups[$deduction])) {
                        $deductionGroups[$deduction] = [];
                    }
                    if ($answer < $max) {
                        $subsectionDeductions[$deduction] = true;
                        $deductionGroups[$deduction][] = [
                            'answer' => $answer,
                            'max' => $max,
                        ];
                    }
                }
            }
        }
        $sectionDeductions = 0;
        foreach ($deductionGroups as $deductionPercent => $fields) {
            foreach ($fields as $fieldData) {
                if ($fieldData['answer'] < $fieldData['max']) {
                    $sectionDeductions += $deductionPercent;
                }
            }
        }
        $additionalDeduction = (float) ($this->sectionAdditionalDeductions[$section->id] ?? 0);
        $totalSectionDeductions = (float) $sectionDeductions + $additionalDeduction;
        return ($achievedScore / $maxPossibleScore) * 100 - $totalSectionDeductions;
    }
    public function getSubsectionScore($subsection)
    {
        $subsectionWeight = $subsection->weight;
        $totalWeightLoss = 0;
        $deductionGroups = [];
        foreach ($subsection->fields as $field) {
            if (in_array($field->type, ['title', 'subtitle'])) continue;
            if (!($this->naFields[$field->id] ?? true)) continue;
            $answer = $this->getFieldAnswer($field);
            $max = $this->getFieldMaxScore($field);
            $fieldWeight = $field->weight;
            if ($max > 0) {
                $performanceRatio = $answer / $max; // 0.0 to 1.0
                $weightLoss = $fieldWeight * (1 - $performanceRatio);
                $totalWeightLoss += $weightLoss;
            } else {
                $totalWeightLoss += $fieldWeight;
            }
            $deduction = $field->deduction ?? 0;
            if ($deduction > 0) {
                if (!isset($deductionGroups[$deduction])) {
                    $deductionGroups[$deduction] = [];
                }
                $deductionGroups[$deduction][] = [
                    'answer' => $answer,
                    'max' => $max,
                ];
            }
        }
        $subsectionDeductions = 0;
        foreach ($deductionGroups as $deductionPercent => $fields) {
            foreach ($fields as $fieldData) {
                if ($fieldData['answer'] < $fieldData['max']) {
                    $subsectionDeductions += $deductionPercent;
                    break; // Apply this deduction only once
                }
            }
        }
        $finalScore = $subsectionWeight - $totalWeightLoss - $subsectionDeductions;
        return max(0, $finalScore); // Ensure non-negative
    }
    public function getScoreLabel(): string
    {
        if ($this->calculatedScore >= 90) return __('Excellent');
        if ($this->calculatedScore >= 80) return __('Good');
        if ($this->calculatedScore >= 70) return __('Needs Improvement');
        return __('Poor');
    }
    public function setPassStatus(): void
    {
        if ($this->isLocked) {
            Notification::make()
                ->title(__('Form is Locked'))
                ->body(__('Cannot modify locked form'))
                ->warning()
                ->send();
            return;
        }
        $this->passFailStatus = 'pass';
        Notification::make()
            ->title(__('Status Updated'))
            ->body(__('Pass/Fail status set to Pass'))
            ->success()
            ->send();
    }
    public function setFailStatus(): void
    {
        if ($this->isLocked) {
            Notification::make()
                ->title(__('Form is Locked'))
                ->body(__('Cannot modify locked form'))
                ->warning()
                ->send();
            return;
        }
        $this->passFailStatus = 'fail';
        Notification::make()
            ->title(__('Status Updated'))
            ->body(__('Pass/Fail status set to Fail'))
            ->warning()
            ->send();
    }
    public function getPassFailLabel(): string
    {
        if ($this->passFailStatus === null) {
            return __('Not Set');
        }
        return $this->passFailStatus === 'pass' ? __('Pass') : __('Fail');
    }
    public function getPassFailColor(): string
    {
        if ($this->passFailStatus === null) {
            return 'gray';
        }
        return $this->passFailStatus === 'pass' ? 'success' : 'danger';
    }
    public function getAutoPassFailStatus(): string
    {
        if (!$this->record->hasSubmission()) {
            return 'pending';
        }
        $totalScore = $this->totalScore;
        $passThreshold = 70; // Pass if score is 70% or higher
        return $totalScore >= $passThreshold ? 'pass' : 'fail';
    }
    public function getCommentCount($fieldId, $optionIndex = null): int
    {
        return count($this->getFieldComments($fieldId, $optionIndex));
    }

    public function hasComments($fieldId): bool
    {
        return $this->getCommentCount($fieldId) > 0;
    }

    public function hasOptionComments($fieldId, $optionIndex): bool
    {
        return $this->getCommentCount($fieldId, $optionIndex) > 0;
    }

    public function getFieldComments($fieldId, $optionIndex = null): array
    {
        if ($optionIndex !== null) {
            return $this->fieldComments[$fieldId]["option_{$optionIndex}"] ?? [];
        }
        $fieldComments = $this->fieldComments[$fieldId] ?? [];
        if (isset($fieldComments[0])) {
            return $fieldComments;
        }
        return array_filter($fieldComments, function($key) {
            return !str_starts_with($key, 'option_');
        }, ARRAY_FILTER_USE_KEY);
    }
    public function getAllComments(): array
    {
        $comments = [];
        foreach ($this->fieldComments as $fieldId => $fieldComments) {
            if (!empty($fieldComments)) {
                $field = null;
                foreach ($this->record->form->sections as $section) {
                    foreach ($section->fields as $sectionField) {
                        if ($sectionField->id == $fieldId) {
                            $field = $sectionField;
                            break 2;
                        }
                    }
                    if ($section->subsections) {
                        foreach ($section->subsections as $subsection) {
                            foreach ($subsection->fields as $subsectionField) {
                                if ($subsectionField->id == $fieldId) {
                                    $field = $subsectionField;
                                    break 3;
                                }
                            }
                        }
                    }
                }
                $fieldLabel = $field ? (is_array($field->label) ? ($field->label['en'] ?? 'Unknown Field') : $field->label) : "Field ID: {$fieldId}";
                $latestComment = end($fieldComments);
                $comments[] = [
                    'field_id' => $fieldId,
                    'field_label' => $fieldLabel,
                    'comment' => $latestComment['text'] ?? '',
                    'count' => count($fieldComments)
                ];
            }
        }
        return $comments;
    }
    public function scrollToField($fieldId): void
    {
        $this->dispatch('scroll-to-field', fieldId: $fieldId);
    }
    public function removeComment($fieldId, $commentIndex, $optionIndex = null): void
    {
        if (!$this->canComment()) {
            Notification::make()
                ->title(__('Permission Denied'))
                ->body(__('Cannot remove comments from a locked form'))
                ->danger()
                ->send();
            return;
        }
        try {
            if ($optionIndex !== null) {
                if (isset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex])) {
                    $comment = $this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex];
                    if (!empty($comment['attachments'])) {
                        foreach ($comment['attachments'] as $attachment) {
                            if (isset($attachment['file_path'])) {
                                Storage::disk('public')->delete($attachment['file_path']);
                            }
                        }
                    }
                    unset($this->fieldComments[$fieldId]["option_{$optionIndex}"][$commentIndex]);
                    $this->fieldComments[$fieldId]["option_{$optionIndex}"] = 
                        array_values($this->fieldComments[$fieldId]["option_{$optionIndex}"]);
                    if (empty($this->fieldComments[$fieldId]["option_{$optionIndex}"])) {
                        $this->showComments[$fieldId][$optionIndex] = false;
                    }
                }
            } else {
                if (isset($this->fieldComments[$fieldId][$commentIndex])) {
                    $comment = $this->fieldComments[$fieldId][$commentIndex];
                    if (!empty($comment['attachments'])) {
                        foreach ($comment['attachments'] as $attachment) {
                            if (isset($attachment['file_path'])) {
                                Storage::disk('public')->delete($attachment['file_path']);
                            }
                        }
                    }
                    unset($this->fieldComments[$fieldId][$commentIndex]);
                    $this->fieldComments[$fieldId] = array_values($this->fieldComments[$fieldId]);
                    if (empty($this->fieldComments[$fieldId])) {
                        $this->showComments[$fieldId] = false;
                    }
                }
            }
            $this->saveCommentsToDatabase();
            Notification::make()
                ->title(__('Comment Removed'))
                ->body(__('Comment has been removed successfully'))
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Failed to remove comment: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    public function lockForm(): void
    {
        // Policy check is handled by the authorize() method on the action
        // No manual permission check needed here
        $this->isLocked = true;
        $submission = $this->record->formSubmission;
        if ($submission) {
            $submissionData = $submission->submission_data ?? [];
            $submissionData['is_locked'] = true;
            $submission->update([
                'submission_data' => $submissionData,
                'manually_locked' => true
            ]);
        }
        Notification::make()
            ->title(__('Form Locked'))
            ->body(__('Form has been locked and cannot be edited'))
            ->success()
            ->send();
    }
    public function unlockForm(): void
    {
        if (!(Auth::user()->is_super_admin ?? false)) {
            Notification::make()
                ->title(__('Permission Denied'))
                ->body(__('Only super admins can unlock forms'))
                ->danger()
                ->send();
            return;
        }
        $this->isLocked = false;
        $submission = $this->record->formSubmission;
        if ($submission) {
            $submissionData = $submission->submission_data ?? [];
            $submissionData['is_locked'] = false;
            $submission->update([
                'submission_data' => $submissionData,
                'manually_locked' => true
            ]);
        }
        Notification::make()
            ->title(__('Form Unlocked'))
            ->body(__('Form has been unlocked and can be edited'))
            ->success()
            ->send();
    }
    public function getCommenterName($comment): string
    {
        if (!isset($comment['commenter_id']) || !isset($comment['commenter_type'])) {
            return __('Unknown');
        }
        
        $commenterType = $comment['commenter_type'];
        $commenterId = $comment['commenter_id'];
        $cacheKey = $commenterType . '_' . $commenterId;
        
        // Check cache first
        if (isset($this->commenterCache[$cacheKey])) {
            return $this->commenterCache[$cacheKey];
        }
        
        try {
            if ($commenterType === 'App\\Models\\Admin') {
                $admin = \App\Models\Admin::find($commenterId);
                $name = $admin ? $admin->name : __('Unknown Admin');
            } elseif ($commenterType === 'App\\Models\\Manager\\Manager') {
                $manager = \App\Models\Manager\Manager::find($commenterId);
                $name = $manager ? $manager->name : __('Unknown Manager');
            } else {
                $modelName = class_basename($commenterType);
                $name = $modelName . ' #' . $commenterId;
            }
            
            // Cache the result
            $this->commenterCache[$cacheKey] = $name;
            return $name;
        } catch (\Exception $e) {
            return __('Unknown');
        }
    }
    
    /**
     * Check if we should filter fields (only for completed visits with submissions)
     */
    public function shouldFilterFields(): bool
    {
        // Don't filter if form setting says to show all fields
        if ($this->record->form->show_all_fields_in_submission ?? false) {
            return false;
        }
        return $this->record->status === 'completed' && $this->record->hasSubmission();
    }
    
    /**
     * Check if a field should be shown (has comments or incomplete score)
     */
    public function shouldShowField($field): bool
    {
        // Always show all fields if filtering is disabled
        if (!$this->shouldFilterFields()) {
            return true;
        }
        
        // Skip if marked as N/A
        if (!($this->naFields[$field->id] ?? true)) {
            return false;
        }
        
        // Show if field has comments
        if ($this->hasComments($field->id)) {
            return true;
        }
        
        // Show if score is less than max (incomplete)
        $answer = $this->getFieldAnswerForFiltering($field);
        $maxScore = $this->getFieldMaxScoreForFiltering($field);
        if ($answer < $maxScore) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if subsection has any visible fields
     */
    public function subsectionHasVisibleFields($subsection): bool
    {
        // Always show all if filtering is disabled
        if (!$this->shouldFilterFields()) {
            return true;
        }
        
        foreach ($subsection->fields as $field) {
            if ($field->type === 'title' || $field->type === 'subtitle') {
                continue;
            }
            if ($this->shouldShowField($field)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if section has any visible content
     */
    public function sectionHasVisibleContent($section): bool
    {
        // Always show all if filtering is disabled
        if (!$this->shouldFilterFields()) {
            return true;
        }
        
        // Check section-level fields
        foreach ($section->fields as $field) {
            if ($field->type === 'title' || $field->type === 'subtitle') {
                continue;
            }
            if ($this->shouldShowField($field)) {
                return true;
            }
        }
        
        // Check subsections
        $nonIndividualSubsections = $section->subsections->where('display_as_individual', false);
        if ($nonIndividualSubsections->count() === 0) {
            return false;
        }
        foreach ($nonIndividualSubsections as $subsection) {
            if ($this->subsectionHasVisibleFields($subsection)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get field answer value for filtering (simpler logic than score calculation)
     */
    private function getFieldAnswerForFiltering($field)
    {
        if ($field->type === 'checklist') {
            $answer = $this->answers[$field->id] ?? [];
            return is_array($answer) ? array_sum($answer) : 0;
        }
        return $this->answers[$field->id] ?? 0;
    }
    
    /**
     * Get field max score for filtering
     */
    private function getFieldMaxScoreForFiltering($field)
    {
        if ($field->type === 'checklist') {
            $options = $field->options ?? [];
            return count($options); // Count of all options
        }
        if ($field->type === 'number-range') {
            return (float)($field->max ?? 0);
        }
        if ($field->type === 'boolean') {
            return 1;
        }
        return $field->max_score ?? 0;
    }
    
    /**
     * Filter consecutive title/subtitle fields to keep only the last one before an actual visible field
     */
    protected function filterConsecutiveTitles($fields): \Illuminate\Support\Collection
    {
        $filtered = collect([]);
        $lastTitleOrSubtitle = null;
        
        foreach ($fields as $field) {
            if ($field->type === 'title' || $field->type === 'subtitle') {
                // Store this title/subtitle, but don't add it yet
                $lastTitleOrSubtitle = $field;
            } else {
                // This is an actual field - check if it will be visible
                if ($this->shouldShowField($field)) {
                    // Add the stored title/subtitle if we have one
                    if ($lastTitleOrSubtitle !== null) {
                        $filtered->push($lastTitleOrSubtitle);
                        $lastTitleOrSubtitle = null;
                    }
                    // Add the actual field
                    $filtered->push($field);
                }
                // If field won't be shown, don't add it or the title/subtitle
            }
        }
        
        return $filtered;
    }
    
    /**
     * Get sections for rendering: use snapshot if submission exists, otherwise use current form structure
     */
    public function getSectionsForRendering(): \Illuminate\Support\Collection
    {
        if ($this->record->hasFormData() && isset($this->record->formSubmission->submission_data['sections'])) {
            // Use snapshot: convert arrays to objects
            $sections = $this->record->formSubmission->submission_data['sections'];
            return $this->convertSnapshotSectionsToObjects($sections);
        }
        
        // Use current database structure
        return $this->record->form->sections;
    }
    
    /**
     * Convert snapshot sections (arrays) to objects that mimic Eloquent models
     */
    protected function convertSnapshotSectionsToObjects(array $sectionsArray): \Illuminate\Support\Collection
    {
        $individualSubsections = collect([]);
        
        $sections = collect($sectionsArray)->map(function ($sectionData) use (&$individualSubsections) {
            $section = (object) [
                'id' => $sectionData['id'],
                'title' => $sectionData['title'] ?? [],
                'description' => !empty($sectionData['description']) && is_array($sectionData['description']) ? $sectionData['description'] : ['en' => '', 'ar' => ''],
                'weight' => $sectionData['weight'],
                'deduction' => $sectionData['deduction'] ?? 0,
                'order' => $sectionData['order'] ?? 0,
                'parent_section_id' => $sectionData['parent_section_id'] ?? null,
                'display_as_individual' => $sectionData['display_as_individual'] ?? false,
                'subsections' => collect($sectionData['subsections'] ?? [])
                    ->map(function ($subsectionData) use (&$individualSubsections, $sectionData) {
                        $subsection = (object) [
                            'id' => $subsectionData['id'],
                            'title' => $subsectionData['title'] ?? [],
                            'description' => !empty($subsectionData['description']) && is_array($subsectionData['description']) ? $subsectionData['description'] : ['en' => '', 'ar' => ''],
                            'weight' => $subsectionData['weight'],
                            'order' => $subsectionData['order'] ?? 0,
                            'display_as_individual' => $subsectionData['display_as_individual'] ?? false,
                            'parent_section_id' => $sectionData['id'],
                            'fields' => collect($subsectionData['fields'] ?? [])->map(function ($fieldData) {
                                // Remove 'comments' from field data - we use field_comments at top level
                                unset($fieldData['comments']);
                                return (object) $fieldData;
                            })
                        ];
                        // Ensure fields can be counted
                        $subsection->fields = $subsection->fields ?? collect([]);
                        
                        // Collect individual subsections to add to top level
                        if ($subsectionData['display_as_individual'] ?? false) {
                            // Add empty subsections collection for individual subsections
                            // so they can be treated like sections at the top level
                            $subsection->subsections = collect([]);
                            $individualSubsections->push($subsection);
                        }
                        
                        return $subsection;
                    })
                    // Exclude individual subsections - they'll be shown separately at the top level
                    ->filter(fn($subsection) => !($subsection->display_as_individual ?? false)),
                'fields' => collect($sectionData['fields'] ?? [])->map(function ($fieldData) {
                    // Remove 'comments' from field data - we use field_comments at top level
                    unset($fieldData['comments']);
                    return (object) $fieldData;
                })
            ];
            
            // Ensure subsections and fields can be counted
            $section->subsections = $section->subsections ?? collect([]);
            $section->fields = $section->fields ?? collect([]);
            
            return $section;
        });
        
        // Add individual subsections to the top-level collection
        return $sections->concat($individualSubsections);
    }

    /**
     * Get Score Analysis data - section names and scores for completed submissions
     * 
     * @return array Array of sections with names and scores as percentages
     */
    public function getScoreAnalysisData(): array
    {
        // Only show for completed submissions
        if ($this->record->status !== 'completed' || !$this->record->hasSubmission()) {
            return [];
        }

        $submission = $this->record->formSubmission;
        if (!$submission || !$submission->submission_data) {
            return [];
        }

        $submissionData = $submission->submission_data;
        
        // Load answers, naFields, and sectionAdditionalDeductions from submission data
        $savedAnswers = [];
        $savedNaFields = [];
        $savedNaChecklistOptions = [];
        $savedSectionAdditionalDeductions = [];
        
        foreach ($submissionData['sections'] ?? [] as $section) {
            if (isset($section['additional_deduction'])) {
                $savedSectionAdditionalDeductions[$section['id']] = $section['additional_deduction'];
            }
            
            // Process subsection fields
            foreach ($section['subsections'] ?? [] as $subsection) {
                foreach ($subsection['fields'] ?? [] as $field) {
                    $fieldId = $field['id'];
                    if (isset($field['answer'])) {
                        $savedAnswers[$fieldId] = $field['answer'];
                    }
                    if (isset($field['is_na'])) {
                        $savedNaFields[$fieldId] = $field['is_na'];
                    }
                    if (isset($field['na_options'])) {
                        $savedNaChecklistOptions[$fieldId] = $field['na_options'];
                    }
                }
            }
            
            // Process section-level fields
            foreach ($section['fields'] ?? [] as $field) {
                $fieldId = $field['id'];
                if (isset($field['answer'])) {
                    $savedAnswers[$fieldId] = $field['answer'];
                }
                if (isset($field['is_na'])) {
                    $savedNaFields[$fieldId] = $field['is_na'];
                }
                if (isset($field['na_options'])) {
                    $savedNaChecklistOptions[$fieldId] = $field['na_options'];
                }
            }
        }

        // Get sections (handles snapshot vs current structure)
        $sections = $this->getSectionsForRendering();
        
        // Determine which language to use for section names
        $formLanguages = $this->record->form->languages ?? [];
        $enabledLanguages = [];
        foreach ($formLanguages as $langCode => $enabled) {
            if ($enabled) {
                $enabledLanguages[] = $langCode;
            }
        }
        // If form has only one language, use it; otherwise use app locale
        $languageForSectionName = (count($enabledLanguages) === 1) ? $enabledLanguages[0] : app()->getLocale();
        
        // Calculate scores for top-level sections only
        $scoreAnalysis = [];
        foreach ($sections->whereNull('parent_section_id') as $section) {
            $sectionScore = $this->calculateSectionScoreFromData($section, $savedAnswers, $savedNaFields, $savedNaChecklistOptions, $savedSectionAdditionalDeductions);
            
            // Get localized section name
            $sectionName = is_array($section->title) 
                ? ($section->title[$languageForSectionName] ?? $section->title['en'] ?? 'Untitled Section')
                : ($section->title ?? 'Untitled Section');
            
            // Calculate deduction for this section
            $sectionDeduction = $this->calculateSectionDeductionFromData($section, $savedAnswers, $savedNaFields, $savedNaChecklistOptions, $savedSectionAdditionalDeductions);
            
            $scoreAnalysis[] = [
                'section_name' => $sectionName,
                'score' => round(max(0, min(100, $sectionScore)), 2), // Ensure 0-100 range
                'deduction' => round($sectionDeduction, 2),
            ];
        }

        return $scoreAnalysis;
    }

    /**
     * Calculate section deduction from saved submission data
     * 
     * @param object $section Section object
     * @param array $answers Saved answers from submission data
     * @param array $naFields Saved naFields from submission data
     * @param array $naChecklistOptions Saved naChecklistOptions from submission data
     * @param array $sectionAdditionalDeductions Saved section additional deductions
     * @return float Section deduction as percentage
     */
    protected function calculateSectionDeductionFromData($section, array $answers, array $naFields, array $naChecklistOptions, array $sectionAdditionalDeductions): float
    {
        $deductionGroups = [];
        
        // Process section-level fields
        foreach ($section->fields as $field) {
            if (in_array($field->type, ['title', 'subtitle'])) continue;
            if (!($naFields[$field->id] ?? true)) continue;
            
            $answer = $this->getFieldAnswerFromData($field, $answers, $naChecklistOptions);
            $max = $this->getFieldMaxScoreFromData($field);
            
            $deduction = $field->deduction ?? 0;
            if ($deduction > 0) {
                if (!isset($deductionGroups[$deduction])) {
                    $deductionGroups[$deduction] = [];
                }
                if ($answer < $max) {
                    $deductionGroups[$deduction][] = [
                        'answer' => $answer,
                        'max' => $max,
                    ];
                }
            }
        }
        
        // Process subsections
        foreach ($section->subsections as $subsection) {
            $subsectionDeductions = [];
            foreach ($subsection->fields as $field) {
                if (in_array($field->type, ['title', 'subtitle'])) continue;
                if (!($naFields[$field->id] ?? true)) continue;
                
                $answer = $this->getFieldAnswerFromData($field, $answers, $naChecklistOptions);
                $max = $this->getFieldMaxScoreFromData($field);
                
                $deduction = $field->deduction ?? 0;
                if ($deduction > 0) {
                    if (isset($subsectionDeductions[$deduction]))
                        continue;
                    if (!isset($deductionGroups[$deduction])) {
                        $deductionGroups[$deduction] = [];
                    }
                    if ($answer < $max) {
                        $subsectionDeductions[$deduction] = true;
                        $deductionGroups[$deduction][] = [
                            'answer' => $answer,
                            'max' => $max,
                        ];
                    }
                }
            }
        }
        
        // Calculate deductions
        $sectionDeductions = 0;
        foreach ($deductionGroups as $deductionPercent => $fields) {
            foreach ($fields as $fieldData) {
                if ($fieldData['answer'] < $fieldData['max']) {
                    $sectionDeductions += $deductionPercent;
                }
            }
        }
        
        $additionalDeduction = (float) ($sectionAdditionalDeductions[$section->id] ?? 0);
        $totalSectionDeductions = (float) $sectionDeductions + $additionalDeduction;
        
        return $totalSectionDeductions;
    }

    /**
     * Calculate section score from saved submission data
     * 
     * @param object $section Section object
     * @param array $answers Saved answers from submission data
     * @param array $naFields Saved naFields from submission data
     * @param array $naChecklistOptions Saved naChecklistOptions from submission data
     * @param array $sectionAdditionalDeductions Saved section additional deductions
     * @return float Section score as percentage
     */
    protected function calculateSectionScoreFromData($section, array $answers, array $naFields, array $naChecklistOptions, array $sectionAdditionalDeductions): float
    {
        $achievedScore = 0;
        $maxPossibleScore = 0;
        $deductionGroups = [];
        
        // Process section-level fields
        foreach ($section->fields as $field) {
            if (in_array($field->type, ['title', 'subtitle'])) continue;
            if (!($naFields[$field->id] ?? true)) continue;
            
            $answer = $this->getFieldAnswerFromData($field, $answers, $naChecklistOptions);
            $max = $this->getFieldMaxScoreFromData($field);
            $fieldWeight = $field->weight;
            $maxPossibleScore += $fieldWeight;
            $fieldScore = ($max > 0) ? (($answer / $max) * $fieldWeight) : 0;
            $achievedScore += $fieldScore;
            
            $deduction = $field->deduction ?? 0;
            if ($deduction > 0) {
                if (!isset($deductionGroups[$deduction])) {
                    $deductionGroups[$deduction] = [];
                }
                if ($answer < $max) {
                    $deductionGroups[$deduction][] = [
                        'answer' => $answer,
                        'max' => $max,
                    ];
                }
            }
        }
        
        // Process subsections
        foreach ($section->subsections as $subsection) {
            $subsectionDeductions = [];
            foreach ($subsection->fields as $field) {
                if (in_array($field->type, ['title', 'subtitle'])) continue;
                if (!($naFields[$field->id] ?? true)) continue;
                
                $answer = $this->getFieldAnswerFromData($field, $answers, $naChecklistOptions);
                $max = $this->getFieldMaxScoreFromData($field);
                $fieldWeight = $field->weight;
                $maxPossibleScore += $fieldWeight;
                $fieldScore = ($max > 0) ? (($answer / $max) * $fieldWeight) : 0;
                $achievedScore += $fieldScore;
                
                $deduction = $field->deduction ?? 0;
                if ($deduction > 0) {
                    if (isset($subsectionDeductions[$deduction]))
                        continue;
                    if (!isset($deductionGroups[$deduction])) {
                        $deductionGroups[$deduction] = [];
                    }
                    if ($answer < $max) {
                        $subsectionDeductions[$deduction] = true;
                        $deductionGroups[$deduction][] = [
                            'answer' => $answer,
                            'max' => $max,
                        ];
                    }
                }
            }
        }
        
        // Calculate deductions
        $sectionDeductions = 0;
        foreach ($deductionGroups as $deductionPercent => $fields) {
            foreach ($fields as $fieldData) {
                if ($fieldData['answer'] < $fieldData['max']) {
                    $sectionDeductions += $deductionPercent;
                }
            }
        }
        
        $additionalDeduction = (float) ($sectionAdditionalDeductions[$section->id] ?? 0);
        $totalSectionDeductions = (float) $sectionDeductions + $additionalDeduction;
        
        if ($maxPossibleScore > 0) {
            return (($achievedScore / $maxPossibleScore) * 100) - $totalSectionDeductions;
        }
        
        return 100; // If no scoreable fields, consider it complete
    }

    /**
     * Get field answer from saved submission data
     */
    protected function getFieldAnswerFromData($field, array $answers, array $naChecklistOptions)
    {
        $answer = $answers[$field->id] ?? null;
        
        if ($field->type === 'boolean') {
            // Normalize boolean answer: handle true/false, '1'/'0', 1/0, etc.
            if ($answer === null || $answer === '' || $answer === false || $answer === '0' || $answer === 0) {
                return 0;
            }
            return 1;
        }
        
        if ($answer === null || $answer === '') {
            return $this->getFieldMaxScoreFromData($field);
        }
        
        switch ($field->type) {
            case 'number-range':
                return (float)$answer;
            case 'checklist':
                $allOptions = collect($field->options ?? []);
                $selectedValues = is_array($answer) ? $answer : [];
                $naOptions = $naChecklistOptions[$field->id] ?? [];
                
                // Filter out N/A options
                $applicableOptions = $allOptions->filter(function($option, $index) use ($naOptions) {
                    return !($naOptions[$index] ?? false);
                });
                
                // If all options are N/A, give full score
                if ($applicableOptions->isEmpty()) {
                    return $field->score ?? 0;
                }
                
                // Count only non-N/A checked options
                $checkedCount = 0;
                foreach ($selectedValues as $index => $value) {
                    if (!($naOptions[$index] ?? false) && $value == 1) {
                        $checkedCount++;
                    }
                }
                
                return ($checkedCount === $applicableOptions->count()) ? ($field->score ?? 0) : 0;
            default:
                return 0;
        }
    }

    /**
     * Get field max score from field data
     */
    protected function getFieldMaxScoreFromData($field)
    {
        switch ($field->type) {
            case 'boolean':
                return 1;
            case 'number-range':
                return (float)($field->max ?? 100);
            case 'checklist':
                return $field->score ?? 0;
            default:
                return 1;
        }
    }
}
