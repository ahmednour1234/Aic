<?php
namespace App\Filament\Admin\Resources\TranslationResource\Pages;
use App\Filament\Admin\Resources\TranslationResource;
use App\Filament\Helpers\HasParentResource;
use CactusGalaxy\FilamentAstrotomic\Resources\Pages\Record\CreateTranslatable;
use Filament\Resources\Pages\CreateRecord;
class CreateTranslation extends CreateRecord
{
    use HasParentResource, CreateTranslatable;
    protected static string $resource = TranslationResource::class;
    
    protected function getRedirectUrl(): string
    {
        return static::getParentResource()::getUrl('translations.index', [
            'parent' => $this->parent->id,
        ]);
    }
}
