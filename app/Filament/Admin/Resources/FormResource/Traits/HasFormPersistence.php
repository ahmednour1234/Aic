<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormSection;
trait HasFormPersistence
{
    protected function createSectionsAndFields(Form $form): void
    {
        foreach ($this->sections as $sectionIndex => $sectionData) {
            $section = FormSection::create([
                'form_id' => $form->id,
                'title' => $sectionData['title'] ?? [],
                'description' => $sectionData['description'] ?? [],
                'weight' => $sectionData['weight'] ?? 0,
                'deduction' => $sectionData['deduction'] ?? 0,
                'weight_manually_set' => $sectionData['weight_manually_set'] ?? false,
                'order' => $sectionData['order'] ?? $sectionIndex + 1,
            ]);
            if (isset($sectionData['fields'])) {
                $this->createFieldsForSection($section, $sectionData['fields']);
            }
            if (isset($sectionData['subsections'])) {
                foreach ($sectionData['subsections'] as $subsectionIndex => $subsectionData) {
                    $subsection = FormSection::create([
                        'form_id' => $form->id,
                        'parent_section_id' => $section->id,
                        'title' => $subsectionData['title'] ?? [],
                        'description' => $subsectionData['description'] ?? [],
                        'weight' => $subsectionData['weight'] ?? 0,
                        'deduction' => $subsectionData['deduction'] ?? 0,
                        'weight_manually_set' => $subsectionData['weight_manually_set'] ?? false,
                        'display_as_individual' => $subsectionData['display_as_individual'] ?? false,
                        'order' => $subsectionData['order'] ?? $subsectionIndex + 1,
                    ]);
                    if (isset($subsectionData['fields'])) {
                        $this->createFieldsForSection($subsection, $subsectionData['fields']);
                    }
                }
            }
        }
    }
    protected function createFieldsForSection(FormSection $section, array $fields): void
    {
        foreach ($fields as $fieldIndex => $fieldData) {
            FormField::create([
                'form_section_id' => $section->id,
                'label' => $fieldData['label'] ?? '',
                'type' => $fieldData['type'] ?? 'text',
                'helper_text' => $fieldData['helper_text'] ?? '',
                'is_required' => $fieldData['is_required'] ?? false,
                'deduction' => $this->isDividerField($fieldData['type'] ?? 'text') ? 0 : ($fieldData['deduction'] ?? 0),
                'score' => $this->isDividerField($fieldData['type'] ?? 'text') ? 0 : ($fieldData['score'] ?? 1),
                'weight' => $this->isDividerField($fieldData['type'] ?? 'text') ? 0 : ($fieldData['weight'] ?? 0),
                'is_weight_manual' => $this->isDividerField($fieldData['type'] ?? 'text') ? false : ($fieldData['is_weight_manual'] ?? false),
                'color' => $fieldData['color'] ?? null,
                'min' => $fieldData['min'] ?? null,
                'max' => $fieldData['max'] ?? null,
                'step' => $fieldData['step'] ?? null,
                'value' => $fieldData['value'] ?? null,
                'options' => $fieldData['options'] ?? [],
                'order' => $fieldData['order'] ?? $fieldIndex + 1,
            ]);
        }
    }
    public function saveForm()
    {
        if (!$this->isFormValid()) {
            \Filament\Notifications\Notification::make()
                ->title(__('Validation Error'))
                ->body(__('Please ensure all sections add up to 100% and form is complete'))
                ->warning()
                ->send();
            return;
        }
        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                $form = \App\Models\Form::create([
                    'title' => $this->formTitle,
                    'description' => $this->formDescription,
                    'languages' => $this->formLanguages,
                    'has_pass_fail' => $this->hasPassFail ?? false,
                    'show_scores_in_client_view' => $this->showScoresInClientView ?? false,
                    'show_section_field_scores_in_client_view' => $this->showSectionFieldScoresInClientView ?? false,
                    'show_all_fields_in_submission' => $this->showAllFieldsInSubmission ?? false,
                    'is_active' => true,
                    'created_by' => auth()->id(),
                ]);
                $this->createSectionsAndFields($form);
            });
            \Filament\Notifications\Notification::make()
                ->title(__('Form saved successfully'))
                ->success()
                ->send();
            $this->dispatch('builder-language-changed', language: $this->builderLanguage);
            return redirect()->route('filament.admin.resources.forms.index');
        } catch (\Exception $e) {
            \Filament\Notifications\Notification::make()
                ->title(__('Error saving form'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
    protected function loadForm($formId): void
    {
        $form = \App\Models\Form::find($formId);
        if ($form) {
            $sections = \App\Models\FormSection::where('form_id', $formId)
                ->whereNull('parent_section_id')
                ->orderBy('order', 'asc')
                ->with(['fields', 'subsections.fields'])
                ->get();
            $form->setRelation('sections', $sections);
        }
        if ($form) {
            $this->editingFormId = $form->id;
            $titleData = $form->title ?? [];
            $descriptionData = $form->description ?? [];
            $languagesData = $form->languages ?? [];
            $locales = config('translatable.locales', ['en']);
            $this->formTitle = [];
            $this->formDescription = [];
            $this->formLanguages = [];
            $defaultLanguage = $this->getDefaultLanguage();
            foreach ($locales as $locale) {
                $this->formTitle[$locale] = $titleData[$locale] ?? ($locale === $defaultLanguage ? 'Untitled Form' : '');
                $this->formDescription[$locale] = $descriptionData[$locale] ?? '';
                $this->formLanguages[$locale] = $languagesData[$locale] ?? ($locale === $defaultLanguage);
            }
            $this->sections = [];
            foreach ($form->sections as $section) {
                $sectionData = [
                    'id' => $section->id,
                    'title' => $section->title ?? [],
                    'description' => $section->description ?? [],
                    'weight' => $section->weight,
                    'deduction' => $section->deduction,
                    'weight_manually_set' => $section->weight_manually_set ?? false,
                    'order' => $section->order,
                    'fields' => [],
                    'subsections' => []
                ];
                foreach ($section->fields as $field) {
                    $fieldData = [
                        'id' => $field->id,
                        'label' => $field->label,
                        'type' => $field->type,
                        'helper_text' => $field->helper_text,
                        'is_required' => $field->is_required,
                        'deduction' => $field->deduction,
                        'score' => $field->score,
                        'weight' => $field->weight ?? 0,
                        'is_weight_manual' => $field->is_weight_manual ?? false,
                        'options' => $this->getFieldOptions($field),
                        'min' => $field->min,
                        'max' => $field->max,
                        'step' => $field->step,
                        'value' => $field->value,
                        'color' => $field->color ?? null,
                        'order' => $field->order,
                    ];
                    $sectionData['fields'][] = $fieldData;
                }
                foreach ($section->subsections as $subsection) {
                    $subsectionData = [
                        'id' => $subsection->id,
                        'title' => $subsection->title ?? [],
                        'description' => $subsection->description ?? [],
                        'weight' => $subsection->weight,
                        'deduction' => $subsection->deduction,
                        'weight_manually_set' => $subsection->weight_manually_set ?? false,
                        'display_as_individual' => $subsection->display_as_individual ?? false,
                        'order' => $subsection->order,
                        'fields' => []
                    ];
                    foreach ($subsection->fields as $field) {
                        $subsectionData['fields'][] = [
                            'id' => $field->id,
                            'label' => $field->label,
                            'type' => $field->type,
                            'helper_text' => $field->helper_text,
                            'is_required' => $field->is_required,
                            'deduction' => $field->deduction,
                            'score' => $field->score,
                            'weight' => $field->weight ?? 0,
                            'is_weight_manual' => $field->is_weight_manual ?? false,
                            'options' => $this->getFieldOptions($field),
                            'min' => $field->min,
                            'max' => $field->max,
                            'step' => $field->step,
                            'value' => $field->value,
                            'color' => $field->color ?? null,
                            'order' => $field->order,
                        ];
                    }
                    $sectionData['subsections'][] = $subsectionData;
                }
                $this->sections[] = $sectionData;
            }
        }
        $this->redistributeAllFieldWeights();
    }
    protected function getFieldOptions($field)
    {
        $options = $field->options ?? [];
        if (empty($options) && in_array($field->type, ['select', 'radio', 'checkbox', 'checklist'])) {
            return $this->getDefaultFieldOptions($field->type);
        }
        return $options;
    }
}
