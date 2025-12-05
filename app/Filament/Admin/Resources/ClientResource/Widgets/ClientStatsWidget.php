<?php
namespace App\Filament\Admin\Resources\ClientResource\Widgets;
use App\Models\Client;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class ClientStatsWidget extends BaseWidget
{
    protected static ?int $sort = 2;
}
