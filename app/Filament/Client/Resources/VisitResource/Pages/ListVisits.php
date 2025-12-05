<?php
namespace App\Filament\Client\Resources\VisitResource\Pages;
use App\Filament\Client\Resources\VisitResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListVisits extends ListRecords
{
    protected static string $resource = VisitResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            // Charts moved to dashboard
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}




