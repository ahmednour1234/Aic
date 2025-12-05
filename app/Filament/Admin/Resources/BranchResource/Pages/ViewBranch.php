<?php
namespace App\Filament\Admin\Resources\BranchResource\Pages;
use App\Filament\Admin\Resources\BranchResource;
use CactusGalaxy\FilamentAstrotomic\Resources\Pages\Record\ViewTranslatable;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
class ViewBranch extends ViewRecord
{
    use ViewTranslatable;
    protected static string $resource = BranchResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
