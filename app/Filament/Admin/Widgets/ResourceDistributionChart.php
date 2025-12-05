<?php
namespace App\Filament\Admin\Widgets;
use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Client;
use App\Models\Manager\Manager;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
class ResourceDistributionChart extends ChartWidget
{
    use HasWidgetShield;
    protected static ?string $heading = 'Active vs Inactive Resources';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';
    public function getHeading(): string
    {
        return __('Active vs Inactive Resources');
    }
    protected function getType(): string
    {
        return 'bar';
    }
    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => __('Active'),
                    'data' => [
                        Admin::where('status', 'active')->count(),
                        Client::where('status', 'active')->count(),
                        Branch::where('status', 'active')->count(),
                        Manager::where('status', 'active')->count(),
                    ],
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#10b981',
                ],
                [
                    'label' => __('Inactive'),
                    'data' => [
                        Admin::where('status', 'inactive')->count(),
                        Client::where('status', 'inactive')->count(),
                        Branch::where('status', 'inactive')->count(),
                        Manager::where('status', 'inactive')->count(),
                    ],
                    'backgroundColor' => '#ef4444',
                    'borderColor' => '#ef4444',
                ],
            ],
            'labels' => [__('Admins'), __('Clients'), __('Branches'), __('Managers')],
        ];
    }
}
