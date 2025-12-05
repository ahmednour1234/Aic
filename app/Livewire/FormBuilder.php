<?php
namespace App\Livewire;
use Livewire\Component;
use Livewire\WithFileUploads;
class FormBuilder extends Component
{
    use WithFileUploads;
    public $formTitle = 'Demo Form';
    public $formDescription = '';
    public $sections = [];
    public $editingSection = null;
    public $editingField = null;
    public $showSectionModal = false;
    public $showFieldModal = false;
    public $showPreviewModal = false;
    public $sectionForm = [
        'title' => '',
        'description' => '',
        'weight' => 0,
    ];
    public $fieldForm = [
        'label' => '',
        'type' => 'text',
        'helper_text' => '',
        'is_required' => false,
        'weight' => 0,
        'options' => [],
    ];
    public $fieldTypes = [
        'text' => 'Text Input',
        'textarea' => 'Textarea',
        'email' => 'Email',
        'tel' => 'Phone',
        'number' => 'Number',
        'date' => 'Date',
        'select' => 'Select Dropdown',
        'radio' => 'Radio Buttons',
        'checkbox' => 'Checkbox',
    ];
    public function mount()
    {
        $this->sections = [];
    }
    public function testButton()
    {
        $this->dispatch('notify', message: 'Test button works!', type: 'success');
    }
    public function addSection()
    {
        $this->showFieldModal = false;
        $this->showPreviewModal = false;
        $this->sectionForm = [
            'title' => '',
            'description' => '',
            'weight' => 0,
        ];
        $this->editingSection = null;
        $this->showSectionModal = true;
    }
    public function editSection($index)
    {
        $this->showFieldModal = false;
        $this->showPreviewModal = false;
        $section = $this->sections[$index];
        $this->sectionForm = [
            'title' => $section['title'],
            'description' => $section['description'],
            'weight' => $section['weight'],
        ];
        $this->editingSection = $index;
        $this->showSectionModal = true;
    }
    public function saveSection()
    {
        $this->validate([
            'sectionForm.title' => 'required|string|max:255',
            'sectionForm.description' => 'nullable|string',
            'sectionForm.weight' => 'required|numeric|min:0|max:100',
        ]);
        if ($this->editingSection !== null) {
            $this->sections[$this->editingSection]['title'] = $this->sectionForm['title'];
            $this->sections[$this->editingSection]['description'] = $this->sectionForm['description'];
            $this->sections[$this->editingSection]['weight'] = $this->sectionForm['weight'];
        } else {
            $newSection = [
                'id' => count($this->sections) + 1,
                'title' => $this->sectionForm['title'],
                'description' => $this->sectionForm['description'],
                'weight' => $this->sectionForm['weight'],
                'fields' => [],
            ];
            $this->sections[] = $newSection;
        }
        $this->closeSectionModal();
        $this->dispatch('notify', message: 'Section saved successfully!', type: 'success');
    }
    public function removeSection($index)
    {
        unset($this->sections[$index]);
        $this->sections = array_values($this->sections);
        $this->dispatch('notify', message: 'Section removed!', type: 'warning');
    }
    public function closeSectionModal()
    {
        $this->showSectionModal = false;
        $this->editingSection = null;
        $this->sectionForm = [
            'title' => '',
            'description' => '',
            'weight' => 0,
        ];
    }
    public function addField($sectionIndex)
    {
        $this->showSectionModal = false;
        $this->showPreviewModal = false;
        $this->fieldForm = [
            'label' => '',
            'type' => 'text',
            'helper_text' => '',
            'is_required' => false,
            'weight' => 0,
            'options' => [],
        ];
        $this->editingField = null;
        $this->showFieldModal = true;
        $this->editingSection = $sectionIndex;
    }
    public function addFieldFromPalette($sectionIndex, $fieldType)
    {
        $defaultOptions = [];
        if (in_array($fieldType, ['select', 'radio', 'checkbox'])) {
            $defaultOptions = [
                ['label' => 'Option 1', 'value' => 'option1'],
                ['label' => 'Option 2', 'value' => 'option2'],
            ];
        }
        $newField = [
            'id' => count($this->sections[$sectionIndex]['fields']) + 1,
            'label' => ucfirst(str_replace('_', ' ', $fieldType)) . ' Field',
            'type' => $fieldType,
            'helper_text' => '',
            'is_required' => false,
            'weight' => 0, // Will be auto-calculated
            'options' => $defaultOptions,
        ];
        $this->sections[$sectionIndex]['fields'][] = $newField;
        $this->recalculateFieldWeights($sectionIndex);
        $this->dispatch('notify', message: 'Field added successfully!', type: 'success');
    }
    public function editField($sectionIndex, $fieldIndex)
    {
        $this->showSectionModal = false;
        $this->showPreviewModal = false;
        $field = $this->sections[$sectionIndex]['fields'][$fieldIndex];
        $this->fieldForm = [
            'label' => $field['label'],
            'type' => $field['type'],
            'helper_text' => $field['helper_text'],
            'is_required' => $field['is_required'],
            'weight' => $field['weight'],
            'options' => $field['options'],
        ];
        $this->editingField = $fieldIndex;
        $this->showFieldModal = true;
        $this->editingSection = $sectionIndex;
    }
    public function saveField()
    {
        $this->validate([
            'fieldForm.label' => 'required|string|max:255',
            'fieldForm.type' => 'required|string',
            'fieldForm.helper_text' => 'nullable|string',
            'fieldForm.is_required' => 'boolean',
            'fieldForm.weight' => 'required|numeric|min:0|max:100',
        ]);
        if ($this->editingField !== null) {
            $this->sections[$this->editingSection]['fields'][$this->editingField]['label'] = $this->fieldForm['label'];
            $this->sections[$this->editingSection]['fields'][$this->editingField]['type'] = $this->fieldForm['type'];
            $this->sections[$this->editingSection]['fields'][$this->editingField]['helper_text'] = $this->fieldForm['helper_text'];
            $this->sections[$this->editingSection]['fields'][$this->editingField]['is_required'] = $this->fieldForm['is_required'];
            $this->sections[$this->editingSection]['fields'][$this->editingField]['weight'] = $this->fieldForm['weight'];
            $this->sections[$this->editingSection]['fields'][$this->editingField]['options'] = $this->fieldForm['options'];
        } else {
            $newField = [
                'id' => count($this->sections[$this->editingSection]['fields']) + 1,
                'label' => $this->fieldForm['label'],
                'type' => $this->fieldForm['type'],
                'helper_text' => $this->fieldForm['helper_text'],
                'is_required' => $this->fieldForm['is_required'],
                'weight' => $this->fieldForm['weight'],
                'options' => $this->fieldForm['options'],
            ];
            $this->sections[$this->editingSection]['fields'][] = $newField;
        }
        $this->closeFieldModal();
        $this->dispatch('notify', message: 'Field saved successfully!', type: 'success');
    }
    public function removeField($sectionIndex, $fieldIndex)
    {
        unset($this->sections[$sectionIndex]['fields'][$fieldIndex]);
        $this->sections[$sectionIndex]['fields'] = array_values($this->sections[$sectionIndex]['fields']);
        $this->dispatch('notify', message: 'Field removed!', type: 'warning');
    }
    public function closeFieldModal()
    {
        $this->showFieldModal = false;
        $this->editingField = null;
        $this->editingSection = null;
        $this->fieldForm = [
            'label' => '',
            'type' => 'text',
            'helper_text' => '',
            'is_required' => false,
            'weight' => 0,
            'options' => [],
        ];
    }
    public function getTotalSectionWeightProperty()
    {
        return collect($this->sections)->sum('weight');
    }
    public function getTotalFieldWeightProperty($sectionIndex)
    {
        return collect($this->sections[$sectionIndex]['fields'])->sum('weight');
    }
    public function recalculateFieldWeights($sectionIndex)
    {
        $fields = $this->sections[$sectionIndex]['fields'];
        $fieldCount = count($fields);
        if ($fieldCount > 0) {
            $weightPerField = 100 / $fieldCount;
            foreach ($fields as $index => $field) {
                $this->sections[$sectionIndex]['fields'][$index]['weight'] = $weightPerField;
            }
        }
    }
    public function addOption()
    {
        $this->fieldForm['options'][] = ['label' => '', 'value' => ''];
    }
    public function removeOption($index)
    {
        unset($this->fieldForm['options'][$index]);
        $this->fieldForm['options'] = array_values($this->fieldForm['options']);
    }
    public function updateSectionOrder($orderedIndexes)
    {
        $reorderedSections = [];
        foreach ($orderedIndexes as $index) {
            $reorderedSections[] = $this->sections[$index];
        }
        $this->sections = $reorderedSections;
        $this->dispatch('notify', message: 'Sections reordered!', type: 'success');
    }
    public function updateFieldOrder($sectionIndex, $orderedIndexes)
    {
        $reorderedFields = [];
        foreach ($orderedIndexes as $index) {
            $reorderedFields[] = $this->sections[$sectionIndex]['fields'][$index];
        }
        $this->sections[$sectionIndex]['fields'] = $reorderedFields;
        $this->dispatch('notify', message: 'Fields reordered!', type: 'success');
    }
    public function showPreview()
    {
        $this->showSectionModal = false;
        $this->showFieldModal = false;
        $this->showPreviewModal = true;
    }
    public function closePreview()
    {
        $this->showPreviewModal = false;
    }
    public function render()
    {
        return view('livewire.form-builder');
    }
}
