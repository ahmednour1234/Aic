<?php
namespace App\Filament\Admin\Resources\FormResource\Pages;
use App\Filament\Admin\Resources\FormResource;
use App\Filament\Admin\Resources\FormResource\Traits\HasWeights;
use App\Filament\Admin\Resources\FormResource\Traits\Localizable;
use App\Filament\Admin\Resources\FormResource\Traits\HasValidation;
use App\Filament\Admin\Resources\FormResource\Traits\HasSection;
use App\Filament\Admin\Resources\FormResource\Traits\HasSubsection;
use App\Filament\Admin\Resources\FormResource\Traits\HasField;
use App\Filament\Admin\Resources\FormResource\Traits\HasBuilder;
use App\Filament\Admin\Resources\FormResource\Traits\HasPreview;
use App\Filament\Admin\Resources\FormResource\Traits\HasFormPersistence;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormSection;
use Illuminate\Database\Eloquent\Model;
use Filament\Actions;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
class EditFormBuilder extends EditRecord implements HasActions
{
    use InteractsWithActions;
    use HasWeights;
    use Localizable;
    use HasValidation;
    use HasSection;
    use HasSubsection;
    use HasField;
    use HasBuilder;
    use HasPreview;
    use HasFormPersistence;
    protected static string $resource = FormResource::class;
    protected static string $view = 'filament.resources.form-resource.pages.form-builder';
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('save')
                ->label(__('Save Form'))
                ->color('success')
                ->icon('heroicon-o-check')
                ->action('saveForm'),
            Actions\Action::make('preview')
                ->label(__('Preview'))
                ->color('gray')
                ->icon('heroicon-o-eye')
                ->action('previewForm'),
        ];
    }
    public $formTitle = [];
    public $formDescription = [];
    public $sections = [];
    public $showScoresInClientView = false;
    public $showSectionFieldScoresInClientView = false;
    public $showAllFieldsInSubmission = false;
    public $editingSectionIndex = null;
    public $editingSubsectionIndex = null;
    public $editingFieldIndex = null;
    public $editingFormId = null;
    public $editingFieldSectionIndex = null;
    public $editingFieldLabel = [];
    public $editingFieldHelperText = [];
    public $editingFieldType = 'text';
    public $editingFieldIsRequired = false;
    public $editingFieldDeduction = 0;
    public $editingFieldScore = 1;
    public $editingFieldWeight = 0;
    public $editingFieldIsWeightManual = false;
    public $editingFieldColor = null;
    public $editingFieldMin = 0;
    public $editingFieldMax = 100;
    public $editingFieldStep = 1;
    public $editingFieldValue = 50;
    public $editingFieldOptions = [];
    public $editingSubsectionTitle = [];
    public $editingSubsectionDescription = [];
    public $editingSubsectionWeight = 0;
    public $editingSubsectionDeduction = 0;
    public $editingSubsectionWeightManuallySet = false;
    public $editingSubsectionDisplayAsIndividual = false;
    public $showSectionModal = false;
    public $showSubsectionModal = false;
    public $showFieldModal = false;
    public $showPreviewModal = false;
    public $showSettingsModal = false;
    public $previewLanguage = 'en';
    public $builderLanguage = 'en';
    public $formLanguages = [];
    public $hasPassFail = false; // Track checkbox state
    public function mount(int | string $record): void
    {
        parent::mount($record);
        $this->loadForm($this->record->id);
        $this->record->refresh();
        $this->hasPassFail = $this->record->has_pass_fail ?? false;
        $this->showScoresInClientView = $this->record->show_scores_in_client_view ?? false;
        $this->showSectionFieldScoresInClientView = $this->record->show_section_field_scores_in_client_view ?? false;
        $this->showAllFieldsInSubmission = $this->record->show_all_fields_in_submission ?? false;
        $this->ensureFieldUids();
        $locales = config('translatable.locales', ['en']);
        $defaultLanguage = $this->getDefaultLanguage();
        $this->previewLanguage = $defaultLanguage;
        $this->builderLanguage = $defaultLanguage;
        if (empty($this->formLanguages)) {
            $this->formLanguages = [];
            if (is_array($locales) && count($locales) > 0) {
                $this->formLanguages[$defaultLanguage] = true;
            }
        }
        if ($this->hasOnlyOneLanguage($this->formLanguages)) {
            $singleLanguage = $this->getSingleLanguage($this->formLanguages);
            if ($singleLanguage) {
                $this->previewLanguage = $singleLanguage;
                $this->builderLanguage = $singleLanguage;
            }
        }
    }
    public function getTotalSectionWeightProperty()
    {
        return $this->getTotalWeight();
    }
    public function handleFieldTypeChange($sectionIndex, $fieldIndex)
    {
        $fieldType = $this->editingFieldType;
        if (!in_array($fieldType, ['select', 'radio', 'checkbox', 'checklist'])) {
            $this->editingFieldOptions = [];
        } else {
            if (empty($this->editingFieldOptions)) {
                $this->editingFieldOptions = $this->getDefaultFieldOptions($fieldType);
            }
        }
    }
    public function addOption($sectionIndex = null, $fieldIndex = null, $subsectionIndex = null)
    {
        $newOption = ['label' => $this->getEmptyLocalizedArray()];
        $this->editingFieldOptions[] = $newOption;
    }
    public function removeOption($sectionIndex, $fieldIndex, $optionIndex, $subsectionIndex = null)
    {
        if (isset($this->editingFieldOptions[$optionIndex])) {
            unset($this->editingFieldOptions[$optionIndex]);
            $this->editingFieldOptions = array_values($this->editingFieldOptions);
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
                $this->record->update([
                    'title' => $this->formTitle,
                    'description' => $this->formDescription,
                    'languages' => $this->formLanguages,
                    'has_pass_fail' => $this->hasPassFail,
                    'show_scores_in_client_view' => $this->showScoresInClientView,
                    'show_section_field_scores_in_client_view' => $this->showSectionFieldScoresInClientView,
                    'show_all_fields_in_submission' => $this->showAllFieldsInSubmission,
                ]);
                $this->record->sections()->delete();
                $this->createSectionsAndFields($this->record);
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['title'] = $this->formTitle;
        $data['description'] = $this->formDescription;
        $data['has_pass_fail'] = $this->hasPassFail;
        return $data;
    }
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update($data);
        if (count($this->sections) > 0) {
            try {
                DB::beginTransaction();
                $this->record->sections()->delete();
                $this->createSectionsAndFields($this->record);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        }
        return $record;
    }
    protected function afterSave(): void
    {
    }
}
