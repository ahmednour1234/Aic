<?php
namespace App\Filament\Admin\Resources\ManagerResource\Widgets;
use App\Models\Manager\Manager;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class ManagerStatsWidget extends BaseWidget
{
    protected static ?int $sort = 6;
}
