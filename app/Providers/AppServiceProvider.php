<?php
namespace App\Providers;
use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Category\Category;
use App\Models\Client;
use App\Models\FileExtension;
use App\Models\Language;
use App\Settings\General;
use App\Settings\Site;
use App\View\Components\Layout\LanguageSwitcher;
use BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Carbon\Carbon;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Illuminate\Support\Facades\Cache;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }
    public function boot(): void
    {
        // Skip configuration during testing or if settings are not available
        try {
            if (app()->environment('testing') || config('database.default') === 'sqlite') {
                return;
            }
            
            \Config::set('app.timezone', app(General::class)->site_timezone);
            \Config::set('app.name', app(General::class)->site_title[config('app.locale')] ?? config('app.name'));
            \Config::set('curator.accepted_file_types', $this->getCachedFileExtensions());
            if (!in_array(request()->segment(1), [
                'livewire', 'admin', 'storage'
            ]) && app(General::class)->default_locale){
                \Config::set('app.locale', app(General::class)->default_locale);
                \Config::set('translatable.fallback_locale', app(General::class)->default_locale);
                \Config::set('translatable.use_fallback', true);
            }
            if (Language::count()) {
                $languages = $this->getCachedLanguages();
                \Config::set('app.locales', \Arr::mapWithKeys($languages, function ($value) {
                    return [$value['locale'] => $value['language']];
                }));
                \Config::set('translatable.locales', \Arr::mapWithKeys($languages, function ($value) {
                    return [$value['language'] => $value['locale']];
                }));
                if (!Language::where('locale', 'en')->count())
                    $languages[] = ['locale' => 'en', 'language' => "English", 'flag' => 'us'];
                \Config::set('translation-manager.available_locales', \Arr::map($languages, function ($value) {
                    return ['code' => $value['locale'], 'name' => __($value['language']), 'flag' => $value['flag'] ?? null];
                }));
            }
            if (app()->environment('production')) {
                $this->optimizeForProduction();
            }
        } catch (\Exception $e) {
            // Silently fail during testing or when settings are not available
            return;
        }
    }
    private function getCachedFileExtensions(): array
    {
        return Cache::remember('file_extensions', 3600, function () {
            return FileExtension::all()->pluck('extension')->toArray();
        });
    }
    private function getCachedLanguages(): array
    {
        return Cache::remember('languages', 3600, function () {
            return Language::all()->toArray();
        });
    }
    private function optimizeForProduction(): void
    {
        $this->setupCacheInvalidation();
    }
    private function setupCacheInvalidation(): void
    {
        FileExtension::saved(function () {
            Cache::forget('file_extensions');
        });
        FileExtension::deleted(function () {
            Cache::forget('file_extensions');
        });
        Language::saved(function () {
            Cache::forget('languages');
        });
        Language::deleted(function () {
            Cache::forget('languages');
        });
    }
}
