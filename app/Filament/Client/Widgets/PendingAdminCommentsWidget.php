<?php

namespace App\Filament\Client\Widgets;

use App\Models\Visit;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class PendingAdminCommentsWidget extends Widget
{
    protected static ?string $heading = 'Pending Admin Comments';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected static string $view = 'filament.client.widgets.pending-admin-comments';

    public ?string $branchFilter = null;
    public ?string $formFilter = null;
    public int $perPage = 10;
    public int $currentPage = 1;

    public function getBranchOptions(): array
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return [];
        }

        return $manager->branches->mapWithKeys(function ($branch) {
            return [$branch->id => $branch->name];
        })->toArray();
    }

    public function getFormOptions(): array
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return [];
        }
        
        $branchIds = $manager->branches->pluck('id')->toArray();
        
        // Get forms used in visits for this manager's branches
        $formIds = Visit::whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereHas('formSubmission')
            ->distinct()
            ->pluck('form_id')
            ->filter();
        
        $forms = \App\Models\Form::whereIn('id', $formIds)->get();
        
        // Handle translated titles
        $formOptions = [];
        foreach ($forms as $form) {
            $title = is_array($form->title) 
                ? ($form->title[app()->getLocale()] ?? $form->title['en'] ?? reset($form->title))
                : $form->title;
            $formOptions[$form->id] = $title;
        }
        
        return $formOptions;
    }

    public function updatedBranchFilter(): void
    {
        $this->currentPage = 1; // Reset to page 1 when filter changes
    }
    
    public function updatedFormFilter(): void
    {
        $this->currentPage = 1; // Reset to page 1 when filter changes
    }

    public function getPendingComments(): array
    {
        $manager = auth('manager')->user();
        if (!$manager) {
            return [
                'data' => [],
                'total' => 0,
                'current_page' => 1,
                'last_page' => 1,
            ];
        }
        
        $branchIds = $manager->branches()->pluck('branches.id')->toArray();
        
        // Apply branch filter if selected
        if ($this->branchFilter) {
            $branchIds = [$this->branchFilter];
        }
        
        // Get visits with form submissions
        $visits = Visit::query()
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereHas('formSubmission');
        
        // Apply form filter if selected
        if ($this->formFilter) {
            $visits = $visits->where('form_id', $this->formFilter);
        }
        
        $visits = $visits->with(['branch.translations', 'formSubmission', 'form'])
            ->orderBy('check_in', 'desc')
            ->get();

        // Process comments and find pending ones
        $pendingComments = [];
        
        foreach ($visits as $visit) {
            if (!$visit->formSubmission) {
                continue;
            }

            $submissionData = $visit->formSubmission->submission_data ?? [];
            $fieldComments = $submissionData['field_comments'] ?? [];
            
            foreach ($fieldComments as $fieldId => $comments) {
                if (!is_array($comments)) {
                    continue;
                }

                foreach ($comments as $commentKey => $commentData) {
                    if (str_starts_with((string)$commentKey, 'option_') && is_array($commentData)) {
                        // Checklist option comments - $commentData is an array of comments for this option
                        foreach ($commentData as $commentIndex => $comment) {
                            if (is_array($comment) && $this->isPendingAdminComment($comment, $commentData, $commentKey, $commentIndex)) {
                                $pendingComments[] = $this->formatCommentData($visit, $fieldId, $commentKey, $commentIndex, $comment, $submissionData, $visit->form);
                            }
                        }
                    } elseif (is_numeric($commentKey) && is_array($commentData)) {
                        // Regular field comments - $commentData is a single comment
                        if ($this->isPendingAdminComment($commentData, $comments, $commentKey, null)) {
                            $pendingComments[] = $this->formatCommentData($visit, $fieldId, null, $commentKey, $commentData, $submissionData, $visit->form);
                        }
                    }
                }
            }
        }

        // Sort by comment date (newest first)
        usort($pendingComments, function ($a, $b) {
            $dateA = Carbon::parse($a['comment']['timestamp'] ?? $a['comment']['created_at'] ?? now());
            $dateB = Carbon::parse($b['comment']['timestamp'] ?? $b['comment']['created_at'] ?? now());
            return $dateB->timestamp - $dateA->timestamp;
        });

        // Apply pagination
        $total = count($pendingComments);
        $offset = ($this->currentPage - 1) * $this->perPage;
        
        return [
            'data' => array_slice($pendingComments, $offset, $this->perPage),
            'total' => $total,
            'current_page' => $this->currentPage,
            'last_page' => max(1, ceil($total / $this->perPage)),
        ];
    }

    protected function formatCommentData($visit, $fieldId, $optionKey, $commentIndex, $comment, $submissionData, $form): array
    {
        $fieldInfo = $this->getFieldInfoFromSubmission($submissionData, $fieldId, $optionKey, $form);
        
        // Get form name
        $formName = 'Unknown Form';
        if ($visit->form) {
            $formName = is_array($visit->form->title) 
                ? ($visit->form->title[app()->getLocale()] ?? $visit->form->title['en'] ?? reset($visit->form->title))
                : $visit->form->title;
        }
        
        return [
            'visit_id' => $visit->id,
            'branch_name' => $visit->branch->name ?? 'Unknown Branch',
            'form_name' => $formName,
            'visit_date' => $visit->check_in ? \Carbon\Carbon::parse($visit->check_in)->format('d/m/Y') : 'N/A',
            'section_name' => $fieldInfo['section_name'],
            'subsection_name' => $fieldInfo['subsection_name'],
            'field_name' => $fieldInfo['field_name'],
            'option_name' => $fieldInfo['option_name'] ?? null,
            'admin_comment' => $this->formatAdminComment($comment),
            'comment_date' => Carbon::parse($comment['timestamp'] ?? $comment['created_at'] ?? now())->format('d/m/Y H:i'),
            'reply_url' => $this->buildReplyUrl($visit->id, $fieldId, $optionKey),
            'comment' => $comment,
        ];
    }

    protected function buildReplyUrl($visitId, $fieldId, $optionKey): string
    {
        $url = route('filament.client.resources.visits.view', ['record' => $visitId]);
        
        // Add URL parameters to identify the specific comment
        $params = [
            'comment_field' => $fieldId,
            'comment_option' => $optionKey,
            'auto_scroll' => 'true'
        ];
        
        return $url . '?' . http_build_query($params);
    }

    protected function isPendingAdminComment($comment, $allComments, $commentKey, $commentIndex): bool
    {
        // Check if it's an admin comment
        $isAdmin = isset($comment['commenter_type']) && $comment['commenter_type'] === 'App\\Models\\Admin';
        
        if (!$isAdmin) {
            return false;
        }

        // Check if it's a rejection reason (skip these)
        if ($this->isRejectionReasonComment($comment, $allComments, $commentKey, $commentIndex)) {
            return false;
        }

        // Check if the admin comment has been rejected - if so, it's not pending
        $commentStatus = $comment['status'] ?? null;
        if ($commentStatus === 'rejected') {
            return false;
        }

        // Check if there's a client reply in the same field/option
        $hasClientReply = false;
        
        if ($commentIndex !== null) {
            // For checklist options, $allComments is actually the option's comments array
            $optionComments = $allComments;
            foreach ($optionComments as $idx => $c) {
                $isClientComment = !isset($c['commenter_type']) || $c['commenter_type'] !== 'App\\Models\\Admin';
                if ($isClientComment) {
                    $hasClientReply = true;
                    break;
                }
            }
        } else {
            // For regular field comments, check ALL comments in the same field for any client reply
            foreach ($allComments as $key => $c) {
                if (is_numeric($key)) {
                    $isClientComment = !isset($c['commenter_type']) || $c['commenter_type'] !== 'App\\Models\\Admin';
                    if ($isClientComment) {
                        $hasClientReply = true;
                        break;
                    }
                }
            }
        }

        // Only return true if it's an admin comment, not rejected, and no client reply
        return !$hasClientReply;
    }

    protected function isRejectionReasonComment($comment, $allComments, $commentKey, $commentIndex): bool
    {
        // Simplified check - in a real implementation, you'd check if there's a rejected client comment before this
        return false;
    }

    protected function getFieldInfoFromSubmission($submissionData, $fieldId, $optionKey, $form): array
    {
        // Get the form's languages from the form's languages field
        $formLanguages = $form->languages ?? [];
        $formLanguages = is_array($formLanguages) ? array_keys(array_filter($formLanguages)) : ['en'];
        
        // If form has only one language, use that as the primary language
        $primaryLanguage = count($formLanguages) === 1 ? $formLanguages[0] : app()->getLocale();
        $fallbackLanguage = $formLanguages[0] ?? 'en';
        
        // Search through sections to find the field
        foreach ($submissionData['sections'] ?? [] as $section) {
            $sectionName = is_array($section['title']) ? 
                ($section['title'][$primaryLanguage] ?? $section['title'][$fallbackLanguage] ?? 'Unknown Section') : 
                $section['title'];
            
            foreach ($section['subsections'] ?? [] as $subsection) {
                $subsectionName = is_array($subsection['title']) ? 
                    ($subsection['title'][$primaryLanguage] ?? $subsection['title'][$fallbackLanguage] ?? 'Unknown Subsection') : 
                    $subsection['title'];
                
                foreach ($subsection['fields'] ?? [] as $field) {
                    if ($field['id'] == $fieldId) {
                        $fieldName = is_array($field['label']) ? 
                            ($field['label'][$primaryLanguage] ?? $field['label'][$fallbackLanguage] ?? 'Unknown Field') : 
                            $field['label'];
                        
                        $result = [
                            'section_name' => $sectionName,
                            'subsection_name' => $subsectionName,
                            'field_name' => $fieldName,
                        ];
                        
                        if ($optionKey) {
                            $optionIndex = str_replace('option_', '', $optionKey);
                            $options = $field['options'] ?? [];
                            $optionLabel = $options[$optionIndex]['label'] ?? "Option " . ($optionIndex + 1);
                            
                            // Handle array labels
                            if (is_array($optionLabel)) {
                                $optionLabel = $optionLabel[$primaryLanguage] ?? $optionLabel[$fallbackLanguage] ?? "Option " . ($optionIndex + 1);
                            }
                            
                            $result['option_name'] = $optionLabel;
                        }
                        
                        return $result;
                    }
                }
            }
            
            // Check section-level fields
            foreach ($section['fields'] ?? [] as $field) {
                if ($field['id'] == $fieldId) {
                    $fieldName = is_array($field['label']) ? 
                        ($field['label'][$primaryLanguage] ?? $field['label'][$fallbackLanguage] ?? 'Unknown Field') : 
                        $field['label'];
                    
                    $result = [
                        'section_name' => $sectionName,
                        'subsection_name' => null, // Section-level field
                        'field_name' => $fieldName,
                    ];
                    
                    if ($optionKey) {
                        $optionIndex = str_replace('option_', '', $optionKey);
                        $options = $field['options'] ?? [];
                        $optionLabel = $options[$optionIndex]['label'] ?? "Option " . ($optionIndex + 1);
                        
                        // Handle array labels
                        if (is_array($optionLabel)) {
                            $optionLabel = $optionLabel[$primaryLanguage] ?? $optionLabel[$fallbackLanguage] ?? "Option " . ($optionIndex + 1);
                        }
                        
                        $result['option_name'] = $optionLabel;
                    }
                    
                    return $result;
                }
            }
        }
        
        return [
            'section_name' => 'Unknown Section',
            'subsection_name' => 'Unknown Subsection',
            'field_name' => "Field ID: {$fieldId}",
        ];
    }

    protected function formatAdminComment($comment): string
    {
        $text = $comment['text'] ?? '';
        $attachments = $comment['attachments'] ?? [];
        
        $html = "<div class='text-sm text-gray-700 dark:text-gray-300'>{$text}</div>";
        
        if (!empty($attachments)) {
            $html .= "<div class='mt-2'>";
            foreach ($attachments as $attachment) {
                $fileName = $attachment['file_name'] ?? 'Unknown file';
                $html .= "<span class='inline-flex items-center px-2 py-1 rounded-full text-xs bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 mr-1 mb-1'>
                    📎 {$fileName}
                </span>";
            }
            $html .= "</div>";
        }
        
        return $html;
    }
    
    public function nextPage(): void
    {
        $comments = $this->getPendingComments();
        if ($this->currentPage < $comments['last_page']) {
            $this->currentPage++;
        }
    }
    
    public function previousPage(): void
    {
        if ($this->currentPage > 1) {
            $this->currentPage--;
        }
    }
}