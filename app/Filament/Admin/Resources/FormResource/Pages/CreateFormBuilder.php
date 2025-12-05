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
use Filament\Actions;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
class CreateFormBuilder extends CreateRecord implements HasActions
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
    public $hasPassFail = false; // Default to disabled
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
    public function mount(): void
    {
        parent::mount();
        $this->initializeFormData();
        $this->sections = [];
        $locales = config('translatable.locales', ['en']);
        $defaultLanguage = $this->getDefaultLanguage();
        $this->previewLanguage = $defaultLanguage;
        $this->builderLanguage = $defaultLanguage;
        $this->formLanguages = [];
        if (is_array($locales) && count($locales) > 0) {
            $this->formLanguages[$defaultLanguage] = true;
        }
        if ($this->hasOnlyOneLanguage($this->formLanguages)) {
            $singleLanguage = $this->getSingleLanguage($this->formLanguages);
            if ($singleLanguage) {
                $this->previewLanguage = $singleLanguage;
                $this->builderLanguage = $singleLanguage;
            }
        }
    }
    protected function afterCreate(): void
    {
        if (count($this->sections) > 0) {
            try {
                DB::beginTransaction();
                $this->createSectionsAndFields($this->record);
                DB::commit();
                Notification::make()
                    ->title(__('Form saved successfully'))
                    ->success()
                    ->send();
            } catch (\Exception $e) {
                DB::rollBack();
                Notification::make()
                    ->title(__('Error saving form'))
                    ->body($e->getMessage())
                    ->danger()
                    ->send();
            }
        }
    }
}
