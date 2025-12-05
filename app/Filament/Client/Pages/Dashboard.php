<?php
namespace App\Filament\Client\Pages;
use App\Filament\Client\Widgets\PendingAdminCommentsWidget;
use App\Filament\Client\Widgets\StatsOverviewWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    
    public function getTitle(): string
    {
        return __('Dashboard');
    }

    public function getWidgets(): array
    {
        return [
            PendingAdminCommentsWidget::class,
            StatsOverviewWidget::class,
            \App\Filament\Client\Widgets\CombinedChartsWidget::class,
        ];
    }
}
