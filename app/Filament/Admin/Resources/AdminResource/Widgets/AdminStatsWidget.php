<?php
namespace App\Filament\Admin\Resources\AdminResource\Widgets;
use App\Models\Admin;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class AdminStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;
}
