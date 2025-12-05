<?php
namespace App\Filament\Admin\Resources\AnalysisResource\Pages;
use App\Filament\Admin\Resources\AnalysisResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListAnalyses extends ListRecords
{
    protected static string $resource = AnalysisResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
