<?php
namespace App\Filament\Client\Resources\ManagerResource\Pages;
use App\Filament\Client\Resources\ManagerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListManagers extends ListRecords
{
    protected static string $resource = ManagerResource::class;
    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}






