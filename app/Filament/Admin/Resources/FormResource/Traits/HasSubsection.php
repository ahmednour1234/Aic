<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
trait HasSubsection
{
    public function createSubsection($parentSectionIndex)
    {
        if (!isset($this->sections[$parentSectionIndex])) {
            return;
        }
        if (!isset($this->sections[$parentSectionIndex]['subsections'])) {
            $this->sections[$parentSectionIndex]['subsections'] = [];
        }
        $newSubsection = [
            'id' => null,
            'title' => $this->getLocalizedArray(__('New Subsection')),
            'description' => $this->getEmptyLocalizedArray(),
            'weight' => 0,
            'deduction' => 0,
            'fields' => [], // Ensure this is a completely new empty array
            '_uid' => 'subsection_' . uniqid() . '_' . rand(10000, 99999) // Add unique identifier to force proper tracking
        ];
        $this->sections[$parentSectionIndex]['subsections'] = array_merge(
            $this->sections[$parentSectionIndex]['subsections'] ?? [],
            [$newSubsection]
        );
        $this->setNewSubsectionWeight($parentSectionIndex);
        $this->dispatch('subsectionAdded');
    }
    public function editSubsection($sectionIndex, $subsectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex])) {
            return;
        }
        $this->editingSectionIndex = $sectionIndex;
        $this->editingSubsectionIndex = $subsectionIndex;
        $this->editingSubsectionTitle = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['title'] ?? $this->getEmptyLocalizedArray();
        $this->editingSubsectionDescription = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['description'] ?? $this->getEmptyLocalizedArray();
        $this->editingSubsectionWeight = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'] ?? 0;
        $this->editingSubsectionDeduction = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['deduction'] ?? 0;
        $this->editingSubsectionWeightManuallySet = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight_manually_set'] ?? false;
        $this->editingSubsectionDisplayAsIndividual = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['display_as_individual'] ?? false;
        $this->openSubsectionModal();
    }
    public function updateSubsection($sectionIndex, $subsectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex])) {
            return;
        }
        $oldWeight = $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'];
        $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['title'] = $this->editingSubsectionTitle;
        $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['description'] = $this->editingSubsectionDescription;
        $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight'] = $this->editingSubsectionWeight;
        $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['deduction'] = $this->editingSubsectionDeduction;
        if ($oldWeight != $this->editingSubsectionWeight) {
            $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight_manually_set'] = true;
        } else {
            $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['weight_manually_set'] = $this->editingSubsectionWeightManuallySet;
        }
        $this->sections[$sectionIndex]['subsections'][$subsectionIndex]['display_as_individual'] = $this->editingSubsectionDisplayAsIndividual;
        if ($oldWeight != $this->editingSubsectionWeight) {
            if (!empty($this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'])) {
                $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
            }
        }
        $this->closeSubsectionModal();
        $this->dispatch('$refresh');
        $this->dispatch('subsectionUpdated');
    }
    public function duplicateSubsection($sectionIndex, $subsectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex])) {
            return;
        }
        $originalSubsection = $this->sections[$sectionIndex]['subsections'][$subsectionIndex];
        $newSubsection = [
            'id' => null,
            'title' => $this->getLocalizedArray(__('Copy of ') . ($originalSubsection['title'][$this->getDefaultLanguage()] ?? 'Subsection')),
            'description' => $originalSubsection['description'] ?? $this->getEmptyLocalizedArray(),
            'weight' => $originalSubsection['weight'] ?? 0,
            'deduction' => $originalSubsection['deduction'] ?? 0,
            'fields' => [],
            '_uid' => 'subsection_' . uniqid() . '_' . rand(10000, 99999) // Add unique identifier for duplicated subsections
        ];
        if (isset($originalSubsection['fields'])) {
            foreach ($originalSubsection['fields'] as $field) {
                $newField = $field;
                $newField['id'] = null;
                $newField['_uid'] = 'field_' . uniqid() . '_' . rand(10000, 99999);
                $newField['label'] = $this->getLocalizedArray(__('Copy of ') . ($field['label'][$this->getDefaultLanguage()] ?? 'Field'));
                $newSubsection['fields'][] = $newField;
            }
        }
        $subsections = $this->sections[$sectionIndex]['subsections'] ?? [];
        array_splice($subsections, $subsectionIndex + 1, 0, [$newSubsection]);
        $this->sections[$sectionIndex]['subsections'] = $subsections;
        $this->initializeSubsectionWeights($sectionIndex);
        $this->dispatch('$refresh');
        $this->dispatch('subsectionDuplicated');
    }
    public function deleteSubsection($sectionIndex, $subsectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex])) {
            return;
        }
        array_splice($this->sections[$sectionIndex]['subsections'], $subsectionIndex, 1);
        $this->distributeSubsectionWeights($sectionIndex);
        $this->redistributeAllFieldWeights();
        $this->dispatch('$refresh');
        $this->dispatch('subsectionDeleted');
    }
    public function moveSubsectionUp($sectionIndex, $subsectionIndex)
    {
        if ($subsectionIndex <= 0 || !isset($this->sections[$sectionIndex]['subsections'][$subsectionIndex])) {
            return;
        }
        $subsections = &$this->sections[$sectionIndex]['subsections'];
        $temp = $subsections[$subsectionIndex];
        $subsections[$subsectionIndex] = $subsections[$subsectionIndex - 1];
        $subsections[$subsectionIndex - 1] = $temp;
        foreach ($subsections as $i => &$subsection) {
            $subsection['order'] = $i + 1;
        }
        unset($subsection); // Break the reference to prevent affecting subsequent operations
        $this->redistributeAllFieldWeights();
        $this->dispatch('$refresh');
        $this->dispatch('subsectionMovedUp');
    }
    public function moveSubsectionDown($sectionIndex, $subsectionIndex)
    {
        $subsections = &$this->sections[$sectionIndex]['subsections'];
        if ($subsectionIndex >= count($subsections) - 1 || !isset($subsections[$subsectionIndex])) {
            return;
        }
        $temp = $subsections[$subsectionIndex];
        $subsections[$subsectionIndex] = $subsections[$subsectionIndex + 1];
        $subsections[$subsectionIndex + 1] = $temp;
        foreach ($subsections as $i => &$subsection) {
            $subsection['order'] = $i + 1;
        }
        unset($subsection); // Break the reference to prevent affecting subsequent operations
        $this->redistributeAllFieldWeights();
        $this->dispatch('$refresh');
        $this->dispatch('subsectionMovedDown');
    }
    public function openSubsectionModal()
    {
        $this->showSubsectionModal = true;
    }
    public function closeSubsectionModal()
    {
        $this->showSubsectionModal = false;
        $this->editingSubsectionIndex = null;
        $this->editingSubsectionTitle = $this->getEmptyLocalizedArray();
        $this->editingSubsectionDescription = $this->getEmptyLocalizedArray();
        $this->editingSubsectionWeight = 0;
        $this->editingSubsectionDeduction = 0;
        $this->editingSubsectionWeightManuallySet = false;
        $this->editingSubsectionDisplayAsIndividual = false;
    }
    public function saveSubsectionChanges()
    {
        if ($this->editingSubsectionIndex !== null && $this->editingSectionIndex !== null) {
            $this->updateSubsection($this->editingSectionIndex, $this->editingSubsectionIndex);
        }
    }
    private function setNewSubsectionWeight($sectionIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'])) {
            return;
        }
        $subsections = &$this->sections[$sectionIndex]['subsections'];
        $subsectionCount = count($subsections);
        if ($subsectionCount === 0) {
            return;
        }
        if ($subsectionCount === 1) {
            $parentWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
            $subsections[0]['weight'] = $parentWeight;
        } else {
            $parentWeight = $this->sections[$sectionIndex]['weight'] ?? 0;
            $weightPerSubsection = $parentWeight / $subsectionCount;
            foreach ($subsections as $index => &$subsection) {
                if (!($subsection['weight_manually_set'] ?? false)) {
                    $subsection['weight'] = round($weightPerSubsection, 2);
                }
            }
            unset($subsection); // Break the reference to prevent affecting subsequent operations
            foreach ($subsections as $subsectionIndex => $subsection) {
                if (!empty($subsection['fields'])) {
                    $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
                }
            }
        }
    }
}
