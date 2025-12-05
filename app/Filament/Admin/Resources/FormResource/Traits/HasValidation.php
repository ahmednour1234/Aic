<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
trait HasValidation
{
    public function validateSectionFieldWeights($sectionIndex)
    {
        $sectionWeight = $this->getSectionWeight($sectionIndex);
        $fieldWeightTotal = $this->getSectionFieldWeightTotal($sectionIndex);
        return abs($sectionWeight - $fieldWeightTotal) < 0.01; // Allow for floating point precision
    }
    public function isFormValid()
    {
        $totalWeight = $this->getTotalWeight();
        return abs($totalWeight - 100) < 0.01; // Allow for floating point precision
    }
    public function isDividerField($fieldType)
    {
        return in_array($fieldType, ['title', 'subtitle']);
    }
    public function getFieldTypes()
    {
        return [
            'title' => ['label' => __('Title'), 'icon' => 'heroicon-o-bars-3', 'color' => 'info', 'description' => __('Section divider (no weight)')],
            'subtitle' => ['label' => __('Subtitle'), 'icon' => 'heroicon-o-minus', 'color' => 'gray', 'description' => __('Sub divider (no weight)')],
            'boolean' => ['label' => __('Boolean'), 'icon' => 'heroicon-o-check-circle', 'color' => 'success', 'description' => __('Yes/No selection')],
            'number-range' => ['label' => __('Number Range'), 'icon' => 'heroicon-o-arrows-right-left', 'color' => 'primary', 'description' => __('Input with min and max values')],
            'checklist' => ['label' => __('Checklist'), 'icon' => 'heroicon-o-clipboard-document-check', 'color' => 'warning', 'description' => __('Multiple items checklist')],
        ];
    }
    public function validateField($field)
    {
        if (empty($field['type'])) {
            return false;
        }
        if (!array_key_exists($field['type'], $this->getFieldTypes())) {
            return false;
        }
        if (!$this->isDividerField($field['type'])) {
            if ($field['is_weight_manual'] ?? false) {
                if (!isset($field['weight']) || $field['weight'] < 0 || $field['weight'] > 100) {
                    return false;
                }
            } else {
                if (!isset($field['weight'])) {
                    return false;
                }
            }
        }
        switch ($field['type']) {
            case 'number-range':
                if (!isset($field['min']) || !isset($field['max']) || !isset($field['step'])) {
                    return false;
                }
                if ($field['min'] >= $field['max']) {
                    return false;
                }
                break;
            case 'checklist':
                if (!isset($field['options']) || !is_array($field['options'])) {
                    return false;
                }
                break;
        }
        return true;
    }
    public function validateSectionFields($sectionIndex)
    {
        if (!isset($this->sections[$sectionIndex])) {
            return false;
        }
        $section = $this->sections[$sectionIndex];
        if (isset($section['fields'])) {
            foreach ($section['fields'] as $field) {
                if (!$this->validateField($field)) {
                    return false;
                }
            }
        }
        if (isset($section['subsections'])) {
            foreach ($section['subsections'] as $subsection) {
                if (isset($subsection['fields'])) {
                    foreach ($subsection['fields'] as $field) {
                        if (!$this->validateField($field)) {
                            return false;
                        }
                    }
                }
            }
        }
        return true;
    }
    public function validateAllSections()
    {
        foreach ($this->sections as $index => $section) {
            if (!$this->validateSectionFields($index)) {
                return false;
            }
        }
        return true;
    }
    public function getValidationErrors()
    {
        $errors = [];
        if (!$this->isFormValid()) {
            $errors[] = 'Total form weight must equal 100%';
        }
        foreach ($this->sections as $index => $section) {
            if (!$this->validateSectionFields($index)) {
                $errors[] = "Section {$index} has invalid fields";
            }
            if (!$this->validateSectionFieldWeights($index)) {
                $errors[] = "Section {$index} field weights don't match section weight";
            }
        }
        return $errors;
    }
}
