<?php
namespace App\Filament\Admin\Resources\TranslationResource\Pages;
use App\Filament\Admin\Resources\TranslationResource;
use App\Filament\Helpers\HasParentResource;
use CactusGalaxy\FilamentAstrotomic\Resources\Pages\Record\EditTranslatable;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditTranslation extends EditRecord
{
    use HasParentResource, EditTranslatable;
    protected static string $resource = TranslationResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->successRedirectUrl(fn () => 
                    static::getParentResource()::getUrl('translations.index', [
                        'parent' => $this->parent->id,
                    ])
                ),
        ];
    }
}
