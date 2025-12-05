<?php

namespace App\Services\Api;

use App\Repositories\FormRepository;

class FormService
{
    protected $formRepository;

    public function __construct(FormRepository $formRepository)
    {
        $this->formRepository = $formRepository;
    }

    /**
     * Get form structure for a visit (from snapshot)
     *
     * @param \App\Models\Visit $visit
     * @return array
     */
    public function getFormForVisit($visit): array
    {
        // Check if visit has a submission with snapshot
        if ($visit->formSubmission && isset($visit->formSubmission->submission_data['sections'])) {
            $submissionData = $visit->formSubmission->submission_data;
            
            // Transform snapshot sections to ensure correct defaults
            $sections = $this->transformExistingSubmissionSections($submissionData['sections']);
            
            // Snapshot only contains sections and field_comments
            // Use form structure for metadata (title, languages, etc.)
            return [
                'form_id' => $visit->form_id,
                'title' => $visit->form->title ?? [],
                'description' => $visit->form->description ?? [],
                'language' => $visit->form->language ?? 'en',
                'languages' => $visit->form->languages ?? ['en' => true],
                'has_pass_fail' => $visit->form->has_pass_fail ?? false,
                'pass_threshold' => $visit->form->pass_threshold ?? null,
                'sections' => $sections,  // From snapshot (preserves structure at submission time)
                'field_comments' => $this->enrichCommentsWithNames($submissionData['field_comments'] ?? []),
            ];
        }

        // No snapshot yet - get live form structure
        $form = $this->formRepository->getFormStructure($visit->form_id);

        if (!$form) {
            throw new \Exception('Form not found.');
        }

        return [
            'form_id' => $form->id,
            'title' => $form->title,
            'description' => $form->description,
            'language' => $form->language,
            'languages' => $form->languages ?? ['en' => true],
            'has_pass_fail' => $form->has_pass_fail,
            'pass_threshold' => $form->pass_threshold,
            'sections' => $this->transformFormSections($form->sections),
        ];
    }

    /**
     * Transform form sections to API format
     *
     * @param \Illuminate\Database\Eloquent\Collection $sections
     * @return array
     */
    protected function transformFormSections($sections): array
    {
        return $sections->map(function ($section) {
            return [
                'id' => $section->id,
                'title' => $section->title,
                'description' => $section->description,
                'weight' => $section->weight,
                'deduction' => $section->deduction,
                'additional_deduction' => 0,
                'parent_section_id' => $section->parent_section_id,
                'display_as_individual' => $section->display_as_individual ?? false,
                'order' => $section->order,
                'subsections' => $this->transformSubsections($section->subsections),
                'fields' => $this->transformFields($section->fields),
            ];
        })->toArray();
    }

    /**
     * Transform subsections to API format
     *
     * @param \Illuminate\Database\Eloquent\Collection $subsections
     * @return array
     */
    protected function transformSubsections($subsections): array
    {
        return $subsections->map(function ($subsection) {
            return [
                'id' => $subsection->id,
                'title' => $subsection->title,
                'weight' => $subsection->weight,
                'display_as_individual' => $subsection->display_as_individual ?? false,
                'order' => $subsection->order ?? 0,
                'fields' => $this->transformFields($subsection->fields),
            ];
        })->toArray();
    }

    /**
     * Transform fields to API format
     *
     * @param \Illuminate\Database\Eloquent\Collection $fields
     * @return array
     */
    protected function transformFields($fields): array
    {
        return $fields->map(function ($field) {
            $defaultAnswer = null;

            switch ($field->type) {
                case 'boolean':
                    $defaultAnswer = 1;
                    break;
                case 'number-range':
                    $defaultAnswer = $field->max ?? 100;
                    break;
                case 'checklist':
                    $optionCount = is_array($field->options) ? count($field->options) : 0;
                    $defaultAnswer = array_fill(0, $optionCount, 1);
                    break;
            }

            return [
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
                'answer' => $defaultAnswer,
                'is_na' => false,
                'na_options' => [],
            ];
        })->toArray();
    }

    /**
     * Transform existing submission sections to ensure correct defaults
     *
     * @param array $sections
     * @return array
     */
    protected function transformExistingSubmissionSections(array $sections): array
    {
        // IMPORTANT: Don't modify is_na values!
        // Admin panel uses INVERTED logic: is_na = true means NOT N/A (include in calculation)
        // Just return sections as-is from snapshot
        return $sections;
    }

    /**
     * Get all forms accessible by the user
     *
     * @param mixed $user
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getFormsForUser($user)
    {
        return $this->formRepository->getFormsForUser($user);
    }

    /**
     * Enrich comments with commenter names
     *
     * @param array $fieldComments
     * @return array
     */
    protected function enrichCommentsWithNames(array $fieldComments): array
    {
        $commenterCache = [];

        foreach ($fieldComments as $fieldKey => &$comments) {
            if (is_array($comments)) {
                // Handle both field-level comments (List) and checklist option comments (Map)
                if (isset($comments[0])) {
                    // Field-level comments (simple list)
                    $comments = $this->addNamesToCommentsList($comments, $commenterCache);
                } else {
                    // Checklist option comments (map with option_0, option_1, etc.)
                    foreach ($comments as $optionKey => &$optionComments) {
                        if (is_array($optionComments)) {
                            $optionComments = $this->addNamesToCommentsList($optionComments, $commenterCache);
                        }
                    }
                }
            }
        }

        return $fieldComments;
    }

    /**
     * Add commenter names to a list of comments
     *
     * @param array $commentsList
     * @param array &$commenterCache
     * @return array
     */
    protected function addNamesToCommentsList(array $commentsList, array &$commenterCache): array
    {
        foreach ($commentsList as &$comment) {
            if (is_array($comment) && isset($comment['commenter_id'], $comment['commenter_type'])) {
                $cacheKey = $comment['commenter_type'] . '_' . $comment['commenter_id'];

                if (!isset($commenterCache[$cacheKey])) {
                    $commenterCache[$cacheKey] = $this->getCommenterName($comment);
                }

                $comment['commenter_name'] = $commenterCache[$cacheKey];
            }
        }

        return $commentsList;
    }

    /**
     * Get commenter name from ID and type
     *
     * @param array $comment
     * @return string
     */
    protected function getCommenterName(array $comment): string
    {
        try {
            $commenterType = $comment['commenter_type'];
            $commenterId = $comment['commenter_id'];

            if ($commenterType === 'App\\Models\\Admin') {
                $admin = \App\Models\Admin::find($commenterId);
                return $admin ? $admin->name : 'Unknown Admin';
            } elseif ($commenterType === 'App\\Models\\Manager\\Manager') {
                $manager = \App\Models\Manager\Manager::find($commenterId);
                return $manager ? $manager->name : 'Unknown Manager';
            }

            return class_basename($commenterType) . ' #' . $commenterId;
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
}

