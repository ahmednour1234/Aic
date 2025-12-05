<?php

namespace App\Filament\Client\Resources\VisitResource\Pages;

use App\Filament\Client\Resources\VisitResource;
use App\Helpers\ImageCompressor;
use App\Models\Admin;
use App\Models\FormSubmission;
use App\Models\Language;
use App\Models\Manager\Manager;
use App\Models\User;
use App\Notifications\ClientCommentAddedNotification;
use App\Notifications\FormSubmittedNotification;
use Exception;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;


class ViewSubmission extends ViewRecord
{
    protected static string $resource = VisitResource::class;
    protected static string $view = 'filament.client.resources.visit-resource.pages.view-submission';
    public $answers = [];
    public $naFields = [];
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
        
        // Check if we have existing submission data
        if ($this->record->hasFormData()) {
            // Use snapshot data - no need to load form structure
            $this->record->load(['formSubmission']);
            $this->initializeLanguages();
            $this->loadSubmissionData();
        } else {
            // New submission - load form structure
            $this->record->load([
                'form.sections' => function ($query) {
                    $query->orderBy('order');
                },
                'form.sections.subsections' => function ($query) {
                    $query->orderBy('order');
                },
                'form.sections.subsections.fields' => function ($query) {
                    $query->orderBy('order');
                },
                'form.sections.fields' => function ($query) {
                    $query->orderBy('order');
                },
                'formSubmission'
            ]);
            
            if (!$this->record->form) {
                Notification::make()
                    ->title(__('No Form Attached'))
                    ->body(__('This visit does not have a form attached.'))
                    ->warning()
                    ->send();
                return;
            }
            
            $this->initializeLanguages();
            $this->loadSubmissionData();
        }
        
        $this->handleAutoScroll();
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
                $this->showComments[$commentField][str_replace('option_', '', $commentOption)] = true;
            } else {
                // For regular fields
                $this->showComments[$commentField] = true;
            }
        }
    }

    public function initializeLanguages(): void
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
            $languages = Language::whereIn('locale', $enabledLanguageCodes)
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

    public function loadSubmissionData(): void
    {
        $submission = $this->record->formSubmission;
        if ($submission && $submission->submission_data) {
            $submissionData = $submission->submission_data;
            $this->answers = [];
            $this->naFields = [];
            $this->sectionAdditionalDeductions = [];
            $this->showComments = [];
            $this->newComment = [];
            $this->fieldComments = $submissionData['field_comments'] ?? [];
            $this->isLocked = $submissionData['is_locked'] ?? false;
            foreach ($this->fieldComments as $fieldId => $comments) {
                if (!empty($comments) && is_array($comments)) {
                    // Detect field type from comment structure instead of DB lookup
                    $firstKey = array_key_first($comments);
                    if (is_string($firstKey) && str_starts_with($firstKey, 'option_')) {
                        // Checklist field
                        $this->showComments[$fieldId] = [];
                        foreach ($comments as $optionKey => $optionComments) {
                            if (!empty($optionComments)) {
                                $optionIndex = str_replace('option_', '', $optionKey);
                                $this->showComments[$fieldId][$optionIndex] = true;
                            }
                        }
                    } else {
                        // Regular field
                        $this->showComments[$fieldId] = true;
                    }
                }
            }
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
                    }
                }
            }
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
                $deductionGroups[$deduction][] = [
                    'answer' => $answer,
                    'max' => $max,
                ];
            }
        }
        foreach ($section->subsections as $subsection) {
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
                    if (!isset($deductionGroups[$deduction])) {
                        $deductionGroups[$deduction] = [];
                    }
                    $deductionGroups[$deduction][] = [
                        'answer' => $answer,
                        'max' => $max,
                    ];
                }
            }
        }
        $sectionDeductions = 0;
        foreach ($deductionGroups as $deductionPercent => $fields) {
            foreach ($fields as $fieldData) {
                if ($fieldData['answer'] < $fieldData['max']) {
                    $sectionDeductions += $deductionPercent;
                    break; // Apply this deduction only once
                }
            }
        }
        $additionalDeduction = (float)($this->sectionAdditionalDeductions[$section->id] ?? 0);
        $totalSectionDeductions = (float)$sectionDeductions + $additionalDeduction;
        $finalScore = $achievedScore - $totalSectionDeductions;
        if ($maxPossibleScore > 0) {
            return ($finalScore / $maxPossibleScore) * 100;
        }
        return 100; // If no scoreable fields, consider it complete
    }

    public function getFieldAnswer($field)
    {
        $answer = $this->answers[$field->id] ?? null;
        if ($field->type === 'boolean') {
            return $answer ? 1 : 0;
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
                $checkedCount = count(array_filter($selectedValues, fn($value) => $value == 1));
                return ($checkedCount === count($allOptions)) ? $field->score : 0;
            default:
                return 0;
        }
    }

    public function getFieldMaxScore($field)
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

    public function hasOptionComments($fieldId, $optionIndex): bool
    {
        return isset($this->fieldComments[$fieldId]["option_{$optionIndex}"]) && !empty($this->fieldComments[$fieldId]["option_{$optionIndex}"]);
    }

    public function getCommenterName($comment): string
    {
        if (!isset($comment['commenter_id']) || !isset($comment['commenter_type'])) {
            return __('Unknown');
        }
        $commenterType = $comment['commenter_type'];
        $commenterId = $comment['commenter_id'];
        try {
            if ($commenterType === 'App\\Models\\Admin') {
                $admin = Admin::find($commenterId);
                return $admin ? $admin->name : __('Unknown Admin');
            } elseif ($commenterType === 'App\\Models\\Manager\\Manager') {
                $manager = Manager::find($commenterId);
                return $manager ? $manager->name : __('Unknown Manager');
            } else {
                $modelName = class_basename($commenterType);
                return $modelName . ' #' . $commenterId;
            }
        } catch (Exception $e) {
            return __('Unknown');
        }
    }

    public function getCommentCount($fieldId, $optionIndex = null): int
    {
        if ($optionIndex !== null) {
            return count($this->fieldComments[$fieldId]["option_{$optionIndex}"] ?? []);
        }
        $fieldComments = $this->fieldComments[$fieldId] ?? [];
        if (isset($fieldComments[0])) {
            return count($fieldComments);
        }
        return count(array_filter($fieldComments, function ($key) {
            return !str_starts_with($key, 'option_');
        }, ARRAY_FILTER_USE_KEY));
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
        return array_filter($fieldComments, function ($key) {
            return !str_starts_with($key, 'option_');
        }, ARRAY_FILTER_USE_KEY);
    }

    protected function saveCommentsToDatabase(): void
    {
        $submission = $this->record->formSubmission;
        $isNewSubmission = false;
        if (!$submission) {
            $submissionData = [
                'answers' => $this->answers,
                'na_fields' => $this->naFields,
                'field_comments' => $this->fieldComments,
                'section_additional_deductions' => $this->sectionAdditionalDeductions,
                'is_locked' => $this->isLocked ?? false,
            ];
            $submission = FormSubmission::create([
                'visit_id' => $this->record->id,
                'form_id' => $this->record->form_id,
                'submission_data' => $submissionData,
                'total_score' => $this->calculatedScore,
            ]);
            $this->record->formSubmission()->associate($submission);
            $this->record->save();
            $isNewSubmission = true;
        } else {
            $submissionData = $submission->submission_data ?? [];
            $submissionData['field_comments'] = $this->fieldComments;
            $submission->update([
                'submission_data' => $submissionData
            ]);
        }
        if ($isNewSubmission) {
            $branchId = $this->record->branch_id;
            $managers = Manager::whereHas('branches', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })->get();
            NotificationFacade::send($managers, new FormSubmittedNotification($this->record));
        }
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

    public function addComment($fieldId, $optionIndex = null): void
    {
        if (!$this->canComment()) {
            Notification::make()
                ->title(__('Permission Denied'))
                ->body(__('Only authorized users can add comments'))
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
            $clientName = $this->record->client->name ?? 'Client';
            $admins = Admin::where(function ($query) use ($branchId) {
                $query->where('is_super_admin', true)
                    ->orWhereHas('branches', function ($q) use ($branchId) {
                        $q->where('branch_id', $branchId);
                    });
            })->get();
            NotificationFacade::send($admins, new ClientCommentAddedNotification($this->record, $commentText, $clientName, $fieldId, $optionIndex));
            Notification::make()
                ->title(__('Comment Added'))
                ->body(__('Comment has been added successfully'))
                ->success()
                ->send();
        } catch (Exception $e) {
            Notification::make()
                ->title(__('Error'))
                ->body(__('Failed to add comment: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function canComment(): bool
    {
        if ($this->isLocked) {
            return false;
        }
        $manager = auth()->guard('manager')->user();
        if (!$manager) {
            return false;
        }
        return $manager->branches()->where('branch_id', $this->record->branch_id)->exists();
    }

    public function downloadFile($filePath): BinaryFileResponse
    {
        return response()->download(storage_path("app/public/{$filePath}"));
    }

    public function canView(): bool
    {
        $manager = auth()->guard('manager')->user();
        return $manager->branches()->where('branch_id', $this->record->branch_id)->exists();
    }

    public function getScoreColor(): string
    {
        if ($this->calculatedScore >= 90) return 'success';
        if ($this->calculatedScore >= 80) return 'info';
        if ($this->calculatedScore >= 70) return 'warning';
        return 'danger';
    }

    public function getScoreLabel(): string
    {
        if ($this->calculatedScore >= 90) return __('Excellent');
        if ($this->calculatedScore >= 80) return __('Good');
        if ($this->calculatedScore >= 70) return __('Needs Improvement');
        return __('Poor');
    }

    public function hasComments($fieldId): bool
    {
        $fieldComments = $this->fieldComments[$fieldId] ?? [];
        if (isset($fieldComments[0])) {
            return !empty($fieldComments);
        }
        foreach ($fieldComments as $key => $value) {
            if (!empty($value)) {
                return true;
            }
        }
        return false;
    }

    public function sectionHasVisibleContent($section): bool
    {
        foreach ($section->fields as $field) {
            if ($field->type === 'title' || $field->type === 'subtitle') {
                continue;
            }
            if ($this->shouldShowField($field)) {
                return true;
            }
        }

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

    public function shouldFilterFields(): bool
    {
        // Don't filter if form setting says to show all fields
        if ($this->record->form->show_all_fields_in_submission ?? false) {
            return false;
        }
        return $this->record->status === 'completed' && $this->record->hasSubmission();
    }
    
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
        if ($this->hasComments($field->id)) {
            return true;
        }
        $answer = $this->getFieldAnswer($field);
        $maxScore = $this->getFieldMaxScore($field);
        if ($answer < $maxScore) {
            return true;
        }
        return false;
    }

    public function subsectionHasVisibleFields($subsection): bool
    {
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
     * Check if a comment is a rejection reason (admin comment after a rejected client comment)
     */
    private function isRejectionReasonComment($fieldId, $commentKey, $comment): bool
    {
        // This is a rejection reason if:
        // 1. It's an admin comment
        // 2. There's a rejected client comment before it in the same field
        $isAdminComment = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
        
        if (!$isAdminComment) {
            return false;
        }

        // Check if there's a rejected client comment before this admin comment
        $fieldComments = $this->fieldComments[$fieldId] ?? [];
        $foundRejectedClientComment = false;
        
        foreach ($fieldComments as $key => $c) {
            if ($key === $commentKey) {
                break; // Stop when we reach the current comment
            }
            
            if (is_array($c)) {
                $isClientComment = !isset($c['commenter_type']) || $c['commenter_type'] !== 'App\\Models\\Admin';
                $isRejected = isset($c['status']) && $c['status'] === 'rejected';
                
                if ($isClientComment && $isRejected) {
                    $foundRejectedClientComment = true;
                    break;
                }
            }
        }
        
        return $foundRejectedClientComment;
    }

    /**
     * Get comment distribution statistics
     */
    public function getCommentDistribution(): object
    {
        $distribution = [
            'total_admin' => 0,
            'total_client' => 0,
            'total_accepted' => 0,
            'total_rejected' => 0,
            'total_not_replied' => 0,
        ];
        
        // First pass: Extract all comments with their field/option identifiers
        $extractedComments = [];
        
        foreach ($this->fieldComments as $fieldId => $comments) {
            if (!is_array($comments)) {
                continue;
            }
            
            foreach ($comments as $commentKey => $commentData) {
                // Check if this is an option-level comment (checklist)
                if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                    // Extract all comments for this option
                    foreach ($commentData as $comment) {
                        if (is_array($comment)) {
                            $extractedComments[] = [
                                'field_option_key' => $fieldId . '-' . $commentKey,
                                'comment' => $comment,
                            ];
                        }
                    }
                } elseif (is_numeric($commentKey) && is_array($commentData)) {
                    // Regular field-level comment
                    $extractedComments[] = [
                        'field_option_key' => $fieldId,
                        'comment' => $commentData,
                    ];
                }
            }
        }
        
        // Second pass: Calculate statistics
        $fieldOptionTracker = [];
        
        foreach ($extractedComments as $item) {
            $fieldOptionKey = $item['field_option_key'];
            $comment = $item['comment'];
            
            $isAdmin = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
            $isClient = !$isAdmin;
            $status = $comment['status'] ?? null;
            
            // Don't count rejection reasons as admin comments
            $isRejectionReason = $isAdmin && $this->isRejectionReasonComment($fieldId, $commentKey, $comment);
            
            // Count admin comments (excluding rejection reasons)
            if ($isAdmin && !$isRejectionReason) {
                $distribution['total_admin']++;
                
                // Track fields/options with admin comments
                if (!isset($fieldOptionTracker[$fieldOptionKey])) {
                    $fieldOptionTracker[$fieldOptionKey] = ['has_admin' => false, 'has_client' => false];
                }
                $fieldOptionTracker[$fieldOptionKey]['has_admin'] = true;
            }
            
            // Count client comments
            if ($isClient) {
                $distribution['total_client']++;
                
                // Track fields/options with client comments
                if (!isset($fieldOptionTracker[$fieldOptionKey])) {
                    $fieldOptionTracker[$fieldOptionKey] = ['has_admin' => false, 'has_client' => false];
                }
                $fieldOptionTracker[$fieldOptionKey]['has_client'] = true;
                
                // Count accepted/rejected
                if ($status === 'accepted') {
                    $distribution['total_accepted']++;
                } elseif ($status === 'rejected') {
                    $distribution['total_rejected']++;
                }
            }
        }
        
        // Calculate "not replied by client" - fields/options where admin commented but client didn't
        // OR client comments that are still pending (not accepted/rejected)
        foreach ($fieldOptionTracker as $fieldOptionKey => $tracker) {
            if ($tracker['has_admin'] && !$tracker['has_client']) {
                $distribution['total_not_replied']++;
            }
        }
        
        // Also count client comments that are pending (no status or status = null)
        foreach ($extractedComments as $item) {
            $comment = $item['comment'];
            $isClient = !isset($comment['commenter_type']) || $comment['commenter_type'] !== 'App\\Models\\Admin';
            $status = $comment['status'] ?? null;
            
            if ($isClient && ($status === null || $status === 'pending')) {
                $distribution['total_not_replied']++;
            }
        }
        
        return (object) $distribution;
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('downloadPdf')
                ->label(__('Download as PDF'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn () => route('client.visit.pdf', ['visit' => $this->record->id]))
                ->openUrlInNewTab(),
        ];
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
        $sections = collect($sectionsArray)->map(function ($sectionData) {
            $section = (object) [
                'id' => $sectionData['id'],
                'title' => $sectionData['title'] ?? [],
                'description' => !empty($sectionData['description']) && is_array($sectionData['description']) ? $sectionData['description'] : ['en' => '', 'ar' => ''],
                'weight' => $sectionData['weight'],
                'deduction' => $sectionData['deduction'] ?? 0,
                'order' => $sectionData['order'] ?? 0,
                'parent_section_id' => $sectionData['parent_section_id'] ?? null,
                'subsections' => collect($sectionData['subsections'] ?? [])->map(function ($subsectionData) {
                    $subsection = (object) [
                        'id' => $subsectionData['id'],
                        'title' => $subsectionData['title'] ?? [],
                        'description' => !empty($subsectionData['description']) && is_array($subsectionData['description']) ? $subsectionData['description'] : ['en' => '', 'ar' => ''],
                        'weight' => $subsectionData['weight'],
                        'order' => $subsectionData['order'] ?? 0,
                        'display_as_individual' => $subsectionData['display_as_individual'] ?? false,
                        'fields' => collect($subsectionData['fields'] ?? [])->map(function ($fieldData) {
                            // Remove 'comments' from field data - we use field_comments at top level
                            unset($fieldData['comments']);
                            return (object) $fieldData;
                        })
                    ];
                    // Ensure fields can be counted
                    $subsection->fields = $subsection->fields ?? collect([]);
                    return $subsection;
                }),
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
        
        return $sections;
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
