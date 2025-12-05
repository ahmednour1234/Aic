<?php
namespace App\Translations;
use App\Models\Translation\TranslationCategory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Translation\FileLoader;
class TranslationLoader extends FileLoader
{
    public function load($locale, $group, $namespace = null)
    {
        $file_loader = new FileLoader($this->files, $this->paths);
        if (!is_null($namespace) && $namespace !== "*")
            return $this->loadNamespaced($locale, $group, $namespace);
        
        return Cache::remember(
            "locale.fragments.{$locale}.{$group}",
            60,
            function() use ($group, $locale, $file_loader, $namespace){
                // Load PHP file translations
                $fileTranslations = $file_loader->load($locale, $group, $namespace);
                
                // Load JSON translations when group is '*' or null
                $jsonTranslations = [];
                if ($group === '*' || is_null($group)) {
                    $jsonTranslations = $this->loadJsonTranslations($locale);
                }
                
                // Load database translations
                $dbTranslations = TranslationCategory::getTranslations($locale, $group ?? '*');
                
                // Merge: file translations, JSON translations, then database translations (database takes precedence)
                return array_merge(
                    $fileTranslations,
                    $jsonTranslations,
                    $dbTranslations
                );
            });
    }
    
    /**
     * Load JSON translation files for the given locale
     *
     * @param string $locale
     * @return array
     */
    protected function loadJsonTranslations($locale)
    {
        $translations = [];
        
        // Check all paths for JSON files
        foreach ($this->paths as $path) {
            $jsonPath = "{$path}/{$locale}.json";
            if ($this->files->exists($jsonPath)) {
                $decoded = json_decode($this->files->get($jsonPath), true);
                
                if (is_array($decoded) && json_last_error() === JSON_ERROR_NONE) {
                    $translations = array_merge($translations, $decoded);
                }
            }
        }
        
        return $translations;
    }
}
