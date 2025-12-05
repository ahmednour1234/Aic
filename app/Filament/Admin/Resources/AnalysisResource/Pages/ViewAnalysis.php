<?php
namespace App\Filament\Admin\Resources\AnalysisResource\Pages;
use App\Filament\Admin\Resources\AnalysisResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
class ViewAnalysis extends ViewRecord
{
    protected static string $resource = AnalysisResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
