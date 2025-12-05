<?php
namespace App\Filament\Client\Widgets;
use App\Models\Visit;
use App\Models\Branch\Branch;
use App\Models\Manager\Manager;
use App\Models\Analysis;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;
}
