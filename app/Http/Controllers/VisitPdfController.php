<?php

namespace App\Http\Controllers;

use App\Models\Manager\Manager;
use App\Models\Visit;
use App\Settings\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use TCPDF;

class VisitPdfController
{
    public function generateAdminPdf(Visit $visit)
    {
        $admin = Auth::user();
        
        if (!$admin) {
            abort(403, 'Unauthorized');
        }
        
        // Load form with sections relationships and client (with logo relationship)
        $visit->load(['form.sections.subsections.fields', 'form.sections.fields', 'createdBy', 'admin', 'client.logo', 'branch']);
        
        if (!$visit->formSubmission) {
            abort(404, 'Form submission not found');
        }
        
        $submission = $visit->formSubmission;
        $submissionData = $submission->submission_data ?? [];
        
        $answers = [];
        $naFields = [];
        $naChecklistOptions = [];
        
        // Extract answers, NA fields and checklist options from sections
        foreach ($submissionData['sections'] ?? [] as $section) {
            // Check section-level fields
            foreach ($section['fields'] ?? [] as $field) {
                if (isset($field['answer'])) {
                    $answers[$field['id']] = $field['answer'];
                }
                if (isset($field['is_na'])) {
                    $naFields[$field['id']] = $field['is_na'];
                }
                if (isset($field['na_options'])) {
                    $naChecklistOptions[$field['id']] = $field['na_options'];
                }
            }
            // Check subsection fields
            foreach ($section['subsections'] ?? [] as $subsection) {
                foreach ($subsection['fields'] ?? [] as $field) {
                    if (isset($field['answer'])) {
                        $answers[$field['id']] = $field['answer'];
                    }
                    if (isset($field['is_na'])) {
                        $naFields[$field['id']] = $field['is_na'];
                    }
                    if (isset($field['na_options'])) {
                        $naChecklistOptions[$field['id']] = $field['na_options'];
                    }
                }
            }
        }
        
        $fieldComments = $submissionData['field_comments'] ?? [];
        $calculatedScore = $submission->total_score ?? 0;
        $passFailStatus = $submission->pass_fail_status ?? 'N/A';
        
        // Determine form language - check form's available languages
        $formLanguage = $this->detectFormLanguage($visit->form, $submissionData);
        
        // Get site logo from settings
        $siteLogo = app(Site::class)->logo[$formLanguage] ?? app(Site::class)->logo['en'] ?? null;
        
        // Calculate score color
        $scoreColor = $this->getScoreColor($calculatedScore);
        
        // Use sections from snapshot instead of current form structure
        $snapshotSections = $this->convertSnapshotSections($submissionData['sections'] ?? []);
        $filteredSections = $this->filterSections($snapshotSections, $answers, $naFields, $fieldComments, $naChecklistOptions);
        
        $helperFunctions = $this->getHelperFunctions($answers, $naFields, $fieldComments, $formLanguage, $naChecklistOptions);
        
        // Calculate score analysis data for completed submissions
        $scoreAnalysis = [];
        if ($visit->status === 'completed') {
            $scoreAnalysis = $this->getScoreAnalysisData($submissionData, $snapshotSections, $formLanguage);
        }
        
        return view('filament.client.resources.visit-resource.pages.pdf.submission', compact(
            'visit',
            'submission',
            'submissionData',
            'answers',
            'naFields',
            'naChecklistOptions',
            'fieldComments',
            'calculatedScore',
            'passFailStatus',
            'formLanguage',
            'filteredSections',
            'helperFunctions',
            'siteLogo',
            'scoreColor',
            'scoreAnalysis'
        ));
    }
    
    public function generateClientPdf(Visit $visit)
    {
        $manager = Auth::guard('manager')->user();
        
        if (!$manager) {
            abort(403, 'Unauthorized');
        }
        
        $branchIds = $manager->branches()->pluck('branches.id')->toArray();
        if (!in_array($visit->branch_id, $branchIds)) {
            abort(403, 'Unauthorized - Visit does not belong to your branches');
        }
        
        // Load form with sections relationships and client (with logo relationship)
        $visit->load(['form.sections.subsections.fields', 'form.sections.fields', 'createdBy', 'admin', 'client.logo', 'branch']);
        
        if (!$visit->formSubmission) {
            abort(404, 'Form submission not found');
        }
        
        $submission = $visit->formSubmission;
        $submissionData = $submission->submission_data ?? [];
        
        $answers = [];
        $naFields = [];
        $naChecklistOptions = [];
        
        // Extract answers, NA fields and checklist options from sections
        foreach ($submissionData['sections'] ?? [] as $section) {
            // Check section-level fields
            foreach ($section['fields'] ?? [] as $field) {
                if (isset($field['answer'])) {
                    $answers[$field['id']] = $field['answer'];
                }
                if (isset($field['is_na'])) {
                    $naFields[$field['id']] = $field['is_na'];
                }
                if (isset($field['na_options'])) {
                    $naChecklistOptions[$field['id']] = $field['na_options'];
                }
            }
            // Check subsection fields
            foreach ($section['subsections'] ?? [] as $subsection) {
                foreach ($subsection['fields'] ?? [] as $field) {
                    if (isset($field['answer'])) {
                        $answers[$field['id']] = $field['answer'];
                    }
                    if (isset($field['is_na'])) {
                        $naFields[$field['id']] = $field['is_na'];
                    }
                    if (isset($field['na_options'])) {
                        $naChecklistOptions[$field['id']] = $field['na_options'];
                    }
                }
            }
        }
        
        $fieldComments = $submissionData['field_comments'] ?? [];
        $calculatedScore = $submission->total_score ?? 0;
        $passFailStatus = $submission->pass_fail_status ?? 'N/A';
        
        // Determine form language - check form's available languages
        $formLanguage = $this->detectFormLanguage($visit->form, $submissionData);
        
        // Get site logo from settings
        $siteLogo = app(Site::class)->logo[$formLanguage] ?? app(Site::class)->logo['en'] ?? null;
        
        // Calculate score color
        $scoreColor = $this->getScoreColor($calculatedScore);
        
        // Use sections from snapshot instead of current form structure
        $snapshotSections = $this->convertSnapshotSections($submissionData['sections'] ?? []);
        $filteredSections = $this->filterSections($snapshotSections, $answers, $naFields, $fieldComments, $naChecklistOptions);
        
        $helperFunctions = $this->getHelperFunctions($answers, $naFields, $fieldComments, $formLanguage, $naChecklistOptions);
        
        // Calculate score analysis data for completed submissions
        $scoreAnalysis = [];
        if ($visit->status === 'completed') {
            $scoreAnalysis = $this->getScoreAnalysisData($submissionData, $snapshotSections, $formLanguage);
        }
        
        return view('filament.client.resources.visit-resource.pages.pdf.submission', compact(
            'visit',
            'submission',
            'submissionData',
            'answers',
            'naFields',
            'naChecklistOptions',
            'fieldComments',
            'calculatedScore',
            'passFailStatus',
            'formLanguage',
            'filteredSections',
            'helperFunctions',
            'siteLogo',
            'scoreColor',
            'scoreAnalysis'
        ));
    }
    
    protected function filterSections($sections, $answers, $naFields, $fieldComments, $naChecklistOptions = [])
    {
        return $sections->filter(function ($section) use ($answers, $naFields, $fieldComments, $naChecklistOptions) {
            if ($section->display_as_individual) {
                // For individual sections (promoted subsections), check their fields
                foreach ($section->fields as $field) {
                    if ($this->shouldShowFieldInPdf($field, $answers, $naFields, $fieldComments, $naChecklistOptions)) {
                        return true;
                    }
                }
            } else {
                // For regular sections, check section-level fields
                foreach ($section->fields as $field) {
                    if ($this->shouldShowFieldInPdf($field, $answers, $naFields, $fieldComments, $naChecklistOptions)) {
                        return true;
                    }
                }
                
                // Also check subsections
                foreach ($section->subsections->where('display_as_individual', false) as $subsection) {
                    foreach ($subsection->fields as $field) {
                        if ($this->shouldShowFieldInPdf($field, $answers, $naFields, $fieldComments, $naChecklistOptions)) {
                            return true;
                        }
                    }
                }
            }
            return false;
        });
    }
    
    protected function shouldShowFieldInPdf($field, $answers, $naFields, $fieldComments, $naChecklistOptions = [])
    {
        if (in_array($field->type, ['title', 'subtitle'])) {
            return false;
        }
        
        // Note: naFields[$field->id] = false means field IS N/A (not applicable)
        // Default to true (applicable) if not set
        if (!($naFields[$field->id] ?? true)) {
            return false;
        }
        
        // Check if field has actual comments (not just empty comment arrays)
        if (isset($fieldComments[$field->id]) && !empty($fieldComments[$field->id])) {
            $comments = $fieldComments[$field->id];
            // For checklist fields, comments are structured as option_X => [comments]
            // For regular fields, comments are direct arrays
            foreach ($comments as $key => $value) {
                if (is_array($value) && !empty($value)) {
                    return true; // Has actual comment content
                }
            }
        }
        
        if ($field->type === 'checklist') {
            $answer = $answers[$field->id] ?? [];
            $optionNAs = $naChecklistOptions[$field->id] ?? [];
            
            if (is_array($answer)) {
                foreach ($answer as $index => $checked) {
                    // Check if option is N/A
                    $isOptionNA = isset($optionNAs[$index]) && $optionNAs[$index];
                    
                    // Show field if this option is unchecked AND not N/A
                    if ($checked == 0 && !$isOptionNA) {
                        return true;
                    }
                }
            }
            return false; // All options checked or N/A
        }
        
        // For boolean fields - show if answer is 0 (No)
        if ($field->type === 'boolean') {
            $answer = $answers[$field->id] ?? 1;
            return $answer == 0;
        }
        
        // For number-range fields - show if answer is less than max
        if ($field->type === 'number-range') {
            $answer = $answers[$field->id] ?? ($field->max ?? 100);
            $max = $field->max ?? 100;
            return $answer < $max;
        }
        
        // For other field types, don't show (we only want to show issues)
        return false;
    }
    
    protected function detectFormLanguage($form, $submissionData)
    {
        // Get languages from form->languages field (it's an object like {"en": true, "ar": true})
        $formLanguages = $form->languages ?? [];
        
        // Extract enabled languages
        $enabledLanguages = [];
        foreach ($formLanguages as $langCode => $enabled) {
            if ($enabled) {
                $enabledLanguages[] = $langCode;
            }
        }
        
        // If no languages configured, fallback to checking form title keys
        if (empty($enabledLanguages) && is_array($form->title)) {
            $enabledLanguages = array_keys($form->title);
        }
        
        // If still no languages, check sections
        if (empty($enabledLanguages) && $form->sections && $form->sections->count() > 0) {
            foreach ($form->sections as $section) {
                if (is_array($section->label ?? null)) {
                    $enabledLanguages = array_keys($section->label);
                    break;
                }
            }
        }
        
        // If only one language is enabled, use it
        if (count($enabledLanguages) === 1) {
            return $enabledLanguages[0];
        }
        
        // If multiple languages, pick the first one (which is set by the form builder)
        if (!empty($enabledLanguages)) {
            return $enabledLanguages[0];
        }
        
        // Fallback to 'en'
        return 'en';
    }
    
    protected function getHelperFunctions($answers, $naFields, $fieldComments, $formLanguage, $naChecklistOptions = [])
    {
        return [
            'shouldShowField' => function ($field) use ($answers, $naFields, $fieldComments, $naChecklistOptions) {
                return $this->shouldShowFieldInPdf($field, $answers, $naFields, $fieldComments, $naChecklistOptions);
            },
            'getFieldLabel' => function ($item) use ($formLanguage) {
                // Handle sections/subsections (use title) or fields (use label)
                $label = $item->title ?? $item->label ?? $item->name ?? '';
                
                if (is_array($label)) {
                    // Multi-language label - get specific language or fallback
                    return $label[$formLanguage] ?? $label['en'] ?? reset($label) ?? '';
                }
                
                return $label;
            },
            'getOptionLabel' => function ($option) use ($formLanguage) {
                // Handle null or empty
                if (empty($option)) {
                    return '';
                }
                
                // If it's already a string, return it
                if (is_string($option)) {
                    return $option;
                }
                
                // If it's an array
                if (is_array($option)) {
                    // Check if option has 'label' key (snapshot structure)
                    if (isset($option['label'])) {
                        $label = $option['label'];
                        // Recursively handle label
                        if (is_array($label)) {
                            // Multi-language label
                            $result = $label[$formLanguage] ?? $label['en'] ?? reset($label) ?? '';
                            // Ensure result is string
                            return is_string($result) ? $result : '';
                        }
                        return is_string($label) ? $label : '';
                    }
                    
                    // Direct multi-language option (legacy structure)
                    // Check if keys are language codes
                    if (isset($option[$formLanguage])) {
                        $result = $option[$formLanguage];
                        return is_string($result) ? $result : '';
                    }
                    if (isset($option['en'])) {
                        $result = $option['en'];
                        return is_string($result) ? $result : '';
                    }
                    
                    // Last resort: get first value
                    $firstValue = reset($option);
                    return is_string($firstValue) ? $firstValue : '';
                }
                
                // Fallback for any other type
                return '';
            },
            'hasComments' => function ($fieldId, $optionIndex = null) use ($fieldComments) {
                if ($optionIndex !== null) {
                    $optionKey = 'option_' . $optionIndex;
                    return isset($fieldComments[$fieldId][$optionKey]) && !empty($fieldComments[$fieldId][$optionKey]);
                }
                return isset($fieldComments[$fieldId]) && !empty($fieldComments[$fieldId]);
            },
            'hasOptionComments' => function ($fieldId, $optionIndex) use ($fieldComments) {
                $optionKey = 'option_' . $optionIndex;
                return isset($fieldComments[$fieldId][$optionKey]) && !empty($fieldComments[$fieldId][$optionKey]);
            },
            'getFieldComments' => function ($fieldId, $optionIndex = null) use ($fieldComments) {
                if ($optionIndex !== null) {
                    $optionKey = 'option_' . $optionIndex;
                    return $fieldComments[$fieldId][$optionKey] ?? [];
                }
                
                $comments = [];
                foreach ($fieldComments[$fieldId] ?? [] as $key => $comment) {
                    if (is_numeric($key) && is_array($comment)) {
                        $comments[] = $comment;
                    }
                }
                return $comments;
            },
            'getCommenterName' => function ($comment) use ($formLanguage) {
                // First try to get the stored commenter name
                if (!empty($comment['commenter_name'])) {
                    return $comment['commenter_name'];
                }
                
                // Try to get from commenter_id and commenter_type
                if (isset($comment['commenter_id']) && isset($comment['commenter_type'])) {
                    $commenterType = $comment['commenter_type'];
                    $commenterId = $comment['commenter_id'];
                    
                    try {
                        if ($commenterType === 'App\\Models\\Admin') {
                            $admin = \App\Models\Admin::find($commenterId);
                            return $admin ? $admin->name : __('Admin');
                        } elseif ($commenterType === 'App\\Models\\Manager\\Manager') {
                            $manager = \App\Models\Manager\Manager::find($commenterId);
                            return $manager ? $manager->name : __('Manager');
                        }
                    } catch (\Exception $e) {
                        // If model not found, use default
                    }
                }
                
                // Fallback based on commenter type
                if (isset($comment['commenter_type'])) {
                    if (str_contains($comment['commenter_type'], 'Admin')) {
                        return __('Admin');
                    } elseif (str_contains($comment['commenter_type'], 'Manager')) {
                        return __('Manager');
                    }
                }
                
                return __('Unknown');
            },
        ];
    }
    
    /**
     * Convert snapshot sections (arrays) to objects for PDF rendering
     */
    protected function convertSnapshotSections(array $sectionsArray): \Illuminate\Support\Collection
    {
        $individualSubsections = collect([]);
        
        $sections = collect($sectionsArray)->map(function ($sectionData) use (&$individualSubsections) {
            $section = (object) [
                'id' => $sectionData['id'],
                'title' => $sectionData['title'] ?? [],
                'description' => $sectionData['description'] ?? [],
                'weight' => $sectionData['weight'],
                'type' => $sectionData['type'] ?? 'default',
                'display_as_individual' => $sectionData['display_as_individual'] ?? false,
                'parent_section_id' => $sectionData['parent_section_id'] ?? null,
                'subsections' => collect($sectionData['subsections'] ?? [])
                    ->map(function ($subsectionData) use (&$individualSubsections, $sectionData) {
                        $subsection = (object) [
                            'id' => $subsectionData['id'],
                            'title' => $subsectionData['title'] ?? [],
                            'description' => $subsectionData['description'] ?? [],
                            'weight' => $subsectionData['weight'],
                            'display_as_individual' => $subsectionData['display_as_individual'] ?? false,
                            'parent_section_id' => $sectionData['id'],
                            'fields' => collect($subsectionData['fields'] ?? [])->map(function ($fieldData) {
                                return (object) $fieldData;
                            })
                        ];
                        
                        // Collect individual subsections to add to top level
                        if ($subsectionData['display_as_individual'] ?? false) {
                            // Add empty subsections collection for individual subsections
                            $subsection->subsections = collect([]);
                            $individualSubsections->push($subsection);
                        }
                        
                        return $subsection;
                    })
                    // Exclude individual subsections - they'll be shown separately at the top level
                    ->filter(fn($subsection) => !($subsection->display_as_individual ?? false)),
                'fields' => collect($sectionData['fields'] ?? [])->map(function ($fieldData) {
                    return (object) $fieldData;
                })
            ];
            
            return $section;
        });
        
        // Add individual subsections to the top-level collection
        return $sections->concat($individualSubsections);
    }
    
    /**
     * Get score color based on score ranges
     */
    protected function getScoreColor($score): string
    {
        if ($score >= 95) {
            return 'gray';
        } elseif ($score >= 90) {
            return 'green';
        } elseif ($score >= 80) {
            return 'orange';
        } else {
            return 'red';
        }
    }
    
    /**
     * Get Score Analysis data - section names and scores for completed submissions
     * 
     * @param array $submissionData
     * @param \Illuminate\Support\Collection $sections
     * @param string $formLanguage
     * @return array Array of sections with names and scores as percentages
     */
    protected function getScoreAnalysisData(array $submissionData, $sections, string $formLanguage): array
    {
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

        // Calculate scores for top-level sections only
        $scoreAnalysis = [];
        foreach ($sections->whereNull('parent_section_id') as $section) {
            $sectionScore = $this->calculateSectionScoreFromData($section, $savedAnswers, $savedNaFields, $savedNaChecklistOptions, $savedSectionAdditionalDeductions);
            
            // Get localized section name
            $sectionName = is_array($section->title) 
                ? ($section->title[$formLanguage] ?? $section->title['en'] ?? 'Untitled Section')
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
    
    /**
     * Generate PDF using TCPDF with RTL support
     */
    public function generateAdminPdfTcpdf(Visit $visit)
    {
        $admin = Auth::user();
        
        if (!$admin) {
            abort(403, 'Unauthorized');
        }
        
        // Load form with sections relationships and client (with logo relationship)
        $visit->load(['form.sections.subsections.fields', 'form.sections.fields', 'createdBy', 'admin', 'client.logo', 'branch']);
        
        if (!$visit->formSubmission) {
            abort(404, 'Form submission not found');
        }
        
        $submission = $visit->formSubmission;
        $submissionData = $submission->submission_data ?? [];
        
        $answers = [];
        $naFields = [];
        $naChecklistOptions = [];
        
        // Extract answers, NA fields and checklist options from sections
        foreach ($submissionData['sections'] ?? [] as $section) {
            // Check section-level fields
            foreach ($section['fields'] ?? [] as $field) {
                if (isset($field['answer'])) {
                    $answers[$field['id']] = $field['answer'];
                }
                if (isset($field['is_na'])) {
                    $naFields[$field['id']] = $field['is_na'];
                }
                if (isset($field['na_options'])) {
                    $naChecklistOptions[$field['id']] = $field['na_options'];
                }
            }
            // Check subsection fields
            foreach ($section['subsections'] ?? [] as $subsection) {
                foreach ($subsection['fields'] ?? [] as $field) {
                    if (isset($field['answer'])) {
                        $answers[$field['id']] = $field['answer'];
                    }
                    if (isset($field['is_na'])) {
                        $naFields[$field['id']] = $field['is_na'];
                    }
                    if (isset($field['na_options'])) {
                        $naChecklistOptions[$field['id']] = $field['na_options'];
                    }
                }
            }
        }
        
        $fieldComments = $submissionData['field_comments'] ?? [];
        $calculatedScore = $submission->total_score ?? 0;
        $passFailStatus = $submission->pass_fail_status ?? 'N/A';
        
        // Determine form language - check form's available languages
        $formLanguage = $this->detectFormLanguage($visit->form, $submissionData);
        
        // Get site logo from settings
        $siteLogo = app(Site::class)->logo[$formLanguage] ?? app(Site::class)->logo['en'] ?? null;
        
        // Calculate score color
        $scoreColor = $this->getScoreColor($calculatedScore);
        
        // Use sections from snapshot instead of current form structure
        $snapshotSections = $this->convertSnapshotSections($submissionData['sections'] ?? []);
        $filteredSections = $this->filterSections($snapshotSections, $answers, $naFields, $fieldComments, $naChecklistOptions);
        
        $helperFunctions = $this->getHelperFunctions($answers, $naFields, $fieldComments, $formLanguage, $naChecklistOptions);
        
        // Calculate score analysis data for completed submissions
        $scoreAnalysis = [];
        if ($visit->status === 'completed') {
            $scoreAnalysis = $this->getScoreAnalysisData($submissionData, $snapshotSections, $formLanguage);
        }
        
        // Prepare data array
        $data = compact(
            'visit',
            'submission',
            'submissionData',
            'answers',
            'naFields',
            'naChecklistOptions',
            'fieldComments',
            'calculatedScore',
            'passFailStatus',
            'formLanguage',
            'filteredSections',
            'helperFunctions',
            'siteLogo',
            'scoreColor',
            'scoreAnalysis'
        );
        
        // Generate PDF using TCPDF
        return $this->generateTcpdfPdf($visit, $data);
    }
    
    public function generateClientPdfTcpdf(Visit $visit)
    {
        $manager = Auth::guard('manager')->user();
        
        if (!$manager) {
            abort(403, 'Unauthorized');
        }
        
        $branchIds = $manager->branches()->pluck('branches.id')->toArray();
        if (!in_array($visit->branch_id, $branchIds)) {
            abort(403, 'Unauthorized - Visit does not belong to your branches');
        }
        
        // Load form with sections relationships and client (with logo relationship)
        $visit->load(['form.sections.subsections.fields', 'form.sections.fields', 'createdBy', 'admin', 'client.logo', 'branch']);
        
        if (!$visit->formSubmission) {
            abort(404, 'Form submission not found');
        }
        
        $submission = $visit->formSubmission;
        $submissionData = $submission->submission_data ?? [];
        
        $answers = [];
        $naFields = [];
        $naChecklistOptions = [];
        
        // Extract answers, NA fields and checklist options from sections
        foreach ($submissionData['sections'] ?? [] as $section) {
            // Check section-level fields
            foreach ($section['fields'] ?? [] as $field) {
                if (isset($field['answer'])) {
                    $answers[$field['id']] = $field['answer'];
                }
                if (isset($field['is_na'])) {
                    $naFields[$field['id']] = $field['is_na'];
                }
                if (isset($field['na_options'])) {
                    $naChecklistOptions[$field['id']] = $field['na_options'];
                }
            }
            // Check subsection fields
            foreach ($section['subsections'] ?? [] as $subsection) {
                foreach ($subsection['fields'] ?? [] as $field) {
                    if (isset($field['answer'])) {
                        $answers[$field['id']] = $field['answer'];
                    }
                    if (isset($field['is_na'])) {
                        $naFields[$field['id']] = $field['is_na'];
                    }
                    if (isset($field['na_options'])) {
                        $naChecklistOptions[$field['id']] = $field['na_options'];
                    }
                }
            }
        }
        
        $fieldComments = $submissionData['field_comments'] ?? [];
        $calculatedScore = $submission->total_score ?? 0;
        $passFailStatus = $submission->pass_fail_status ?? 'N/A';
        
        // Determine form language - check form's available languages
        $formLanguage = $this->detectFormLanguage($visit->form, $submissionData);
        
        // Get site logo from settings
        $siteLogo = app(Site::class)->logo[$formLanguage] ?? app(Site::class)->logo['en'] ?? null;
        
        // Calculate score color
        $scoreColor = $this->getScoreColor($calculatedScore);
        
        // Use sections from snapshot instead of current form structure
        $snapshotSections = $this->convertSnapshotSections($submissionData['sections'] ?? []);
        $filteredSections = $this->filterSections($snapshotSections, $answers, $naFields, $fieldComments, $naChecklistOptions);
        
        $helperFunctions = $this->getHelperFunctions($answers, $naFields, $fieldComments, $formLanguage, $naChecklistOptions);
        
        // Calculate score analysis data for completed submissions
        $scoreAnalysis = [];
        if ($visit->status === 'completed') {
            $scoreAnalysis = $this->getScoreAnalysisData($submissionData, $snapshotSections, $formLanguage);
        }
        
        // Prepare data array
        $data = compact(
            'visit',
            'submission',
            'submissionData',
            'answers',
            'naFields',
            'naChecklistOptions',
            'fieldComments',
            'calculatedScore',
            'passFailStatus',
            'formLanguage',
            'filteredSections',
            'helperFunctions',
            'siteLogo',
            'scoreColor',
            'scoreAnalysis'
        );
        
        // Generate PDF using TCPDF
        return $this->generateTcpdfPdf($visit, $data);
    }
    
    /**
     * Generate TCPDF PDF from data
     */
    protected function generateTcpdfPdf(Visit $visit, array $data)
    {
        $formLanguage = $data['formLanguage'];
        $isRtl = $formLanguage === 'ar';
        
        // Create TCPDF instance
        $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator('Visit Management System');
        $pdf->SetAuthor('System');
        $pdf->SetTitle('Visit Report - ' . $visit->id);
        $pdf->SetSubject('Visit Submission Report');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(5, 5, 5);
        $pdf->SetAutoPageBreak(true, 5);
        
        if ($isRtl) {
        $pdf->setRTL(true);
        }
        
        $pdf->SetFont('dejavusans', '', 10);
        $pdf->AddPage();
        
        // Generate HTML content
        $html = $this->renderPdfContent($data);

        $pdf->writeHTML($html);        
        $pdfOutput = $pdf->Output('visit.pdf', 'S');
        
        // Generate filename with client name, branch, form name, and date
        $clientName = $visit->client->name ?? 'Unknown';
        $branchName = $visit->branch->name ?? 'Unknown';
        $formName = $visit->form ? $visit->form->getLocalizedTitle() : 'Unknown';
        $date = $visit->check_in ? $visit->check_in->format('Y-m-d') : now()->format('Y-m-d');
        
        // Sanitize names for filename (remove special characters, replace spaces with underscores)
        $sanitize = function($str) {
            // Remove special characters and replace spaces with underscores
            $str = preg_replace('/[^a-zA-Z0-9_\s-]/', '', $str);
            $str = preg_replace('/[\s]+/', '_', trim($str));
            return $str;
        };
        
        $clientNameSafe = $sanitize($clientName);
        $branchNameSafe = $sanitize($branchName);
        $formNameSafe = $sanitize($formName);
        
        $filename = $clientNameSafe . '_' . $branchNameSafe . '_' . $formNameSafe . '_' . $date . '.pdf';
        
        // Return response
        return response($pdfOutput)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        
    }
    
    /**
     * Render PDF content as HTML string - matching submission.blade.php structure
     */
    protected function renderPdfContent(array $data)
    {
        extract($data);
        
        $isRtl = $formLanguage === 'ar';
        $dir = $isRtl ? 'rtl' : 'ltr';
        $textAlign = $isRtl ? 'right' : 'left';
        $arabicClass = $isRtl ? 'arabic' : '';
        
        // Calculate score background color
        $scoreBgColor = $scoreColor === 'gray' ? '#9ca3af' : ($scoreColor === 'green' ? '#22c55e' : ($scoreColor === 'orange' ? '#f97316' : '#ef4444'));
        
        $html = '<!DOCTYPE html><html lang="' . htmlspecialchars($formLanguage) . '" dir="' . $dir . '"><head><meta charset="UTF-8">';
        $html .= '<style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; line-height: 1.6; color: #1a1a1a; margin: 0; padding: 0; direction: ltr; text-align: left; background-color: #ffffff; }
            .arabic { direction: rtl; text-align: right; }
            .container { width: 100%; margin: 0; padding: 0; }
            .report-header { margin-bottom: 30px; }
            .logo-row { width: 100%; padding: 15px 0; margin-bottom: 20px; }
            .logo-row table { width: 100%; border-collapse: collapse; }
            .logo-row td { vertical-align: middle; width: 50%; }
            .logo-row img { max-height: 65px; max-width: 200px; object-fit: contain; }
            .divider { border-top: 2px solid #005eb8; margin: 20px 0; }
            .report-title { font-size: 24pt; font-weight: 900; color: #005eb8; text-transform: uppercase; letter-spacing: 2px; text-align: center; margin: 20px 0 10px 0; }
            .report-meta { font-size: 9pt; color: #666; text-align: center; margin-bottom: 20px; }
            .section-title { font-size: 14pt; font-weight: 800; color: #005eb8; text-transform: uppercase; letter-spacing: 1px; margin: 25px 0 15px 0; padding-bottom: 0; border-bottom: none; }
            .section-title.score-section { margin-top: 30px; }
            .client-info-table { width: 100%; border-collapse: collapse; margin-bottom: 0; background-color: #ffffff; }
            .client-info-table td { padding: 12px 18px; border-bottom: 1px solid #e5e7eb; font-size: 10pt; background-color: #ffffff; }
            .client-info-table td:first-child { font-weight: 700; color: #475569; width: 40%; text-align: ' . $textAlign . '; background-color: #ffffff; }
            .client-info-table td:last-child { color: #1e293b; background-color: #ffffff; }
            .client-info-table tr { background-color: #ffffff; }
            .client-info-table tr:last-child td { border-bottom: none; }
            .score-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; margin-top: 0; border: 1px solid #e5e7eb; background-color: #ffffff !important; }
            .score-table th { padding: 14px 18px; background-color: #005eb8 !important; color: #ffffff !important; font-weight: 800; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px; border: none; }
            .score-table td { padding: 14px 18px; border-top: 1px solid #e5e7eb; font-size: 10pt; color: #1a1a1a !important; background-color: #ffffff !important; }
            .score-cell { font-weight: 700; color: white; text-align: center; }
            .finding-item { margin-bottom: 25px; page-break-inside: avoid; }
            .finding-item:last-child { margin-bottom: 0; }
            .finding-question { font-weight: 800; font-size: 11.5pt; color: #005eb8; margin-bottom: 15px; text-align: ' . $textAlign . '; padding-bottom: 0; border-bottom: none; }
            .comment-text { font-size: 10pt; color: #1a1a1a; line-height: 1.6; background: transparent !important; }
            .comment-block { padding: 100px !important; }
        </style></head><body class="' . $arabicClass . '">';
        $html .= '<div class="container">';
        
        // Report Header Section
        $html .= '<div class="report-header">';
        // Logo Row - Use table for TCPDF compatibility
        $html .= '<div class="logo-row">';
        $html .= '<table width="100%" cellpadding="0" cellspacing="0" border="0">';
        $html .= '<tr>';
        
        // Left cell - Site Logo
        $html .= '<td style="text-align: left; vertical-align: middle; width: 50%;">';
        if ($siteLogo) {
            $siteLogoMedia = $siteLogo;
            if (is_int($siteLogoMedia) || is_string($siteLogoMedia)) {
                $siteLogoMedia = \Awcodes\Curator\Models\Media::find($siteLogoMedia);
            }
            if ($siteLogoMedia && $siteLogoMedia instanceof \Awcodes\Curator\Models\Media) {
                $logoUrl = $siteLogoMedia->url;
                $html .= '<img src="' . htmlspecialchars($logoUrl) . '" alt="Site Logo" style="height: 80px; max-width: 200px;" />';
            }
        }
        $html .= '</td>';
        
        // Right cell - Client Logo
        $html .= '<td style="text-align: right; vertical-align: middle; width: 50%;">';
        if ($visit->client && $visit->client->logo) {
            $clientLogo = $visit->client->logo;
            if (is_int($clientLogo) || is_string($clientLogo)) {
                $clientLogo = \Awcodes\Curator\Models\Media::find($clientLogo);
            }
            if ($clientLogo && $clientLogo instanceof \Awcodes\Curator\Models\Media) {
                $logoUrl = $clientLogo->url;
                $html .= '<img src="' . htmlspecialchars($logoUrl) . '" alt="' . htmlspecialchars($visit->client->name) . '" style="height: 80px; max-width: 200px;" />';
            }
        }
        $html .= '</td>';
        
        $html .= '</tr>';
        $html .= '</table>';
        $html .= '</div>';
        
        // Divider
        $html .= '<div class="divider"></div>';
        
        // Report Title
        $html .= '<div class="report-title">' . ($formLanguage === 'ar' ? 'تقرير الزيارة' : 'INSPECTION REPORT') . '</div>';
        
        // Report Metadata
        $reportDate = $visit->check_in ? $visit->check_in->format('Y-m-d') : now()->format('Y-m-d');
        $html .= '<div class="report-meta">' . ($formLanguage === 'ar' ? 'رقم التقرير: VIS-' . $visit->id . ' | التاريخ: ' . $reportDate : 'Report ID: VIS-' . $visit->id . ' | Date: ' . $reportDate) . '</div>';
        
        // Divider
        $html .= '<div class="divider"></div>';
        $html .= '</div>';
        
        // Client Information Section
        $html .= '<div class="section-title">' . ($formLanguage === 'ar' ? 'معلومات العميل' : 'CLIENT INFORMATION') . '</div>';
        $html .= '<table class="client-info-table" width="100%" cellpadding="0" cellspacing="0">';
        $html .= '<tr><td>' . ($formLanguage === 'ar' ? 'اسم العميل' : 'Client Name') . '</td><td>' . htmlspecialchars($visit->client->name ?? 'N/A') . '</td></tr>';
        $html .= '<tr><td>' . ($formLanguage === 'ar' ? 'نوع الزيارة' : 'Visit Type') . '</td><td>' . htmlspecialchars($visit->form ? $visit->form->getLocalizedTitle() : 'N/A') . '</td></tr>';
        $html .= '<tr><td>' . ($formLanguage === 'ar' ? 'اسم المفتش' : 'Inspector') . '</td><td>' . htmlspecialchars($visit->admin ? ($visit->admin->first_name . ' ' . $visit->admin->last_name) : 'N/A') . '</td></tr>';
        $html .= '<tr><td>' . ($formLanguage === 'ar' ? 'تاريخ الزيارة' : 'Visit Date') . '</td><td>' . ($visit->check_in ? $visit->check_in->format('Y-m-d') : 'N/A') . '</td></tr>';
        $html .= '<tr><td>' . ($formLanguage === 'ar' ? 'الفرع' : 'Branch') . '</td><td>' . htmlspecialchars($visit->branch->name ?? 'N/A') . '</td></tr>';
        $html .= '<tr><td>' . ($formLanguage === 'ar' ? 'النتيجة الكلية' : 'Total Score') . '</td><td style="color: ' . $scoreBgColor . '; font-weight: 800; font-size: 12pt;">' . number_format($calculatedScore, 2) . '%</td></tr>';
        if ($visit->form && $visit->form->has_pass_fail) {
            $passFailColor = $passFailStatus === 'pass' ? '#22c55e' : '#ef4444';
            $passFailText = $passFailStatus === 'pass' ? ($formLanguage === 'ar' ? 'نجح' : 'Pass') : ($formLanguage === 'ar' ? 'فشل' : 'Fail');
            $html .= '<tr><td>' . ($formLanguage === 'ar' ? 'الحالة' : 'Status') . '</td><td style="color: ' . $passFailColor . '; font-weight: 700;">' . htmlspecialchars($passFailText) . '</td></tr>';
        }
        $html .= '</table>';
        $html .= '<div style="height: 30px;"></div>';
        
        // Score Analysis Section
        if ($visit->status === 'completed' && !empty($scoreAnalysis)) {
            $html .= '<div class="section-title score-section" style="page-break-inside: avoid;">' . ($formLanguage === 'ar' ? 'تحليل النتائج' : 'SCORE ANALYSIS') . '</div>';
            $html .= '<div style="margin-bottom: 30px;">';
            $html .= '<table width="100%" cellpadding="5" cellspacing="0" border="1" bordercolor="#e5e7eb" bgcolor="#ffffff">';
            // Header row
            $html .= '<tr bgcolor="#005eb8">';
            $html .= '<th bgcolor="#005eb8" style="color: #ffffff; padding: 14px 18px; font-weight: 800; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px; text-align: ' . $textAlign . '; border: 1px solid #005eb8; width: 40%;">' . ($formLanguage === 'ar' ? 'اسم القسم' : 'Section Name') . '</th>';
            $html .= '<th bgcolor="#005eb8" style="color: #ffffff; padding: 14px 18px; font-weight: 800; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px; text-align: center; border: 1px solid #005eb8; width: 30%;">' . ($formLanguage === 'ar' ? 'نتيجة القسم' : 'Section Score') . '</th>';
            $html .= '<th bgcolor="#005eb8" style="color: #ffffff; padding: 14px 18px; font-weight: 800; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px; text-align: center; border: 1px solid #005eb8; width: 30%;">' . ($formLanguage === 'ar' ? 'الخصم' : 'Deduction') . '</th>';
            $html .= '</tr>';
            foreach ($scoreAnalysis as $item) {
                $score = $item['score'];
                $deduction = $item['deduction'] ?? 0;
                $scoreBg = $score >= 95 ? '#9ca3af' : ($score >= 90 ? '#22c55e' : ($score >= 80 ? '#f97316' : '#ef4444'));
                $html .= '<tr bgcolor="#ffffff">';
                $html .= '<td bgcolor="#ffffff" style="padding: 14px 18px; border: 1px solid #e5e7eb; font-size: 10pt; color: #1a1a1a;">' . htmlspecialchars($item['section_name']) . '</td>';
                $html .= '<td bgcolor="' . $scoreBg . '" style="padding: 14px 18px; border: 1px solid #e5e7eb; font-size: 10pt; font-weight: 700; color: white; text-align: center;">' . number_format($score, 2) . '%</td>';
                $html .= '<td bgcolor="#ffffff" style="padding: 14px 18px; border: 1px solid #e5e7eb; font-size: 10pt; color: #1a1a1a; text-align: center; font-weight: 600;">' . number_format($deduction, 2) . '%</td>';
                $html .= '</tr>';
            }
            $html .= '</table>';
            $html .= '</div>';
        }
        
        // Color Guide Table - Always show when visit is completed
        if ($visit->status === 'completed') {
            $html .= '<div style="page-break-inside: avoid; margin-top: 30px;">';
            $html .= '<table width="100%" cellpadding="5" cellspacing="0" border="1" bordercolor="#e5e7eb" bgcolor="#ffffff">';
            // Set locale for translations
            $originalLocale = app()->getLocale();
            app()->setLocale($formLanguage);
            
            // Header row
            $html .= '<tr bgcolor="#005eb8">';
            $html .= '<th bgcolor="#005eb8" colspan="2" style="color: #ffffff; padding: 14px 18px; font-weight: 800; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px; text-align: center; border: 1px solid #005eb8;">' . strtoupper(__('Color Guide')) . '</th>';
            $html .= '</tr>';
            // Color guide rows
            $colorGuide = [
                ['color' => '#9ca3af', 'range' => '95% - 100%'],
                ['color' => '#22c55e', 'range' => '90% - 94%'],
                ['color' => '#f97316', 'range' => '80% - 89%'],
                ['color' => '#ef4444', 'range' => __('Below 80%')],
            ];
            foreach ($colorGuide as $guide) {
                $html .= '<tr bgcolor="#ffffff">';
                $html .= '<td bgcolor="' . $guide['color'] . '" style="padding: 14px 18px; border: 1px solid #e5e7eb; width: 50%;"></td>';
                $html .= '<td bgcolor="#ffffff" style="padding: 14px 18px; border: 1px solid #e5e7eb; font-size: 10pt; color: #1a1a1a; text-align: ' . $textAlign . '; font-weight: 600; width: 50%;">' . htmlspecialchars($guide['range']) . '</td>';
                $html .= '</tr>';
            }
            
            // Restore original locale
            app()->setLocale($originalLocale);
            $html .= '</table>';
            $html .= '</div>';
        }
        
        // Inspection Findings Section
        $commentedItems = $this->collectCommentedItems($submissionData, $fieldComments, $formLanguage);
        
        if (!empty($commentedItems)) {
            $html .= '<div class="section-title" style="page-break-before: always;">' . ($formLanguage === 'ar' ? 'نتائج الزيارة' : 'INSPECTION FINDINGS') . '</div>';
            
            foreach ($commentedItems as $item) {
                // Get field color - handle null, empty string, or missing color
                $rawColor = $item['color'] ?? null;
                $hasFieldColor = !empty($rawColor) && is_string($rawColor);
                
                if ($hasFieldColor) {
                    // Ensure color has # prefix
                    $fieldColor = (strpos($rawColor, '#') === 0) ? $rawColor : '#' . $rawColor;
                    
                    // Extract RGB values for field color
                    $hex = str_replace('#', '', $fieldColor);
                    if (strlen($hex) == 3) {
                        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
                    }
                    // Validate hex is 6 characters
                    if (strlen($hex) == 6 && ctype_xdigit($hex)) {
                        $r = hexdec(substr($hex, 0, 2));
                        $g = hexdec(substr($hex, 2, 2));
                        $b = hexdec(substr($hex, 4, 2));
                    } else {
                        // Invalid color, treat as no color
                        $hasFieldColor = false;
                        $fieldColor = '#005eb8'; // For text color only
                        $r = 0; $g = 94; $b = 184;
                    }
                } else {
                    // No field color - use default blue only for text/border, not background
                    $fieldColor = '#005eb8';
                    $r = 0; $g = 94; $b = 184;
                }
                
                // Build question card style - only apply background if field has color
                if ($hasFieldColor) {
                    // Calculate blended color: 50% field color + 50% white (simulates 0.5 opacity)
                    $blendedR = round($r * 0.5 + 255 * 0.5);
                    $blendedG = round($g * 0.5 + 255 * 0.5);
                    $blendedB = round($b * 0.5 + 255 * 0.5);
                    $cardBgRgba = 'rgb(' . $blendedR . ', ' . $blendedG . ', ' . $blendedB . ')';
                } else {
                    $cardBgRgba = 'rgb(255, 255, 255)'; // White for comments too
                }
                
                // Build table style for question card
                $tableStyle = 'width: 100%; margin-bottom: 15px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); background-color: ' . $cardBgRgba . ';';
                if ($isRtl) {
                    $tableStyle .= ' border-right: 3px solid ' . htmlspecialchars($fieldColor) . ';';
                } else {
                    $tableStyle .= ' border-left: 3px solid ' . htmlspecialchars($fieldColor) . ';';
                }
                
                // Question Card as table
                $html .= '<table class="finding-item" cellpadding="10" cellspacing="0" style="' . $tableStyle . '"><tr><td>';
                
                // Question Label with Section Name
                $html .= '<div style="font-weight: 700; color: #1f2937; margin-bottom: 12px; font-size: 11pt;">';
                if (!empty($item['section'])) {
                    $html .= '<div style="font-weight: 800; color: #000000; margin-bottom: 2px; font-size: 10pt; text-transform: uppercase; letter-spacing: 0.5px;">' . htmlspecialchars($item['section']) . '</div>';
                }
                $html .= '<div>' . htmlspecialchars($item['label']) . '</div>';
                $html .= '</div>';
                
                // Comments (transparent background, border with field color)
                foreach ($item['comments'] as $comment) {
                    if (is_array($comment) && !empty($comment)) {
                        $commenterType = $comment['commenter_type'] ?? '';
                        // Skip Manager comments
                        if (str_contains($commenterType, 'Manager')) {
                            continue;
                        }
                        $isAdmin = str_contains($commenterType, 'Admin');
                        $commenterName = $isAdmin ? ($formLanguage === 'ar' ? 'المفتش' : 'Admin') : ($formLanguage === 'ar' ? 'العميل' : 'Client');
                        if ($isRtl) {
                            $html .= '<table cellpadding="15" cellspacing="0" style="width: 100%; margin-top: 12px; margin-right: 20px; border-top: none; border-right: 3px solid ' . htmlspecialchars($fieldColor) . '; border-left: none; border-bottom: none; border-radius: 6px; background-color: ' . $cardBgRgba . ';"><tr><td>';
                        } else {
                            $html .= '<table cellpadding="15" cellspacing="0" style="width: 100%; margin-top: 12px; margin-left: 20px; border-top: none; border-left: 3px solid ' . htmlspecialchars($fieldColor) . '; border-right: none; border-bottom: none; border-radius: 6px; background-color: ' . $cardBgRgba . ';"><tr><td>';
                        }
                        $html .= '<div style="font-size: 9pt; color: #005eb8 !important; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">' . htmlspecialchars($commenterName) . ':</div>';
                        $html .= '<div style="font-size: 10pt; color: #005eb8; line-height: 1.6;">' . htmlspecialchars($comment['text'] ?? '') . '</div>';
                        
                        // Attachments
                        if (!empty($comment['attachments'])) {
                            $html .= '<div style="margin-top: 8px;">';
                            foreach ($comment['attachments'] as $attachment) {
                                $filePath = $attachment['file_path'] ?? '';
                                if ($filePath) {
                                    $url = url('storage/' . $filePath);
                                    $fileName = $attachment['file_name'] ?? ($formLanguage === 'ar' ? 'مرفق' : 'Attachment');
                                    $html .= '<a href="' . htmlspecialchars($url) . '" style="color: #005eb8 !important; text-decoration: none; font-size: 9pt; font-weight: 600; margin-right: 8px;">' . htmlspecialchars($fileName) . '</a>';
                                }
                            }
                            $html .= '</div>';
                        }
                        $html .= '</td></tr></table>';
                    }
                }
                
                $html .= '</td></tr></table>'; // Close question card table
            }
        }
        
        $html .= '</div></body></html>';
        
        return $html;
    }
    
    /**
     * Collect commented items matching blade template structure
     */
    protected function collectCommentedItems($submissionData, $fieldComments, $formLanguage)
    {
        $commentedItems = [];
        
        foreach ($submissionData['sections'] ?? [] as $sectionData) {
            // Extract section title
            $sectionTitle = is_array($sectionData['title'] ?? null) 
                ? ($sectionData['title'][$formLanguage] ?? $sectionData['title']['en'] ?? 'Untitled Section')
                : ($sectionData['title'] ?? 'Untitled Section');
            
            // Check section-level fields
            foreach ($sectionData['fields'] ?? [] as $field) {
                if (isset($fieldComments[$field['id']]) && !empty($fieldComments[$field['id']])) {
                    $comments = $fieldComments[$field['id']];
                    $fieldLabel = is_array($field['label']) ? ($field['label'][$formLanguage] ?? $field['label']['en'] ?? '') : $field['label'];
                    
                    // Check if checklist or regular
                    $firstKey = array_key_first($comments);
                    if (is_string($firstKey) && str_starts_with($firstKey, 'option_')) {
                        // Checklist - add each option with comments
                        foreach ($comments as $optionKey => $optionComments) {
                            if (!empty($optionComments) && is_array($optionComments)) {
                                $optionIndex = str_replace('option_', '', $optionKey);
                                $option = $field['options'][$optionIndex] ?? [];
                                $optionLabel = is_array($option) && isset($option['label']) 
                                    ? (is_array($option['label']) ? ($option['label'][$formLanguage] ?? $option['label']['en'] ?? '') : $option['label'])
                                    : "Option {$optionIndex}";
                                
                                $commentedItems[] = [
                                    'section' => $sectionTitle,
                                    'subsection' => null,
                                    'label' => $fieldLabel . ' - ' . $optionLabel,
                                    'comments' => $optionComments,
                                    'color' => $field['color'] ?? null
                                ];
                            }
                        }
                    } else {
                        // Regular field
                        $hasActual = false;
                        foreach ($comments as $c) {
                            if (is_array($c) && !empty($c)) {
                                $hasActual = true;
                                break;
                            }
                        }
                        if ($hasActual) {
                            $commentedItems[] = [
                                'section' => $sectionTitle,
                                'subsection' => null,
                                'label' => $fieldLabel,
                                'comments' => $comments,
                                'color' => $field['color'] ?? null
                            ];
                        }
                    }
                }
            }
            
            // Check all subsections (both regular and individual)
            foreach ($sectionData['subsections'] ?? [] as $subsectionData) {
                // Extract subsection title
                $subsectionTitle = is_array($subsectionData['title'] ?? null)
                    ? ($subsectionData['title'][$formLanguage] ?? $subsectionData['title']['en'] ?? 'Untitled Subsection')
                    : ($subsectionData['title'] ?? 'Untitled Subsection');
                
                foreach ($subsectionData['fields'] ?? [] as $field) {
                    if (isset($fieldComments[$field['id']]) && !empty($fieldComments[$field['id']])) {
                        $comments = $fieldComments[$field['id']];
                        $fieldLabel = is_array($field['label']) ? ($field['label'][$formLanguage] ?? $field['label']['en'] ?? '') : $field['label'];
                        
                        $firstKey = array_key_first($comments);
                        if (is_string($firstKey) && str_starts_with($firstKey, 'option_')) {
                            foreach ($comments as $optionKey => $optionComments) {
                                if (!empty($optionComments) && is_array($optionComments)) {
                                    $optionIndex = str_replace('option_', '', $optionKey);
                                    $option = $field['options'][$optionIndex] ?? [];
                                    $optionLabel = is_array($option) && isset($option['label']) 
                                        ? (is_array($option['label']) ? ($option['label'][$formLanguage] ?? $option['label']['en'] ?? '') : $option['label'])
                                        : "Option {$optionIndex}";
                                    
                                    $commentedItems[] = [
                                        'section' => $sectionTitle,
                                        'subsection' => $subsectionTitle,
                                        'label' => $fieldLabel . ' - ' . $optionLabel,
                                        'comments' => $optionComments,
                                        'color' => $field['color'] ?? null
                                    ];
                                }
                            }
                        } else {
                            $hasActual = false;
                            foreach ($comments as $c) {
                                if (is_array($c) && !empty($c)) {
                                    $hasActual = true;
                                    break;
                                }
                            }
                            if ($hasActual) {
                                $commentedItems[] = [
                                    'section' => $sectionTitle,
                                    'subsection' => $subsectionTitle,
                                    'label' => $fieldLabel,
                                    'comments' => $comments,
                                    'color' => $field['color'] ?? null
                                ];
                            }
                        }
                    }
                }
            }
        }
        
        return $commentedItems;
    }
    
    /**
     * Get score color hex code
     */
    protected function getScoreColorHex($color)
    {
        return match($color) {
            'gray' => '#6c757d',
            'green' => '#28a745',
            'orange' => '#ffc107',
            'red' => '#dc3545',
            default => '#000000',
        };
    }
    
    /**
     * Get score background class
     */
    protected function getScoreBgClass($score)
    {
        if ($score >= 95) {
            return 'score-bg-gray';
        } elseif ($score >= 90) {
            return 'score-bg-green';
        } elseif ($score >= 80) {
            return 'score-bg-orange';
        } else {
            return 'score-bg-red';
        }
    }
}

