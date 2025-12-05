<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
trait HasBuilder
{
    public function reorderFields($sectionIndex, $oldIndex, $newIndex, $subsectionIndex = null)
    {
        if ($subsectionIndex !== null) {
            $fields = &$this->sections[$sectionIndex]['subsections'][$subsectionIndex]['fields'];
        } else {
            $fields = &$this->sections[$sectionIndex]['fields'];
        }
        if (!isset($fields[$oldIndex]) || !isset($fields[$newIndex])) {
            return;
        }
        $field = array_splice($fields, $oldIndex, 1)[0];
        array_splice($fields, $newIndex, 0, [$field]);
        foreach ($fields as $i => &$field) {
            $field['order'] = $i + 1;
        }
        unset($field); // Break the reference to prevent affecting subsequent operations
        $this->redistributeFieldWeights($sectionIndex, $subsectionIndex);
        $this->dispatch('fieldsReordered');
    }
    public function reorderSubsections($sectionIndex, $oldIndex, $newIndex)
    {
        if (!isset($this->sections[$sectionIndex]['subsections'][$oldIndex]) || 
            !isset($this->sections[$sectionIndex]['subsections'][$newIndex])) {
            return;
        }
        $subsections = &$this->sections[$sectionIndex]['subsections'];
        $subsection = array_splice($subsections, $oldIndex, 1)[0];
        array_splice($subsections, $newIndex, 0, [$subsection]);
        foreach ($subsections as $i => &$subsection) {
            $subsection['order'] = $i + 1;
        }
        unset($subsection); // Break the reference to prevent affecting subsequent operations
        $this->redistributeAllFieldWeights();
        $this->dispatch('subsectionsReordered');
    }
    public function reorderSections($oldIndex, $newIndex)
    {
        if (!isset($this->sections[$oldIndex]) || !isset($this->sections[$newIndex])) {
            return;
        }
        $section = array_splice($this->sections, $oldIndex, 1)[0];
        array_splice($this->sections, $newIndex, 0, [$section]);
        foreach ($this->sections as $i => &$section) {
            $section['order'] = $i + 1;
        }
        unset($section); // Break the reference to prevent affecting subsequent operations
        $this->dispatch('sectionsReordered');
    }
}
