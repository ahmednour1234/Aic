<?php
namespace App\Filament\Admin\Resources\ManagerResource\Pages;
use App\Filament\Admin\Resources\ManagerResource;
use CactusGalaxy\FilamentAstrotomic\Resources\Pages\Record\EditTranslatable;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditManager extends EditRecord
{
    use EditTranslatable;
    protected static string $resource = ManagerResource::class;
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['password_confirmation']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        return $data;
    }
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
    protected function afterSave(): void
    {
        if (isset($this->data['branches'])) {
            $this->record->branches()->sync($this->data['branches']);
        }
    }
}
