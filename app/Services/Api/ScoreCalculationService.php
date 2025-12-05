<?php

namespace App\Services\Api;

class ScoreCalculationService
{
    protected $naFields = [];
    protected $answers = [];
    protected $naChecklistOptions = [];
    protected $sectionAdditionalDeductions = [];

    /**
     * Calculate score using FormSubmissionPage's exact algorithm
     * 
     * @param array $sections Sections from snapshot
     * @param array $naFields Field ID => bool (true = NOT N/A, false = IS N/A)
     * @param array $answers Field ID => answer value
     * @param array $naChecklistOptions Field ID => array of option indices that are N/A
     * @param array $sectionAdditionalDeductions Section ID => additional deduction %
     * @return array
     */
    public function calculateScore(
        array $sections,
        array $naFields = [],
        array $answers = [],
        array $naChecklistOptions = [],
        array $sectionAdditionalDeductions = []
    ): array {
        // Convert string keys to integers (mobile app sends string keys via JSON)
        $this->naFields = $this->convertKeysToInt($naFields);
        $this->answers = $this->convertKeysToInt($answers);
        $this->naChecklistOptions = $this->convertKeysToInt($naChecklistOptions);
        $this->sectionAdditionalDeductions = $this->convertKeysToInt($sectionAdditionalDeductions);

        // Convert arrays to objects (matching FormSubmissionPage::convertSnapshotSectionsToObjects)
        $sectionObjects = $this->convertSnapshotSectionsToObjects($sections);

        // EXACT COPY of FormSubmissionPage::recalculateScore() - Line 702
        $weightedSum = 0;
        $scoreBreakdown = [];
        $totalDeductions = 0;
        $naFieldCount = 0;

        foreach ($sectionObjects->whereNull('parent_section_id') as $section) {
            $sectionScore = $this->getSectionScore($section);
            $sectionWeight = $section->weight;
            $weightedContribution = ($sectionScore * $sectionWeight) / 100;
            $weightedSum += $weightedContribution;
            
            $scoreBreakdown[] = [
                'section_id' => $section->id,
                'section_name' => is_array($section->title) 
                    ? ($section->title['ar'] ?? $section->title['en'] ?? 'Untitled Section') 
                    : $section->title,
                'section_score' => $sectionScore,
                'section_weight' => $sectionWeight,
                'weighted_contribution' => $weightedContribution,
            ];
        }

        $calculatedScore = round(max(0, min(100, $weightedSum)), 2);

        return [
            'total_score' => $calculatedScore,
            'score_breakdown' => $scoreBreakdown,
            'total_deductions' => $totalDeductions,
            'na_field_count' => $naFieldCount,
        ];
    }

    /**
     * EXACT COPY of FormSubmissionPage::getSectionScore() - Line 1448
     */
    protected function getSectionScore($section)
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
                // EXACT COPY of admin panel line 1467 (checks undefined variable - always false)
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

        // Handle division by zero
        if ($maxPossibleScore <= 0) {
            return 100 - $totalSectionDeductions;
        }

        return ($achievedScore / $maxPossibleScore) * 100 - $totalSectionDeductions;
    }

    /**
     * EXACT COPY of FormSubmissionPage::getFieldAnswer() - Line 724
     */
    protected function getFieldAnswer($field)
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

    /**
     * EXACT COPY of FormSubmissionPage::getFieldMaxScore() - Line 764
     */
    protected function getFieldMaxScore($field)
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

    /**
     * EXACT COPY of FormSubmissionPage::convertSnapshotSectionsToObjects() - Line 2001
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
                                return (object) $fieldData;
                            })
                        ];
                        $subsection->fields = $subsection->fields ?? collect([]);
                        
                        if ($subsectionData['display_as_individual'] ?? false) {
                            $subsection->subsections = collect([]);
                            $individualSubsections->push($subsection);
                        }
                        
                        return $subsection;
                    })
                    ->filter(fn($subsection) => !($subsection->display_as_individual ?? false)),
                'fields' => collect($sectionData['fields'] ?? [])->map(function ($fieldData) {
                    return (object) $fieldData;
                })
            ];
            
            $section->subsections = $section->subsections ?? collect([]);
            $section->fields = $section->fields ?? collect([]);
            
            return $section;
        });
        
        return $sections->concat($individualSubsections);
    }

    /**
     * Convert array keys from strings to integers
     * Mobile app sends string keys via JSON, but we need integer keys for lookup
     */
    protected function convertKeysToInt(array $data): array
    {
        $converted = [];
        foreach ($data as $key => $value) {
            // Convert string key to int if it's numeric
            $intKey = is_numeric($key) ? (int)$key : $key;
            $converted[$intKey] = $value;
        }
        return $converted;
    }
}

