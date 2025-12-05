<?php
namespace App\Filament\Admin\Resources\BranchResource\Widgets;
use App\Models\Branch\Branch;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class BranchStatsWidget extends BaseWidget
{
    protected static ?int $sort = 4;
}
