<?php
namespace App\Filament\Components;
use App\Filament\Helpers\HasRelationship;
use Saade\FilamentAdjacencyList\Forms\Components\AdjacencyList as Source;
class AdjacencyList extends Source
{
    use HasRelationship;
}