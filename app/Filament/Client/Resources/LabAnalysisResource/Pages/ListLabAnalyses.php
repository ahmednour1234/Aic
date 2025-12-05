<?php
namespace App\Filament\Client\Resources\LabAnalysisResource\Pages;
use App\Filament\Client\Resources\LabAnalysisResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListLabAnalyses extends ListRecords
{
    protected static string $resource = LabAnalysisResource::class;
    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}






