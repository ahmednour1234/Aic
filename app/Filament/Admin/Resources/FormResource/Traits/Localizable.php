<?php
namespace App\Filament\Admin\Resources\FormResource\Traits;
use App\Settings\General;
trait Localizable
{
    public function getDefaultLanguage()
    {
        try {
            $settings = app(General::class);
            return $settings->default_language ?? config('app.locale', 'en');
        } catch (\Exception $e) {
            return config('app.locale', 'en');
        }
    }
    public function getSelectedLanguages($formLanguages)
    {
        $selected = [];
        foreach ($formLanguages as $locale => $enabled) {
            if ($enabled) {
                $selected[] = $locale;
            }
        }
        return $selected;
    }
    public function hasOnlyOneLanguage($formLanguages)
    {
        return count($this->getSelectedLanguages($formLanguages)) === 1;
    }
    public function getSingleLanguage($formLanguages)
    {
        $selected = $this->getSelectedLanguages($formLanguages);
        return count($selected) === 1 ? $selected[0] : null;
    }
    public function getEmptyLocalizedArray()
    {
        $locales = config('translatable.locales', ['en']);
        $array = [];
        foreach ($locales as $locale) {
            $array[$locale] = '';
        }
        return $array;
    }
    public function getLocalizedArray($value)
    {
        $locales = config('translatable.locales', ['en']);
        $array = [];
        foreach ($locales as $locale) {
            $array[$locale] = $value;
        }
        return $array;
    }
    protected function getLocalizedValue(array $localizedArray, ?string $fallback = null): string
    {
        if (!empty($localizedArray[$this->previewLanguage])) {
            return $localizedArray[$this->previewLanguage];
        }
        if (!empty($localizedArray['en'])) {
            return $localizedArray['en'];
        }
        foreach ($localizedArray as $value) {
            if (!empty($value)) {
                return $value;
            }
        }
        return $fallback ?? '';
    }
    public function getLocalizedFieldLabel($fieldType)
    {
        $labels = [
            'title' => [
                'en' => 'Title',
                'ar' => 'العنوان',
                'fr' => 'Titre'
            ],
            'subtitle' => [
                'en' => 'Subtitle',
                'ar' => 'العنوان الفرعي',
                'fr' => 'Sous-titre'
            ],
            'boolean' => [
                'en' => 'Boolean Field',
                'ar' => 'حقل منطقي',
                'fr' => 'Champ booléen'
            ],
            'number-range' => [
                'en' => 'Number Range Field',
                'ar' => 'حقل نطاق الأرقام',
                'fr' => 'Champ de plage de nombres'
            ],
            'checklist' => [
                'en' => 'Checklist Field',
                'ar' => 'حقل قائمة التحقق',
                'fr' => 'Champ de liste de contrôle'
            ]
        ];
        return $labels[$fieldType] ?? $this->getEmptyLocalizedArray();
    }
    public function getDefaultFieldOptions($fieldType)
    {
        $options = [
            'checklist' => [
                [
                    'label' => [
                        'en' => 'Option 1',
                        'ar' => 'خيار 1',
                        'fr' => 'Option 1'
                    ]
                ],
                [
                    'label' => [
                        'en' => 'Option 2',
                        'ar' => 'خيار 2',
                        'fr' => 'Option 2'
                    ]
                ],
                [
                    'label' => [
                        'en' => 'Option 3',
                        'ar' => 'خيار 3',
                        'fr' => 'Option 3'
                    ]
                ]
            ]
        ];
        return $options[$fieldType] ?? [];
    }
    public function updatedPreviewLanguage()
    {
        $this->dispatch('$refresh');
    }
    public function updatedBuilderLanguage()
    {
        $this->dispatch('$refresh');
        $this->dispatch('builder-language-changed', language: $this->builderLanguage);
    }
    public function updatedFormLanguages()
    {
        if ($this->hasOnlyOneLanguage($this->formLanguages)) {
            $singleLanguage = $this->getSingleLanguage($this->formLanguages);
            $this->previewLanguage = $singleLanguage;
            $this->builderLanguage = $singleLanguage;
            $this->dispatch('builder-language-changed', language: $singleLanguage);
        }
        $this->dispatch('$refresh');
    }
    protected function initializeFormData(): void
    {
        $this->formTitle = $this->getLocalizedArray('Untitled Form');
        $this->formDescription = $this->getEmptyLocalizedArray();
    }
}
