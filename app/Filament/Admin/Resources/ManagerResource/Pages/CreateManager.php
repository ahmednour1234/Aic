<?php
namespace App\Filament\Admin\Resources\ManagerResource\Pages;
use App\Filament\Admin\Resources\ManagerResource;
use CactusGalaxy\FilamentAstrotomic\Resources\Pages\Record\CreateTranslatable;
use Filament\Resources\Pages\CreateRecord;
class CreateManager extends CreateRecord
{
    use CreateTranslatable;
    protected static string $resource = ManagerResource::class;
    protected function afterCreate(): void
    {
        if ($this->data['branches'] ?? null) {
            $this->record->branches()->sync($this->data['branches']);
        }
    }
}
