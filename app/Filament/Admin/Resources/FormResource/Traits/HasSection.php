<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
trait HasSection
{
    public function createSection()
    {
        $newSection = [
            'id' => null,
            'title' => $this->getLocalizedArray(__('New Section')),
            'description' => $this->getEmptyLocalizedArray(),
            'weight' => 0,
            'deduction' => 0,
            'fields' => [],
            'subsections' => []
        ];
        $this->sections[] = $newSection;
        $this->initializeSectionWeights();
        $this->redistributeAllWeights();
        $this->dispatch('sectionAdded');
    }
    public function editSection($index)
    {
        if (!isset($this->sections[$index])) {
            return;
        }
        $this->editingSectionIndex = $index;
        $this->editingSectionTitle = $this->sections[$index]['title'] ?? $this->getEmptyLocalizedArray();
        $this->editingSectionDescription = $this->sections[$index]['description'] ?? $this->getEmptyLocalizedArray();
        $this->editingSectionWeight = $this->sections[$index]['weight'] ?? 0;
        $this->editingSectionDeduction = $this->sections[$index]['deduction'] ?? 0;
        $this->openSectionModal();
    }
    public function updateSection($index)
    {
        if (!isset($this->sections[$index])) {
            return;
        }
        $this->sections[$index]['title'] = $this->editingSectionTitle;
        $this->sections[$index]['description'] = $this->editingSectionDescription;
        $oldWeight = $this->sections[$index]['weight'];
        $this->sections[$index]['weight'] = $this->editingSectionWeight;
        $this->sections[$index]['deduction'] = $this->editingSectionDeduction;
        if ($oldWeight != $this->editingSectionWeight) {
            $this->sections[$index]['weight_manually_set'] = true;
        } else if (isset($this->editingSectionWeightManuallySet)) {
            $this->sections[$index]['weight_manually_set'] = $this->editingSectionWeightManuallySet;
        }
        if ($oldWeight != $this->editingSectionWeight) {
            if (!empty($this->sections[$index]['fields'])) {
                $this->redistributeFieldWeights($index, null);
            }
            if (!empty($this->sections[$index]['subsections'])) {
                foreach ($this->sections[$index]['subsections'] as $subsectionIndex => $subsection) {
                    $this->redistributeFieldWeights($index, $subsectionIndex);
                }
            }
        }
        $this->closeSectionModal();
        $this->dispatch('sectionUpdated');
    }
    public function duplicateSection($index)
    {
        if (!isset($this->sections[$index])) {
            return;
        }
        $originalSection = $this->sections[$index];
        $newSection = [
            'id' => null,
            'title' => $originalSection['title'] ?? $this->getEmptyLocalizedArray(),
            'description' => $originalSection['description'] ?? $this->getEmptyLocalizedArray(),
            'weight' => $originalSection['weight'] ?? 0,
            'deduction' => $originalSection['deduction'] ?? 0,
            'fields' => [],
            'subsections' => []
        ];
        if (isset($originalSection['fields'])) {
            foreach ($originalSection['fields'] as $field) {
                $newField = $field;
                $newField['id'] = null;
                $newField['_uid'] = 'field_' . uniqid() . '_' . rand(10000, 99999);
                $newField['label'] = $field['label'];
                $newSection['fields'][] = $newField;
            }
        }
        if (isset($originalSection['subsections'])) {
            foreach ($originalSection['subsections'] as $subsection) {
                $newSubsection = $subsection;
                $newSubsection['id'] = null;
                $newSubsection['title'] = $subsection['title'] ?? $this->getEmptyLocalizedArray();
                if (isset($subsection['fields']) && is_array($subsection['fields'])) {
                    $newSubsection['fields'] = [];  // Initialize empty, then populate
                    foreach ($subsection['fields'] as $field) {
                        $newField = $field;
                        $newField['id'] = null;
                        $newField['_uid'] = 'field_' . uniqid() . '_' . rand(10000, 99999);
                        $newField['label'] = $field['label'];
                        $newSubsection['fields'][] = $newField;
                    }
                }
                $newSection['subsections'][] = $newSubsection;
            }
        }
        array_splice($this->sections, $index + 1, 0, [$newSection]);
        $this->initializeSectionWeights();
        $this->redistributeAllWeights();
        $this->dispatch('sectionDuplicated');
    }
    public function deleteSection($index)
    {
        if (!isset($this->sections[$index])) {
            return;
        }
        array_splice($this->sections, $index, 1);
        $this->distributeSectionWeights();
        $this->redistributeAllWeights();
        $this->dispatch('sectionDeleted');
    }
    public function moveSectionUp($index)
    {
        if ($index <= 0 || !isset($this->sections[$index])) {
            return;
        }
        $temp = $this->sections[$index];
        $this->sections[$index] = $this->sections[$index - 1];
        $this->sections[$index - 1] = $temp;
        foreach ($this->sections as $i => &$section) {
            $section['order'] = $i + 1;
        }
        unset($section); // Break the reference to prevent affecting subsequent operations
        $this->redistributeAllWeights();
        $this->dispatch('sectionMovedUp');
    }
    public function moveSectionDown($index)
    {
        if ($index >= count($this->sections) - 1 || !isset($this->sections[$index])) {
            return;
        }
        $temp = $this->sections[$index];
        $this->sections[$index] = $this->sections[$index + 1];
        $this->sections[$index + 1] = $temp;
        foreach ($this->sections as $i => &$section) {
            $section['order'] = $i + 1;
        }
        unset($section); // Break the reference to prevent affecting subsequent operations
        $this->redistributeAllWeights();
        $this->dispatch('sectionMovedDown');
    }
    public function openSectionModal()
    {
        $this->showSectionModal = true;
    }
    public function closeSectionModal()
    {
        $this->showSectionModal = false;
        $this->editingSectionIndex = null;
        $this->editingSectionTitle = $this->getEmptyLocalizedArray();
        $this->editingSectionDescription = $this->getEmptyLocalizedArray();
        $this->editingSectionWeight = 0;
        $this->editingSectionDeduction = 0;
    }
    public function saveSectionChanges()
    {
        if ($this->editingSectionIndex !== null) {
            $this->updateSection($this->editingSectionIndex);
        }
    }
    public function saveSection()
    {
        if ($this->editingSectionIndex !== null) {
            $this->dispatch('$refresh');
            $this->closeSectionModal();
            \Filament\Notifications\Notification::make()
                ->title(__('Section updated successfully'))
                ->success()
                ->send();
        }
    }
}
