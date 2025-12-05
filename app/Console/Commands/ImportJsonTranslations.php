<?php

namespace App\Console\Commands;

use App\Models\Translation\Translation;
use App\Models\Translation\TranslationCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportJsonTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:import-json';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import JSON translation files (ar.json, en.json) into the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting JSON translation import...');
        
        $langPath = lang_path();
        $locales = ['ar', 'en'];
        $group = '*'; // JSON translations use '*' as group
        
        // Get first admin user for author_id (required by HasAuthor trait)
        $admin = \App\Models\Admin::first();
        if (!$admin) {
            $this->error('No admin user found. Please create an admin user first.');
            return Command::FAILURE;
        }
        $authorId = $admin->id;
        
        // Find or create translation category for JSON translations
        // Set author_id explicitly to avoid HasAuthor trait trying to get authenticated user
        $category = TranslationCategory::firstOrCreate(
            ['title' => $group],
            [
                'title' => $group,
                'author_id' => $authorId
            ]
        );
        
        // Update author_id if category exists but doesn't have one
        if ($category->author_id === null) {
            $category->author_id = $authorId;
            $category->save();
        }
        
        $this->info("Using translation category: {$category->title} (ID: {$category->id})");
        
        $totalImported = 0;
        $totalUpdated = 0;
        
        // Process each locale
        foreach ($locales as $locale) {
            $jsonFile = "{$langPath}/{$locale}.json";
            
            if (!File::exists($jsonFile)) {
                $this->warn("JSON file not found: {$jsonFile}");
                continue;
            }
            
            $this->info("Processing {$locale}.json...");
            
            $content = File::get($jsonFile);
            $translations = json_decode($content, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error("Invalid JSON in {$jsonFile}: " . json_last_error_msg());
                continue;
            }
            
            if (!is_array($translations)) {
                $this->warn("No translations found in {$jsonFile}");
                continue;
            }
            
            // Process each translation key
            foreach ($translations as $key => $value) {
                // Find or create translation
                $translation = Translation::firstOrCreate(
                    [
                        'translation_category_id' => $category->id,
                        'key' => $key
                    ],
                    [
                        'translation_category_id' => $category->id,
                        'key' => $key,
                        'author_id' => $authorId
                    ]
                );
                
                // Update or create translation language entry using Translatable trait
                $translationLang = $translation->getTranslation($locale, false);
                
                if ($translationLang) {
                    if ($translationLang->content !== $value) {
                        $translationLang->content = $value;
                        $translationLang->save();
                        $totalUpdated++;
                    }
                } else {
                    $translationLang = $translation->getTranslationOrNew($locale);
                    $translationLang->content = $value;
                    $translationLang->save();
                    $totalImported++;
                }
            }
            
            $this->info("Processed " . count($translations) . " translations from {$locale}.json");
        }
        
        $this->info("Import completed!");
        $this->info("New translations: {$totalImported}");
        $this->info("Updated translations: {$totalUpdated}");
        
        // Clear translation cache
        \Illuminate\Support\Facades\Cache::flush();
        $this->info("Translation cache cleared.");
        
        return Command::SUCCESS;
    }
}
