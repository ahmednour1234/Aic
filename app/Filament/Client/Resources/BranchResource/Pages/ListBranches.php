<?php
namespace App\Filament\Client\Resources\BranchResource\Pages;
use App\Filament\Client\Resources\BranchResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListBranches extends ListRecords
{
    protected static string $resource = BranchResource::class;
    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}






