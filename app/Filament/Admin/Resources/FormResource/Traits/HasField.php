<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
trait HasField
{
    public function addField($sectionIndex, $subsectionIndex = null, $fieldType = 'text')
    {
        if (!isset($this->sections[$sectionIndex])) {
            return;
        }
        $newField = [
            'id' => null,
            '_uid' => 'field_' . uniqid() . '_' . rand(10000, 99999), // Add unique identifier for proper tracking
            'label' => $this->getLocalizedFieldLabel($fieldType),
            'type' => $fieldType,
            'helper_text' => $this->getEmptyLocalizedArray(),
            'is_required' => false,
            'deduction' => 0,
            'score' => 1,
            'weight' => 0,
            'is_weight_manual' => false,
            'color' => null,
            'order' => 0
        ];
        switch ($fieldType) {
            case 'number-range':
                $newField['min'] = 0;
                $newField['max'] = 100;
                $newField['step'] = 1;
                $newField['value'] = 50;
                break;
            case 'checklist':
                $newField['options'] = $this->getDefaultFieldOptions($fieldType);
                break;
        }
        if ($subsectionIndex !== null) {
            if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex])) {
                return;
            }
            $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][] = $newField;
        } else {
            $this->sections[$sectionIndex]['fields'][] = $newField;
        }
        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        $this->dispatch('$refresh');
        $this->dispatch('fieldAdded');
    }
    public function findFieldByUid($fieldUid)
    {
        foreach ($this->sections as $sectionIndex => $section) {
            if (isset($section['fields'])) {
                foreach ($section['fields'] as $fieldIndex => $field) {
                    if (isset($field['_uid']) && $field['_uid'] === $fieldUid) {
                        return [
                            'field' => $field,
                            'sectionIndex' => $sectionIndex,
                            'fieldIndex' => $fieldIndex,
                            'subsectionIndex' => null
                        ];
                    }
                }
            }
            if (isset($section['subsections'])) {
                foreach ($section['subsections'] as $subsectionIndex => $subsection) {
                    if (isset($subsection['fields'])) {
                        foreach ($subsection['fields'] as $fieldIndex => $field) {
                            if (isset($field['_uid']) && $field['_uid'] === $fieldUid) {
                                return [
                                    'field' => $field,
                                    'sectionIndex' => $sectionIndex,
                                    'fieldIndex' => $fieldIndex,
                                    'subsectionIndex' => $subsectionIndex
                                ];
                            }
                        }
                    }
                }
            }
        }
        return null;
    }
    public function editFieldByUid($fieldUid)
    {
        $fieldData = $this->findFieldByUid($fieldUid);
        if (!$fieldData) {
            return;
        }
        $this->editField($fieldData['sectionIndex'], $fieldData['fieldIndex'], $fieldData['subsectionIndex']);
    }
    public function editField($sectionIndex, $fieldIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            $field = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex];
        } else {
            if (!isset($this->sections[$sectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            $field = $this->sections[$sectionIndex]['fields'][$fieldIndex];
        }
        $this->editingFieldSectionIndex = $sectionIndex;
        $this->editingFieldIndex = $fieldIndex;
        $this->editingSubsectionIndex = $subsectionIndex;
        $this->editingFieldLabel = $field['label'] ?? $this->getEmptyLocalizedArray();
        $this->editingFieldHelperText = $field['helper_text'] ?? $this->getEmptyLocalizedArray();
        $this->editingFieldType = $field['type'] ?? 'text';
        $this->editingFieldIsRequired = $field['is_required'] ?? false;
        $this->editingFieldDeduction = $field['deduction'] ?? 0;
        $this->editingFieldScore = $field['score'] ?? 1;
        $this->editingFieldWeight = $field['weight'] ?? 0;
        $this->editingFieldIsWeightManual = $field['is_weight_manual'] ?? false;
        $this->editingFieldColor = $field['color'] ?? null;
        if ($field['type'] === 'number-range') {
            $this->editingFieldMin = $field['min'] ?? 0;
            $this->editingFieldMax = $field['max'] ?? 100;
            $this->editingFieldStep = $field['step'] ?? 1;
            $this->editingFieldValue = $field['value'] ?? 50;
        } elseif ($field['type'] === 'checklist') {
            $this->editingFieldOptions = $field['options'] ?? $this->getDefaultFieldOptions('checklist');
        }
        $this->openFieldModal();
    }
    public function updateField($sectionIndex, $fieldIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            $field = &$this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex];
        } else {
            if (!isset($this->sections[$sectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            $field = &$this->sections[$sectionIndex]['fields'][$fieldIndex];
        }
        $field['label'] = $this->editingFieldLabel;
        $field['helper_text'] = $this->editingFieldHelperText;
        $field['type'] = $this->editingFieldType;
        $field['is_required'] = $this->editingFieldIsRequired;
        $field['deduction'] = $this->editingFieldDeduction;
        $field['score'] = $this->editingFieldScore;
        $field['weight'] = $this->editingFieldWeight;
        $field['is_weight_manual'] = $this->editingFieldIsWeightManual;
        $field['color'] = $this->editingFieldColor;
        if ($this->editingFieldType === 'number-range') {
            $field['min'] = $this->editingFieldMin;
            $field['max'] = $this->editingFieldMax;
            $field['step'] = $this->editingFieldStep;
            $field['value'] = $this->editingFieldValue;
        } elseif ($this->editingFieldType === 'checklist') {
            $field['options'] = $this->editingFieldOptions;
        }
        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        $this->closeFieldModal();
        $this->dispatch('fieldUpdated');
    }
    public function duplicateField($sectionIndex, $fieldIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            $originalField = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex];
        } else {
            if (!isset($this->sections[$sectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            $originalField = $this->sections[$sectionIndex]['fields'][$fieldIndex];
        }
        $newField = $originalField;
        $newField['id'] = null;
        $newField['_uid'] = 'field_' . uniqid() . '_' . rand(10000, 99999); // Add unique identifier for duplicated fields
        $newField['label'] = $this->getLocalizedArray(__('Copy of ') . ($originalField['label'][$this->getDefaultLanguage()] ?? 'Field'));
        if (isset($originalField['options'])) {
            $newField['options'] = $originalField['options'];
        }
        if (isset($originalField['min'])) {
            $newField['min'] = $originalField['min'];
        }
        if (isset($originalField['max'])) {
            $newField['max'] = $originalField['max'];
        }
        if (isset($originalField['step'])) {
            $newField['step'] = $originalField['step'];
        }
        if (isset($originalField['value'])) {
            $newField['value'] = $originalField['value'];
        }
        if ($subsectionIndex !== null) {
            array_splice($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'], $fieldIndex + 1, 0, [$newField]);
            foreach ($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'] as $index => $field) {
                $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$index]['order'] = $index + 1;
            }
        } else {
            array_splice($this->sections[$sectionIndex]['fields'], $fieldIndex + 1, 0, [$newField]);
            foreach ($this->sections[$sectionIndex]['fields'] as $index => $field) {
                $this->sections[$sectionIndex]['fields'][$index]['order'] = $index + 1;
            }
        }
        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        $this->dispatch('$refresh');
        $this->dispatch('fieldDuplicated');
    }
    public function deleteField($sectionIndex, $fieldIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            array_splice($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'], $fieldIndex, 1);
        } else {
            if (!isset($this->sections[$sectionIndex]['fields'][$fieldIndex])) {
                return;
            }
            array_splice($this->sections[$sectionIndex]['fields'], $fieldIndex, 1);
        }
        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        $this->dispatch('$refresh');
        $this->dispatch('fieldDeleted');
    }
    public function moveFieldUp($sectionIndex, $fieldIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            $fields = &$this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'];
        } else {
            $fields = &$this->sections[$sectionIndex]['fields'];
        }
        if ($fieldIndex <= 0 || !isset($fields[$fieldIndex])) {
            return;
        }
        $temp = $fields[$fieldIndex];
        $fields[$fieldIndex] = $fields[$fieldIndex - 1];
        $fields[$fieldIndex - 1] = $temp;
        foreach ($fields as $i => &$field) {
            $field['order'] = $i + 1;
        }
        unset($field); // Break the reference to prevent affecting subsequent operations
        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        $this->dispatch('fieldMovedUp');
    }
    public function moveFieldDown($sectionIndex, $fieldIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            $fields = &$this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'];
        } else {
            $fields = &$this->sections[$sectionIndex]['fields'];
        }
        if ($fieldIndex >= count($fields) - 1 || !isset($fields[$fieldIndex])) {
            return;
        }
        $temp = $fields[$fieldIndex];
        $fields[$fieldIndex] = $fields[$fieldIndex + 1];
        $fields[$fieldIndex + 1] = $temp;
        foreach ($fields as $i => &$field) {
            $field['order'] = $i + 1;
        }
        unset($field); // Break the reference to prevent affecting subsequent operations
        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        $this->dispatch('fieldMovedDown');
    }
    public function openFieldModal()
    {
        $this->showFieldModal = true;
    }
    public function closeFieldModal()
    {
        $this->showFieldModal = false;
        $this->editingFieldSectionIndex = null;
        $this->editingFieldIndex = null;
        $this->editingSubsectionIndex = null;
        $this->editingFieldLabel = $this->getEmptyLocalizedArray();
        $this->editingFieldHelperText = $this->getEmptyLocalizedArray();
        $this->editingFieldType = 'text';
        $this->editingFieldIsRequired = false;
        $this->editingFieldDeduction = 0;
        $this->editingFieldScore = 1;
        $this->editingFieldWeight = 0;
        $this->editingFieldIsWeightManual = false;
        $this->editingFieldColor = null;
        $this->editingFieldMin = 0;
        $this->editingFieldMax = 100;
        $this->editingFieldStep = 1;
        $this->editingFieldValue = 50;
        $this->editingFieldOptions = $this->getDefaultFieldOptions('checklist');
    }
    public function saveFieldChanges()
    {
        if ($this->editingFieldIndex !== null && $this->editingFieldSectionIndex !== null) {
            $this->updateField($this->editingFieldSectionIndex, $this->editingFieldIndex, $this->editingSubsectionIndex);
        }
    }
    public function saveField()
    {
        $this->saveFieldChanges();
    }
    public function ensureFieldUids()
    {
        foreach ($this->sections as $sectionIndex => $section) {
            if (isset($section['fields'])) {
                foreach ($section['fields'] as $fieldIndex => $field) {
                    if (!isset($field['_uid'])) {
                        $this->sections[$sectionIndex]['fields'][$fieldIndex]['_uid'] = 'field_' . uniqid() . '_' . rand(10000, 99999);
                    }
                }
            }
            if (isset($section['subsections'])) {
                foreach ($section['subsections'] as $subsectionIndex => $subsection) {
                    if (isset($subsection['fields'])) {
                        foreach ($subsection['fields'] as $fieldIndex => $field) {
                            if (!isset($field['_uid'])) {
                                $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex]['_uid'] = 'field_' . uniqid() . '_' . rand(10000, 99999);
                            }
                        }
                    }
                }
            }
        }
    }
    public function handleFieldTypeChange($sectionIndex, $fieldIndex)
    {
        $this->editingFieldMin = 0;
        $this->editingFieldMax = 100;
        $this->editingFieldStep = 1;
        $this->editingFieldValue = 50;
        $this->editingFieldOptions = $this->getDefaultFieldOptions('checklist');
    }
    public function addOption($sectionIndex, $fieldIndex, $subsectionIndex = null)
    {
        $newOption = ['label' => $this->getEmptyLocalizedArray()];
        // Add to editingFieldOptions (for UI binding)
        $this->editingFieldOptions[] = $newOption;
        // Also add to sections (for persistence)
        if ($subsectionIndex !== null) {
            $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex]['options'][] = $newOption;
        } else {
            $this->sections[$sectionIndex]['fields'][$fieldIndex]['options'][] = $newOption;
        }
        $this->dispatch('$refresh');
    }
    public function removeOption($sectionIndex, $fieldIndex, $optionIndex, $subsectionIndex = null)
    {
        // Remove from editingFieldOptions (for UI binding)
        if (isset($this->editingFieldOptions[$optionIndex])) {
            unset($this->editingFieldOptions[$optionIndex]);
            $this->editingFieldOptions = array_values($this->editingFieldOptions);
        }
        // Also remove from sections (for persistence)
        if ($subsectionIndex !== null) {
            if (isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex]['options'][$optionIndex])) {
                unset($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex]['options'][$optionIndex]);
                $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex]['options'] = array_values($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'][$fieldIndex]['options']);
            }
        } else {
            if (isset($this->sections[$sectionIndex]['fields'][$fieldIndex]['options'][$optionIndex])) {
                unset($this->sections[$sectionIndex]['fields'][$fieldIndex]['options'][$optionIndex]);
                $this->sections[$sectionIndex]['fields'][$fieldIndex]['options'] = array_values($this->sections[$sectionIndex]['fields'][$fieldIndex]['options']);
            }
        }
        $this->dispatch('$refresh');
    }
}
